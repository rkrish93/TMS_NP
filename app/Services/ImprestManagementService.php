<?php

namespace App\Services;

use App\Models\Institution;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\AllocationDistribution;
use App\Models\InstitutionImprestRequest;
use App\Models\InstitutionImprestDistribution;
use App\Models\AuditLog;
use App\Models\ApprovalHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ImprestManagementService
{
    /**
     * Compute current budget distribution and imprest availability for an institution.
     */
    public function getAvailability(
        int $institutionId,
        int $financialYearId,
        int $voteId,
        int $financialHeadId,
        ?int $excludeRequestId = null
    ): array {
        // 1. Total Approved Allocation Distributed to this Institution
        $distributionsQuery = AllocationDistribution::where('institution_id', $institutionId)
            ->where('financial_year_id', $financialYearId)
            ->where('vote_id', $voteId)
            ->where('financial_head_id', $financialHeadId)
            ->where('status', 'approved');

        $totalDistributed = (float) $distributionsQuery->sum('amount');
        $distributionRecords = $distributionsQuery->orderBy('distributed_at', 'desc')->get();

        // 2. Total Imprests Released / Issued to this Institution for this Vote & Head
        $totalIssued = (float) InstitutionImprestDistribution::whereHas('imprestRequest', function ($q) use (
            $institutionId,
            $financialYearId,
            $voteId,
            $financialHeadId,
            $excludeRequestId
        ) {
            $q->where('institution_id', $institutionId)
              ->where('financial_year_id', $financialYearId)
              ->where('vote_id', $voteId)
              ->where('financial_head_id', $financialHeadId)
              ->where('status', InstitutionImprestRequest::STATUS_ISSUED);

            if ($excludeRequestId) {
                $q->where('id', '!=', $excludeRequestId);
            }
        })->sum('released_amount');

        // 3. Imprests in Pipeline (Certified + Verified, awaiting issue)
        $pipelineQuery = InstitutionImprestRequest::where('institution_id', $institutionId)
            ->where('financial_year_id', $financialYearId)
            ->where('vote_id', $voteId)
            ->where('financial_head_id', $financialHeadId)
            ->whereIn('status', [
                InstitutionImprestRequest::STATUS_CERTIFIED,
                InstitutionImprestRequest::STATUS_VERIFIED,
            ]);

        if ($excludeRequestId) {
            $pipelineQuery->where('id', '!=', $excludeRequestId);
        }

        $totalInPipeline = (float) $pipelineQuery->sum('requested_amount');

        // 4. Balances
        $availableBalance = max(0.0, $totalDistributed - $totalIssued);
        $uncommittedBalance = max(0.0, $availableBalance - $totalInPipeline);

        // 5. Prior issued imprests list
        $priorIssued = InstitutionImprestDistribution::with('imprestRequest')
            ->whereHas('imprestRequest', function ($q) use (
                $institutionId,
                $financialYearId,
                $voteId,
                $financialHeadId
            ) {
                $q->where('institution_id', $institutionId)
                  ->where('financial_year_id', $financialYearId)
                  ->where('vote_id', $voteId)
                  ->where('financial_head_id', $financialHeadId)
                  ->where('status', InstitutionImprestRequest::STATUS_ISSUED);
            })
            ->orderBy('released_at', 'desc')
            ->get();

        return [
            'total_distributed'      => $totalDistributed,
            'total_issued'           => $totalIssued,
            'total_in_pipeline'      => $totalInPipeline,
            'available_balance'      => $availableBalance,
            'uncommitted_balance'    => $uncommittedBalance,
            'distribution_records'   => $distributionRecords,
            'prior_issued'           => $priorIssued,
        ];
    }

    /**
     * Evaluate adequacy of funds for a specific request.
     */
    public function evaluateRequest(InstitutionImprestRequest $request): array
    {
        $availability = $this->getAvailability(
            $request->institution_id,
            $request->financial_year_id,
            $request->vote_id,
            $request->financial_head_id,
            $request->id
        );

        $requested = (float) $request->requested_amount;
        $available = $availability['available_balance'];
        $isSufficient = $requested <= $available && $available > 0;
        $variance = $available - $requested; // positive = surplus, negative = deficit

        $recommendedAmount = $isSufficient ? $requested : max(0.0, $available);

        return array_merge($availability, [
            'requested_amount'    => $requested,
            'is_sufficient'       => $isSufficient,
            'variance'            => $variance,
            'recommended_amount'  => $recommendedAmount,
        ]);
    }

    /**
     * Generate standard reference number for a new request.
     */
    public function generateReferenceNo(Institution $institution, FinancialYear $financialYear): string
    {
        $code = $institution->vote_code ?: ($institution->code ?: 'INST');
        $year = $financialYear->year;
        $count = InstitutionImprestRequest::where('financial_year_id', $financialYear->id)->count() + 1;

        do {
            $ref = sprintf('IMP-REQ/%d/%s/%04d', $year, $code, $count++);
        } while (InstitutionImprestRequest::where('reference_no', $ref)->exists());

        return $ref;
    }

    /**
     * Generate standard payment reference for imprest issuance.
     */
    public function generatePaymentReference(FinancialYear $financialYear): string
    {
        $year = $financialYear->year;
        $count = InstitutionImprestDistribution::count() + 1;

        do {
            $ref = sprintf('IMP-PAY/%d/%04d', $year, $count++);
        } while (InstitutionImprestDistribution::where('payment_reference', $ref)->exists());

        return $ref;
    }

    /**
     * Step 1: Institute User creates and submits imprest request.
     */
    public function createRequest(array $data, User $user): InstitutionImprestRequest
    {
        return DB::transaction(function () use ($data, $user) {
            $institution = Institution::findOrFail($data['institution_id']);
            $financialYear = FinancialYear::findOrFail($data['financial_year_id']);

            $referenceNo = $data['reference_no'] ?? $this->generateReferenceNo($institution, $financialYear);

            $imprest = InstitutionImprestRequest::create([
                'institution_id'     => $institution->id,
                'financial_year_id'  => $financialYear->id,
                'vote_id'            => $data['vote_id'],
                'financial_head_id'  => $data['financial_head_id'],
                'month'              => (int) $data['month'],
                'requested_amount'   => (float) $data['requested_amount'],
                'description'        => $data['description'] ?? null,
                'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
                'reference_no'       => $referenceNo,
                'submitted_at'       => $data['submitted_at'] ?? now()->toDateString(),
                'created_by_user_id' => $user->id,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'REQUEST_IMPREST',
                'table_name'   => 'institution_imprest_requests',
                'record_id'    => $imprest->id,
                'old_values'   => null,
                'new_values'   => $imprest->toArray(),
                'performed_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id'   => $imprest->id,
                'approver_user_id' => $user->id,
                'action'           => 'submit',
                'comment'          => 'Imprest requested by institute user and submitted for administrative certification.',
                'acted_at'         => now(),
            ]);

            return $imprest;
        });
    }

    /**
     * Step 2: Institute Admin certifies and forwards request to Treasury.
     */
    public function certifyRequest(InstitutionImprestRequest $request, User $user, ?string $remarks = null): InstitutionImprestRequest
    {
        return DB::transaction(function () use ($request, $user, $remarks) {
            $oldValues = $request->toArray();

            $request->update([
                'status'               => InstitutionImprestRequest::STATUS_CERTIFIED,
                'certified_by_user_id' => $user->id,
                'certified_at'         => now(),
                'certifier_remarks'    => $remarks,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'CERTIFY_IMPREST_TO_TREASURY',
                'table_name'   => 'institution_imprest_requests',
                'record_id'    => $request->id,
                'old_values'   => $oldValues,
                'new_values'   => $request->fresh()->toArray(),
                'performed_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'certify',
                'comment'          => $remarks ?: 'Certified by Institute Admin and forwarded to Northern Provincial Treasury.',
                'acted_at'         => now(),
            ]);

            return $request;
        });
    }

    /**
     * Step 3: Treasury User checks availability, enters findings/recommendations,
     * and forwards to Treasury Admin for issue.
     */
    public function verifyAvailability(
        InstitutionImprestRequest $request,
        User $user,
        float $recommendedAmount,
        ?string $remarks = null
    ): InstitutionImprestRequest {
        return DB::transaction(function () use ($request, $user, $recommendedAmount, $remarks) {
            $oldValues = $request->toArray();

            $eval = $this->evaluateRequest($request);

            $request->update([
                'status'                            => InstitutionImprestRequest::STATUS_VERIFIED,
                'verified_by_user_id'               => $user->id,
                'verified_at'                       => now(),
                'available_balance_at_verification' => $eval['available_balance'],
                'recommended_amount'                => $recommendedAmount,
                'verifier_remarks'                  => $remarks,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'VERIFY_IMPREST_AVAILABILITY',
                'table_name'   => 'institution_imprest_requests',
                'record_id'    => $request->id,
                'old_values'   => $oldValues,
                'new_values'   => $request->fresh()->toArray(),
                'performed_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'verify',
                'comment'          => sprintf(
                    'Treasury availability verified: Available balance LKR %s. Recommended amount: LKR %s. %s',
                    number_format($eval['available_balance'], 2),
                    number_format($recommendedAmount, 2),
                    $remarks ?? ''
                ),
                'acted_at'         => now(),
            ]);

            return $request;
        });
    }

    /**
     * Step 4: Treasury Admin issues imprest to institution.
     */
    public function issueImprest(
        InstitutionImprestRequest $request,
        User $user,
        array $issueData
    ): InstitutionImprestDistribution {
        return DB::transaction(function () use ($request, $user, $issueData) {
            $oldValues = $request->toArray();

            $releasedAmount = (float) ($issueData['released_amount'] ?? $request->recommended_amount ?? $request->requested_amount);
            $paymentRef = $issueData['payment_reference'] ?? $this->generatePaymentReference($request->financialYear);

            // 1. Create Distribution Record
            $distribution = InstitutionImprestDistribution::create([
                'institution_imprest_request_id' => $request->id,
                'released_amount'                => $releasedAmount,
                'payment_reference'              => $paymentRef,
                'payment_method'                 => $issueData['payment_method'] ?? 'Electronic Fund Transfer (EFT)',
                'bank_name'                      => $issueData['bank_name'] ?? $request->institution->bank_name ?? "People's Bank",
                'account_number'                 => $issueData['account_number'] ?? $request->institution->account_number ?? '',
                'released_at'                    => $issueData['released_at'] ?? now()->toDateString(),
                'issued_by_user_id'              => $user->id,
                'remarks'                        => $issueData['remarks'] ?? 'Treasury Imprest issued and dispatched.',
            ]);

            // 2. Update Imprest Request Status to ISSUED
            $request->update([
                'status'              => InstitutionImprestRequest::STATUS_ISSUED,
                'approved_by_user_id' => $user->id,
                'approved_at'         => now(),
                'admin_remarks'       => $issueData['admin_remarks'] ?? 'Approved and issued by Treasury Administration.',
            ]);

            // 3. Log Audit
            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'ISSUE_IMPREST',
                'table_name'   => 'institution_imprest_distributions',
                'record_id'    => $distribution->id,
                'old_values'   => $oldValues,
                'new_values'   => [
                    'request'      => $request->fresh()->toArray(),
                    'distribution' => $distribution->toArray(),
                ],
                'performed_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'issue',
                'comment'          => sprintf(
                    'Treasury Admin issued imprest of LKR %s (Ref: %s) via %s.',
                    number_format($releasedAmount, 2),
                    $paymentRef,
                    $distribution->payment_method
                ),
                'acted_at'         => now(),
            ]);

            return $distribution;
        });
    }

    /**
     * Reject imprest request at any stage.
     */
    public function rejectRequest(InstitutionImprestRequest $request, User $user, string $reason): InstitutionImprestRequest
    {
        return DB::transaction(function () use ($request, $user, $reason) {
            $oldValues = $request->toArray();

            $request->update([
                'status'              => InstitutionImprestRequest::STATUS_REJECTED,
                'rejected_by_user_id' => $user->id,
                'rejected_at'         => now(),
                'rejection_reason'    => $reason,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'REJECT_IMPREST',
                'table_name'   => 'institution_imprest_requests',
                'record_id'    => $request->id,
                'old_values'   => $oldValues,
                'new_values'   => $request->fresh()->toArray(),
                'performed_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'reject',
                'comment'          => 'Imprest request rejected: ' . $reason,
                'acted_at'         => now(),
            ]);

            return $request;
        });
    }
}
