<?php

namespace App\Services;

use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\ImprestRequest;
use App\Models\ImprestReceipt;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TodImprestService
{
    /**
     * Generate unique reference number for TOD imprest requisition.
     */
    public function generateRequestReference(FinancialYear $financialYear, Vote $vote): string
    {
        $year = $financialYear->year;
        $voteNum = $vote->number;
        $count = ImprestRequest::where('financial_year_id', $financialYear->id)->count() + 1;

        do {
            $ref = sprintf('TOD-REQ/%d/%s/%04d', $year, $voteNum, $count++);
        } while (ImprestRequest::where('reference_no', $ref)->exists());

        return $ref;
    }

    /**
     * Generate unique reference number for TOD imprest receipt.
     */
    public function generateReceiptReference(FinancialYear $financialYear): string
    {
        $year = $financialYear->year;
        $count = ImprestReceipt::count() + 1;

        do {
            $ref = sprintf('TOD-REC/%d/%04d', $year, $count++);
        } while (ImprestReceipt::where('reference_no', $ref)->exists());

        return $ref;
    }

    /**
     * Create a new Imprest Requisition to TOD (Treasury Operations Department).
     */
    public function createRequest(array $data, User $user): ImprestRequest
    {
        return DB::transaction(function () use ($data, $user) {
            $fy = FinancialYear::findOrFail($data['financial_year_id']);
            $vote = Vote::findOrFail($data['vote_id']);

            $ref = $data['reference_no'] ?? $this->generateRequestReference($fy, $vote);

            $request = ImprestRequest::create([
                'financial_year_id'   => $fy->id,
                'imprest_type_id'     => $data['imprest_type_id'] ?? null,
                'imprest_sub_type_id' => $data['imprest_sub_type_id'] ?? null,
                'vote_id'             => $vote->id,
                'financial_head_id'   => $data['financial_head_id'],
                'month'               => (int) $data['month'],
                'requested_amount'    => (float) $data['requested_amount'],
                'description'         => $data['description'] ?? null,
                'status'              => ImprestRequest::STATUS_PENDING,
                'reference_no'        => $ref,
                'submitted_at'        => $data['submitted_at'] ?? now()->toDateString(),
                'created_by_user_id'  => $user->id,
                'remarks'             => $data['remarks'] ?? null,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'CREATE_TOD_IMPREST_REQUEST',
                'table_name'   => 'imprest_requests',
                'record_id'    => $request->id,
                'old_values'   => null,
                'new_values'   => $request->toArray(),
                'performed_at' => now(),
            ]);

            return $request;
        });
    }

    /**
     * Record an Imprest Receipt received from TOD against an existing request.
     */
    public function recordReceipt(ImprestRequest $request, array $data, User $user): ImprestReceipt
    {
        return DB::transaction(function () use ($request, $data, $user) {
            $oldValues = $request->toArray();
            $fy = $request->financialYear;

            $ref = $data['reference_no'] ?? $this->generateReceiptReference($fy);
            $amount = (float) $data['received_amount'];

            // 1. Create Receipt Record
            $receipt = ImprestReceipt::create([
                'imprest_request_id' => $request->id,
                'received_amount'    => $amount,
                'reference_no'       => $ref,
                'received_at'        => $data['received_at'] ?? now()->toDateString(),
                'receipt_method'     => $data['receipt_method'] ?? 'CBSL RTGS Transfer',
                'bank_name'          => $data['bank_name'] ?? 'Bank of Ceylon - Provincial Treasury Account',
                'account_number'     => $data['account_number'] ?? '7040001234',
                'received_by_user_id'=> $user->id,
                'remarks'            => $data['remarks'] ?? null,
            ]);

            // 2. Recalculate status of the TOD Imprest Request
            $totalReceived = (float) $request->receipts()->sum('received_amount');
            $requested = (float) $request->requested_amount;

            if ($totalReceived >= $requested) {
                $newStatus = ImprestRequest::STATUS_COMPLETED;
                $approvedAt = now();
                $approvedBy = $user->id;
            } elseif ($totalReceived > 0) {
                $newStatus = ImprestRequest::STATUS_PARTIAL;
                $approvedAt = $request->approved_at;
                $approvedBy = $request->approved_by_user_id;
            } else {
                $newStatus = ImprestRequest::STATUS_PENDING;
                $approvedAt = null;
                $approvedBy = null;
            }

            $request->update([
                'status'              => $newStatus,
                'approved_at'         => $approvedAt,
                'approved_by_user_id' => $approvedBy,
            ]);

            // 3. Log Audit
            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'RECORD_TOD_IMPREST_RECEIPT',
                'table_name'   => 'imprest_receipts',
                'record_id'    => $receipt->id,
                'old_values'   => $oldValues,
                'new_values'   => [
                    'request' => $request->fresh()->toArray(),
                    'receipt' => $receipt->toArray(),
                ],
                'performed_at' => now(),
            ]);

            return $receipt;
        });
    }

    /**
     * Get macro summary of TOD Imprests (National Treasury Inflows).
     */
    public function getTodSummary(?int $financialYearId = null): array
    {
        $query = ImprestRequest::query();
        if ($financialYearId) {
            $query->where('financial_year_id', $financialYearId);
        }

        $totalRequested = (float) (clone $query)->sum('requested_amount');

        $receiptsQuery = ImprestReceipt::whereHas('imprestRequest', function ($q) use ($financialYearId) {
            if ($financialYearId) {
                $q->where('financial_year_id', $financialYearId);
            }
        });
        $totalReceived = (float) $receiptsQuery->sum('received_amount');
        $balancePending = max(0.0, $totalRequested - $totalReceived);

        $fulfillmentRate = $totalRequested > 0 ? round(($totalReceived / $totalRequested) * 100, 1) : 0.0;

        $totalRequests = (clone $query)->count();
        $completedCount = (clone $query)->whereIn('status', [ImprestRequest::STATUS_COMPLETED, 'completed'])->count();
        $partialCount = (clone $query)->where('status', ImprestRequest::STATUS_PARTIAL)->count();
        $pendingCount = (clone $query)->where('status', ImprestRequest::STATUS_PENDING)->count();

        // Vote-wise breakdown
        $byVote = Vote::with(['imprestRequests' => function ($q) use ($financialYearId) {
            if ($financialYearId) {
                $q->where('financial_year_id', $financialYearId);
            }
        }])->get()->map(function ($vote) {
            $requested = (float) $vote->imprestRequests->sum('requested_amount');
            $received = (float) $vote->imprestRequests->flatMap->receipts->sum('received_amount');
            return [
                'vote_id'     => $vote->id,
                'vote_number' => $vote->number,
                'description' => $vote->description,
                'requested'   => $requested,
                'received'    => $received,
                'balance'     => max(0.0, $requested - $received),
            ];
        });

        return [
            'total_requested'  => $totalRequested,
            'total_received'   => $totalReceived,
            'balance_pending'  => $balancePending,
            'fulfillment_rate' => $fulfillmentRate,
            'total_requests'   => $totalRequests,
            'completed_count'  => $completedCount,
            'partial_count'    => $partialCount,
            'pending_count'    => $pendingCount,
            'by_vote'          => $byVote,
        ];
    }
}
