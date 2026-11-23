<?php

namespace App\Services;

use App\Models\ProvincialGrantAllocation;
use App\Models\FinancialYear;
use App\Models\BudgetAllocation;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProvincialGrantAllocationService
{
    /**
     * Get macro summary of provincial grant allocations for a financial year.
     */
    public function getAnnualSummary(?int $financialYearId = null): array
    {
        $fy = $financialYearId 
            ? FinancialYear::find($financialYearId) 
            : (FinancialYear::where('is_active', true)->first() ?? FinancialYear::first());

        if (!$fy) {
            return [
                'financial_year'   => null,
                'total_allocation' => 0.0,
                'block_grant'      => 0.0,
                'psdg'             => 0.0,
                'cbg'              => 0.0,
                'other_approved'   => 0.0,
                'grants'           => collect(),
                'vote_allocated'   => 0.0,
                'unallocated_buffer'=> 0.0,
            ];
        }

        $grants = ProvincialGrantAllocation::where('financial_year_id', $fy->id)
            ->orderBy('id')
            ->get();

        $blockGrant    = (float) $grants->where('grant_type', ProvincialGrantAllocation::GRANT_BLOCK)->sum('amount');
        $psdg          = (float) $grants->where('grant_type', ProvincialGrantAllocation::GRANT_PSDG)->sum('amount');
        $cbg           = (float) $grants->where('grant_type', ProvincialGrantAllocation::GRANT_CBG)->sum('amount');
        $otherApproved = (float) $grants->where('grant_type', ProvincialGrantAllocation::GRANT_OTHER)->sum('amount');
        $total         = (float) $grants->sum('amount');

        // Total allocated at departmental vote level for this year
        $voteAllocated = (float) BudgetAllocation::where('financial_year_id', $fy->id)
            ->where('status', 'approved')
            ->sum('amount');

        $unallocatedBuffer = max(0.0, $total - $voteAllocated);

        return [
            'financial_year'    => $fy,
            'total_allocation'  => $total,
            'block_grant'       => $blockGrant,
            'psdg'              => $psdg,
            'cbg'               => $cbg,
            'other_approved'    => $otherApproved,
            'grants'            => $grants,
            'vote_allocated'    => $voteAllocated,
            'unallocated_buffer'=> $unallocatedBuffer,
        ];
    }

    /**
     * Store or update annual grant allocations for a financial year.
     */
    public function saveAnnualAllocation(array $data, User $user): array
    {
        return DB::transaction(function () use ($data, $user) {
            $fyId = (int) $data['financial_year_id'];
            $statuteRef = $data['statute_reference'] ?? null;
            $circularRef = $data['circular_reference'] ?? null;
            $date = $data['allocation_date'] ?? now()->toDateString();
            $status = $data['status'] ?? 'approved';
            $savedGrants = [];

            $isApproved = ($status === 'approved');

            // Standard 4 Grant Types
            $grantDefinitions = [
                ProvincialGrantAllocation::GRANT_BLOCK => [
                    'name'   => 'Block Grant',
                    'amount' => (float) ($data['block_grant_amount'] ?? 0),
                    'desc'   => 'Central Government Block Grant for provincial recurrent expenditure, teachers & healthcare staff salaries, ORE, routine maintenance, and public services.',
                ],
                ProvincialGrantAllocation::GRANT_PSDG => [
                    'name'   => 'Province Specific Development Grant (PSDG)',
                    'amount' => (float) ($data['psdg_amount'] ?? 0),
                    'desc'   => 'Provincial Specific Development Grant for provincial capital development, school infrastructure upgrades, base hospital facilities, and rural irrigation restoration.',
                ],
                ProvincialGrantAllocation::GRANT_CBG => [
                    'name'   => 'Criteria Based Grant (CBG)',
                    'amount' => (float) ($data['cbg_amount'] ?? 0),
                    'desc'   => 'Criteria Based Grant allocated across Northern Province districts (Jaffna, Kilinochchi, Mullaitivu, Vavuniya, Mannar) targeting regional deprivation reduction.',
                ],
                ProvincialGrantAllocation::GRANT_OTHER => [
                    'name'   => 'Other Approved Grants',
                    'amount' => (float) ($data['other_approved_amount'] ?? 0),
                    'desc'   => 'Other approved Central Government, Line Ministry special capital allocations, and matching grant interventions.',
                ],
            ];

            foreach ($grantDefinitions as $grantType => $info) {
                $grant = ProvincialGrantAllocation::updateOrCreate(
                    [
                        'financial_year_id' => $fyId,
                        'grant_type'        => $grantType,
                    ],
                    [
                        'grant_name'         => $info['name'],
                        'amount'             => $info['amount'],
                        'statute_reference'  => $statuteRef,
                        'circular_reference' => $circularRef,
                        'allocation_date'    => $date,
                        'description'        => $data['descriptions'][$grantType] ?? $info['desc'],
                        'remarks'            => $data['remarks'] ?? null,
                        'status'             => $status,
                        'created_by_user_id' => $user->id,
                        'approved_by_user_id'=> $isApproved ? $user->id : null,
                        'approved_at'        => $isApproved ? now() : null,
                    ]
                );

                AuditLog::create([
                    'user_id'      => $user->id,
                    'action'       => 'SAVE_PROVINCIAL_GRANT_ALLOCATION',
                    'table_name'   => 'provincial_grant_allocations',
                    'record_id'    => $grant->id,
                    'old_values'   => null,
                    'new_values'   => $grant->toArray(),
                    'performed_at' => now(),
                ]);

                $savedGrants[] = $grant;
            }

            return $savedGrants;
        });
    }

    /**
     * Approve all grant allocations for a financial year.
     */
    public function approve(int $financialYearId, User $user): void
    {
        DB::transaction(function () use ($financialYearId, $user) {
            $grants = ProvincialGrantAllocation::where('financial_year_id', $financialYearId)->get();

            foreach ($grants as $grant) {
                $grant->update([
                    'status'              => 'approved',
                    'approved_by_user_id' => $user->id,
                    'approved_at'         => now(),
                ]);

                AuditLog::create([
                    'user_id'      => $user->id,
                    'action'       => 'APPROVE_PROVINCIAL_GRANT_ALLOCATION',
                    'table_name'   => 'provincial_grant_allocations',
                    'record_id'    => $grant->id,
                    'old_values'   => ['status' => 'draft'],
                    'new_values'   => ['status' => 'approved', 'approved_by_user_id' => $user->id],
                    'performed_at' => now(),
                ]);
            }
        });
    }
}
