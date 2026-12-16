<?php

namespace App\Services;

use App\Models\Institution;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\AllocationDistribution;
use App\Models\BudgetAllocation;
use App\Models\SupplementaryAllocation;
use App\Models\Virement;
use App\Models\ImprestTypeSetting;
use App\Models\InstitutionImprestRequest;
use App\Models\InstitutionImprestRequestItem;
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
     * Compute live available balance for an Institution + Financial Year + ImprestTypeSetting item.
     */
    public function getItemAvailability(
        int $institutionId,
        int $financialYearId,
        ImprestTypeSetting $setting,
        ?int $excludeRequestId = null,
        ?int $month = null
    ): array {
        $fy = FinancialYear::find($financialYearId);
        $isLineMinistry = $setting->category === ImprestTypeSetting::CATEGORY_LINE_MINISTRY;

        // Matching votes assigned to this institution
        $votesQuery = Vote::where(function ($q) use ($institutionId) {
            $q->where('institution_id', $institutionId)
              ->orWhereHas('institutions', function ($iq) use ($institutionId) {
                  $iq->where('institutions.id', $institutionId);
              });
        });

        $totalAllocated = 0.0;
        $primaryVote = null;
        $primaryHead = null;

        if ($setting->category === ImprestTypeSetting::CATEGORY_RECURRENT) {
            if ($setting->sub_project_id) {
                $spCode = $setting->subProject?->code;
                $votesQuery->where(function ($q) use ($setting, $spCode) {
                    $q->where('sub_project_id', $setting->sub_project_id);
                    if ($spCode !== null && $spCode !== '') {
                        $q->orWhereRaw('CAST(sub_project AS UNSIGNED) = ?', [(int) $spCode]);
                    }
                });
            }

            $objectCodes = $setting->object_codes_list;
            if (!empty($objectCodes)) {
                $votesQuery->whereIn('object_code', $objectCodes);
            }

            $matchedVotes = $votesQuery->get();
            $voteIds = $matchedVotes->pluck('id');
            $primaryVote = $matchedVotes->first();
            $primaryHead = !empty($objectCodes)
                ? FinancialHead::whereIn('code', $objectCodes)->first()
                : null;

            if ($voteIds->isNotEmpty()) {
                $allocSum = (float) BudgetAllocation::whereIn('vote_id', $voteIds)
                    ->where('financial_year_id', $financialYearId)
                    ->where('status', 'approved')
                    ->sum('amount');

                if ($allocSum == 0 && $fy && (int) $fy->year === 2026) {
                    $allocSum = (float) $matchedVotes->sum('initial_budget_2026');
                }

                $suppSum = (float) SupplementaryAllocation::whereIn('vote_id', $voteIds)
                    ->where('financial_year_id', $financialYearId)
                    ->where('status', 'approved')
                    ->sum('amount');

                $virSum = (float) Virement::whereIn('vote_id', $voteIds)
                    ->where('financial_year_id', $financialYearId)
                    ->sum('amount');

                $totalAllocated = max(0.0, $allocSum + $suppSum - $virSum);
            }
        } elseif ($setting->category === ImprestTypeSetting::CATEGORY_CAPITAL) {
            if ($setting->sub_project_id) {
                $spCode = $setting->subProject?->code;
                $votesQuery->where(function ($q) use ($setting, $spCode) {
                    $q->where('sub_project_id', $setting->sub_project_id);
                    if ($spCode !== null && $spCode !== '') {
                        $q->orWhereRaw('CAST(sub_project AS UNSIGNED) = ?', [(int) $spCode]);
                    }
                });
            }

            $matchedVotes = (clone $votesQuery)
                ->whereRaw('CAST(object_code AS UNSIGNED) >= 2000')
                ->get();

            // Fallback to all votes under that sub-project if none have object_code >= 2000
            if ($matchedVotes->isEmpty()) {
                $matchedVotes = $votesQuery->get();
            }

            $voteIds = $matchedVotes->pluck('id');
            $primaryVote = $matchedVotes->first();
            $primaryHead = $primaryVote && $primaryVote->object_code
                ? FinancialHead::where('code', $primaryVote->object_code)->first()
                : null;

            if ($voteIds->isNotEmpty()) {
                $allocSum = (float) BudgetAllocation::whereIn('vote_id', $voteIds)
                    ->where('financial_year_id', $financialYearId)
                    ->where('status', 'approved')
                    ->sum('amount');

                if ($allocSum == 0 && $fy && (int) $fy->year === 2026) {
                    $allocSum = (float) $matchedVotes->sum('initial_budget_2026');
                }

                $suppSum = (float) SupplementaryAllocation::whereIn('vote_id', $voteIds)
                    ->where('financial_year_id', $financialYearId)
                    ->where('status', 'approved')
                    ->sum('amount');

                $virSum = (float) Virement::whereIn('vote_id', $voteIds)
                    ->where('financial_year_id', $financialYearId)
                    ->sum('amount');

                $totalAllocated = max(0.0, $allocSum + $suppSum - $virSum);
            }
        } else {
            // Line Ministry: Sub-Project dependent (same as Capital), with fallback to ministry supplementary allocations
            if ($setting->sub_project_id) {
                $spCode = $setting->subProject?->code;
                $votesQuery->where(function ($q) use ($setting, $spCode) {
                    $q->where('sub_project_id', $setting->sub_project_id);
                    if ($spCode !== null && $spCode !== '') {
                        $q->orWhereRaw('CAST(sub_project AS UNSIGNED) = ?', [(int) $spCode]);
                    }
                });

                $matchedVotes = $votesQuery->get();
                $voteIds = $matchedVotes->pluck('id');
                $primaryVote = $matchedVotes->first();
                $primaryHead = $primaryVote && $primaryVote->object_code
                    ? FinancialHead::where('code', $primaryVote->object_code)->first()
                    : null;

                if ($voteIds->isNotEmpty()) {
                    $allocSum = (float) BudgetAllocation::whereIn('vote_id', $voteIds)
                        ->where('financial_year_id', $financialYearId)
                        ->where('status', 'approved')
                        ->sum('amount');

                    if ($allocSum == 0 && $fy && (int) $fy->year === 2026) {
                        $allocSum = (float) $matchedVotes->sum('initial_budget_2026');
                    }

                    $suppSum = (float) SupplementaryAllocation::whereIn('vote_id', $voteIds)
                        ->where('financial_year_id', $financialYearId)
                        ->where('status', 'approved')
                        ->sum('amount');

                    $virSum = (float) Virement::whereIn('vote_id', $voteIds)
                        ->where('financial_year_id', $financialYearId)
                        ->sum('amount');

                    $totalAllocated = max(0.0, $allocSum + $suppSum - $virSum);
                }
            } else {
                $instVoteIds = $votesQuery->pluck('id');
                if ($instVoteIds->isNotEmpty()) {
                    $totalAllocated = (float) SupplementaryAllocation::whereIn('vote_id', $instVoteIds)
                        ->where('financial_year_id', $financialYearId)
                        ->where('source', 'ministry')
                        ->where('status', 'approved')
                        ->sum('amount');
                }
            }
        }

        // Already requested (Submitted / Certified / Verified / Ready to Release / Pending Release Approval / Released awaiting receipt) but not yet received by institute
        $pendingRequested = (float) InstitutionImprestRequestItem::where('imprest_type_setting_id', $setting->id)
            ->whereHas('imprestRequest', function ($q) use ($institutionId, $financialYearId, $excludeRequestId) {
                $q->where('institution_id', $institutionId)
                  ->where('financial_year_id', $financialYearId)
                  ->whereIn('status', [
                      InstitutionImprestRequest::STATUS_SUBMITTED,
                      InstitutionImprestRequest::STATUS_CERTIFIED,
                      InstitutionImprestRequest::STATUS_VERIFIED,
                      InstitutionImprestRequest::STATUS_READY_TO_RELEASE,
                      InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL,
                      InstitutionImprestRequest::STATUS_RELEASED,
                  ]);
                if ($excludeRequestId) {
                    $q->where('id', '!=', $excludeRequestId);
                }
            })
            ->selectRaw('COALESCE(SUM(COALESCE(approved_amount, recommended_amount, requested_amount)), 0) as total')
            ->value('total');
        $pendingRequested = round($pendingRequested, 2);

        // Total Received Imprest = Issued (Release-Approved / Disbursed) imprests for this Institution + FY + Setting
        $issuedItems = InstitutionImprestRequestItem::with(['imprestRequest.distributions'])
            ->where('imprest_type_setting_id', $setting->id)
            ->whereHas('imprestRequest', function ($q) use ($institutionId, $financialYearId, $excludeRequestId) {
                $q->where('institution_id', $institutionId)
                  ->where('financial_year_id', $financialYearId)
                  ->where('status', InstitutionImprestRequest::STATUS_ISSUED);
                if ($excludeRequestId) {
                    $q->where('id', '!=', $excludeRequestId);
                }
            })
            ->get();

        $totalReceivedImprest = 0.0;
        $releasedForMonth = 0.0;
        foreach ($issuedItems as $issuedItem) {
            $parentReq = $issuedItem->imprestRequest;
            $itemAmt = $issuedItem->approved_amount !== null
                ? (float) $issuedItem->approved_amount
                : ($issuedItem->recommended_amount !== null
                    ? (float) $issuedItem->recommended_amount
                    : (float) $issuedItem->requested_amount);
            $reqTotal = $parentReq
                ? (float) ($parentReq->approved_amount !== null
                    ? $parentReq->approved_amount
                    : ($parentReq->recommended_amount !== null ? $parentReq->recommended_amount : $parentReq->requested_amount))
                : 0.0;
            $releasedTotal = $parentReq ? (float) $parentReq->distributions->sum('released_amount') : 0.0;

            $effectiveAmt = ($releasedTotal > 0 && $reqTotal > 0 && abs($releasedTotal - $reqTotal) > 0.005)
                ? round($itemAmt * ($releasedTotal / $reqTotal), 2)
                : $itemAmt;

            $totalReceivedImprest += $effectiveAmt;
            if ($month !== null && $parentReq && (int) $parentReq->month === (int) $month) {
                $releasedForMonth += $effectiveAmt;
            }
        }
        $totalReceivedImprest = round($totalReceivedImprest, 2);
        $releasedForMonth = round($releasedForMonth, 2);

        $balanceAfterReleased = max(0.0, $totalAllocated - $totalReceivedImprest);
        $remainingMonths = $month !== null ? max(1, 13 - (int) $month) : max(1, 13 - (int) date('n'));
        $imprestLimitPerMonth = round($balanceAfterReleased / $remainingMonths, 2);

        $totalUsed = round($totalReceivedImprest + $pendingRequested, 2);
        $availableBalance = max(0.0, round($totalAllocated - $totalUsed, 2));

        return [
            'total_allocated'                  => $totalAllocated,
            'formatted_allocated'              => number_format($totalAllocated, 2),
            'total_used'                       => $totalUsed,
            'pending_requested'                => $pendingRequested,
            'formatted_pending_requested'      => number_format($pendingRequested, 2),
            'total_received_imprest'           => $totalReceivedImprest,
            'formatted_received_imprest'       => number_format($totalReceivedImprest, 2),
            'released_for_month'               => $releasedForMonth,
            'formatted_released_for_month'     => number_format($releasedForMonth, 2),
            'balance_after_released'           => $balanceAfterReleased,
            'formatted_balance_after_released' => number_format($balanceAfterReleased, 2),
            'remaining_months'                 => $remainingMonths,
            'imprest_limit_per_month'          => $imprestLimitPerMonth,
            'available_balance'                => $availableBalance,
            'formatted_available'              => number_format($availableBalance, 2),
            'is_line_ministry'                 => $isLineMinistry,
            'primary_vote_id'                  => $primaryVote?->id,
            'primary_head_id'                  => $primaryHead?->id,
        ];
    }

    /**
     * Evaluate adequacy of funds for a specific request.
     */
    public function evaluateRequest(InstitutionImprestRequest $request): array
    {
        $requestMonth = (int) ($request->month ?: date('n'));
        $remainingMonths = max(1, 13 - $requestMonth);

        if ($request->items()->exists()) {
            $request->loadMissing('items.setting.subProject');

            $itemAudits = [];
            $totalNetAllocation = 0.0;
            $totalReleasedUpToNow = 0.0;
            $totalBalanceAllocation = 0.0;
            $totalImprestLimitPerMonth = 0.0;
            $totalReleasedThisMonth = 0.0;
            $itemsExceedingMonthlyLimit = 0;
            $settingIds = [];
            $isLineMinistry = $request->request_type === ImprestTypeSetting::CATEGORY_LINE_MINISTRY;

            foreach ($request->items as $item) {
                if ($item->setting) {
                    $settingIds[] = $item->setting->id;
                    $avail = $this->getItemAvailability(
                        $request->institution_id,
                        $request->financial_year_id,
                        $item->setting,
                        $request->id,
                        $requestMonth
                    );
                    $netAlloc = (float) $avail['total_allocated'];
                    $releasedUpToNow = (float) $avail['total_received_imprest'];
                    $balanceAlloc = (float) $avail['balance_after_released'];
                    $limitPerMonth = (float) $avail['imprest_limit_per_month'];
                    $releasedThisMonth = (float) $avail['released_for_month'];
                } else {
                    $netAlloc = (float) $item->available_balance;
                    $releasedUpToNow = 0.0;
                    $balanceAlloc = max(0.0, $netAlloc - $releasedUpToNow);
                    $limitPerMonth = round($balanceAlloc / $remainingMonths, 2);
                    $releasedThisMonth = 0.0;
                }

                $itemRequested = (float) $item->requested_amount;
                $itemRecommended = $item->recommended_amount !== null ? (float) $item->recommended_amount : null;
                $itemApproved = $item->approved_amount !== null ? (float) $item->approved_amount : null;
                $itemEffective = $itemApproved !== null
                    ? $itemApproved
                    : ($itemRecommended !== null ? $itemRecommended : $itemRequested);
                $monthTotalWithRequest = round($releasedThisMonth + $itemEffective, 2);
                $monthlyLimitVariance = round($limitPerMonth - $monthTotalWithRequest, 2);
                $isWithinMonthlyLimit = ($isLineMinistry && $limitPerMonth <= 0)
                    || ($limitPerMonth > 0 && $monthTotalWithRequest <= ($limitPerMonth + 0.005));
                if (!$isWithinMonthlyLimit) {
                    $itemsExceedingMonthlyLimit++;
                }
                $monthlyUtilizationPct = $limitPerMonth > 0
                    ? round(($monthTotalWithRequest / $limitPerMonth) * 100, 1)
                    : ($monthTotalWithRequest > 0 ? 100.0 : 0.0);

                $itemAudits[] = [
                    'item_id'                        => $item->id,
                    'item_name'                      => $item->item_name,
                    'requested_amount'               => $itemRequested,
                    'recommended_amount'             => $itemRecommended,
                    'approved_amount'                => $itemApproved,
                    'effective_amount'               => $itemEffective,
                    'net_allocation'                 => $netAlloc,
                    'released_up_to_now'             => $releasedUpToNow,
                    'balance_allocation'             => $balanceAlloc,
                    'remaining_months'               => $remainingMonths,
                    'imprest_limit_per_month'        => $limitPerMonth,
                    'released_this_month'            => $releasedThisMonth,
                    'month_total_with_request'       => $monthTotalWithRequest,
                    'remaining_monthly_limit_before' => max(0.0, round($limitPerMonth - $releasedThisMonth, 2)),
                    'monthly_limit_variance'         => $monthlyLimitVariance,
                    'is_within_monthly_limit'        => $isWithinMonthlyLimit,
                    'monthly_utilization_pct'        => $monthlyUtilizationPct,
                ];

                $totalNetAllocation += $netAlloc;
                $totalReleasedUpToNow += $releasedUpToNow;
                $totalBalanceAllocation += $balanceAlloc;
                $totalImprestLimitPerMonth += $limitPerMonth;
                $totalReleasedThisMonth += $releasedThisMonth;
            }

            $priorIssued = !empty($settingIds)
                ? InstitutionImprestDistribution::with('imprestRequest')
                    ->whereHas('imprestRequest', function ($q) use ($request, $settingIds) {
                        $q->where('institution_id', $request->institution_id)
                          ->where('financial_year_id', $request->financial_year_id)
                          ->where('status', InstitutionImprestRequest::STATUS_ISSUED)
                          ->where('id', '!=', $request->id)
                          ->whereHas('items', function ($iq) use ($settingIds) {
                              $iq->whereIn('imprest_type_setting_id', array_unique($settingIds));
                          });
                    })
                    ->orderBy('released_at', 'desc')
                    ->get()
                : collect();

            $available = round($totalBalanceAllocation, 2);
            $requested = (float) $request->requested_amount;
            $isSufficient = $isLineMinistry || ($requested <= $available && $available > 0);
            $variance = $available - $requested;
            $recommendedAmount = $isLineMinistry ? $requested : ($isSufficient ? $requested : max(0.0, $available));

            $totalLimitRounded = round($totalImprestLimitPerMonth, 2);
            $totalReleasedMonthRounded = round($totalReleasedThisMonth, 2);
            $overallMonthTotal = round($totalReleasedMonthRounded + $requested, 2);
            $overallMonthlyLimitVariance = round($totalLimitRounded - $overallMonthTotal, 2);
            $overallWithinMonthlyLimit = $itemsExceedingMonthlyLimit === 0;
            $overallMonthlyUtilizationPct = $totalLimitRounded > 0
                ? round(($overallMonthTotal / $totalLimitRounded) * 100, 1)
                : ($overallMonthTotal > 0 ? 100.0 : 0.0);

            return [
                'total_distributed'             => round($totalNetAllocation, 2),
                'total_issued'                  => round($totalReleasedUpToNow, 2),
                'total_in_pipeline'             => 0.0,
                'available_balance'             => $available,
                'uncommitted_balance'           => $available,
                'remaining_months'              => $remainingMonths,
                'imprest_limit_per_month'       => $totalLimitRounded,
                'released_this_month'           => $totalReleasedMonthRounded,
                'month_total_with_request'      => $overallMonthTotal,
                'monthly_limit_variance'        => $overallMonthlyLimitVariance,
                'is_within_monthly_limit'       => $overallWithinMonthlyLimit,
                'items_exceeding_monthly_limit' => $itemsExceedingMonthlyLimit,
                'monthly_utilization_pct'       => $overallMonthlyUtilizationPct,
                'item_audits'                   => $itemAudits,
                'distribution_records'          => collect(),
                'prior_issued'                  => $priorIssued,
                'requested_amount'              => $requested,
                'is_sufficient'                 => $isSufficient,
                'variance'                      => $variance,
                'recommended_amount'            => $recommendedAmount,
            ];
        }

        if (!$request->vote_id || !$request->financial_head_id) {
            $requested = (float) $request->requested_amount;
            return [
                'total_distributed'             => 0.0,
                'total_issued'                  => 0.0,
                'total_in_pipeline'             => 0.0,
                'available_balance'             => 0.0,
                'uncommitted_balance'           => 0.0,
                'remaining_months'              => $remainingMonths,
                'imprest_limit_per_month'       => 0.0,
                'released_this_month'           => 0.0,
                'month_total_with_request'      => $requested,
                'monthly_limit_variance'        => 0.0,
                'is_within_monthly_limit'       => true,
                'items_exceeding_monthly_limit' => 0,
                'monthly_utilization_pct'       => 0.0,
                'item_audits'                   => [],
                'distribution_records'          => collect(),
                'prior_issued'                  => collect(),
                'requested_amount'              => $requested,
                'is_sufficient'                 => true,
                'variance'                      => 0.0,
                'recommended_amount'            => $requested,
            ];
        }

        $availability = $this->getAvailability(
            $request->institution_id,
            $request->financial_year_id,
            $request->vote_id,
            $request->financial_head_id,
            $request->id
        );

        $releasedThisMonth = (float) InstitutionImprestDistribution::whereHas('imprestRequest', function ($q) use ($request, $requestMonth) {
            $q->where('institution_id', $request->institution_id)
              ->where('financial_year_id', $request->financial_year_id)
              ->where('vote_id', $request->vote_id)
              ->where('financial_head_id', $request->financial_head_id)
              ->where('month', $requestMonth)
              ->where('status', InstitutionImprestRequest::STATUS_ISSUED)
              ->where('id', '!=', $request->id);
        })->sum('released_amount');

        $requested = (float) $request->requested_amount;
        $available = $availability['available_balance'];
        $isSufficient = $requested <= $available && $available > 0;
        $variance = $available - $requested; // positive = surplus, negative = deficit

        $recommendedAmount = $isSufficient ? $requested : max(0.0, $available);

        $limitPerMonth = round($available / $remainingMonths, 2);
        $releasedThisMonthRounded = round($releasedThisMonth, 2);
        $monthTotalWithRequest = round($releasedThisMonthRounded + $requested, 2);
        $monthlyLimitVariance = round($limitPerMonth - $monthTotalWithRequest, 2);
        $isWithinMonthlyLimit = $limitPerMonth > 0 && $monthTotalWithRequest <= ($limitPerMonth + 0.005);
        $monthlyUtilizationPct = $limitPerMonth > 0
            ? round(($monthTotalWithRequest / $limitPerMonth) * 100, 1)
            : ($monthTotalWithRequest > 0 ? 100.0 : 0.0);

        return array_merge($availability, [
            'remaining_months'              => $remainingMonths,
            'imprest_limit_per_month'       => $limitPerMonth,
            'released_this_month'           => $releasedThisMonthRounded,
            'month_total_with_request'      => $monthTotalWithRequest,
            'monthly_limit_variance'        => $monthlyLimitVariance,
            'is_within_monthly_limit'       => $isWithinMonthlyLimit,
            'items_exceeding_monthly_limit' => $isWithinMonthlyLimit ? 0 : 1,
            'monthly_utilization_pct'       => $monthlyUtilizationPct,
            'item_audits'                   => [],
            'requested_amount'              => $requested,
            'is_sufficient'                 => $isSufficient,
            'variance'                      => $variance,
            'recommended_amount'            => $recommendedAmount,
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
     * Generate standard payment reference for imprest release/receipt: IMP-PAY/YYYY/HEAD/001
     */
    public function generatePaymentReference(FinancialYear $financialYear, ?Institution $institution = null): string
    {
        $year = $financialYear->year;
        $head = $institution ? ($institution->head_no ?: ($institution->vote_code ?: ($institution->code ?: 'INST'))) : null;

        if ($head) {
            $prefix = sprintf('IMP-PAY/%d/%s/', $year, $head);
            $count = InstitutionImprestDistribution::where('payment_reference', 'like', $prefix . '%')->count() + 1;

            do {
                $ref = sprintf('%s%03d', $prefix, $count++);
            } while (InstitutionImprestDistribution::where('payment_reference', $ref)->exists());

            return $ref;
        }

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

            $hasItems = !empty($data['items']) && is_array($data['items']);
            $preparedItems = [];
            $totalRequested = (float) ($data['requested_amount'] ?? 0);
            $primaryVoteId = $data['vote_id'] ?? null;
            $primaryHeadId = $data['financial_head_id'] ?? null;
            $requestType = $data['request_type'] ?? null;
            $description = trim((string) ($data['description'] ?? ''));

            if ($hasItems) {
                $totalRequested = 0.0;
                $summaryParts = [];

                foreach ($data['items'] as $itemRow) {
                    $setting = ImprestTypeSetting::with('subProject')->findOrFail($itemRow['imprest_type_setting_id']);
                    $avail = $this->getItemAvailability($institution->id, $financialYear->id, $setting);
                    $amt = round((float) $itemRow['requested_amount'], 2);
                    $totalRequested += $amt;

                    if (!$primaryVoteId && !empty($avail['primary_vote_id'])) {
                        $primaryVoteId = $avail['primary_vote_id'];
                    }
                    if (!$primaryHeadId && !empty($avail['primary_head_id'])) {
                        $primaryHeadId = $avail['primary_head_id'];
                    }

                    $codesList = $setting->object_codes_list;
                    $preparedItems[] = [
                        'imprest_type_setting_id' => $setting->id,
                        'request_type'            => $setting->category,
                        'sub_project_id'          => $setting->sub_project_id,
                        'object_code'             => !empty($codesList) ? \Illuminate\Support\Str::limit(implode(', ', $codesList), 185, '...') : null,
                        'item_name'               => $setting->dropdown_label,
                        'available_balance'       => $avail['available_balance'],
                        'requested_amount'        => $amt,
                        'remarks'                 => $itemRow['remarks'] ?? null,
                    ];

                    $summaryParts[] = $setting->dropdown_label;
                }

                if ($description === '') {
                    $typeLabel = match ($requestType) {
                        'recurrent'     => 'Recurrent',
                        'capital'       => 'Capital',
                        'line_ministry' => 'Line Ministry',
                        default         => 'Imprest',
                    };
                    $description = $typeLabel . ' Imprest Request: ' . implode(', ', array_slice($summaryParts, 0, 5));
                }
            }

            $imprest = InstitutionImprestRequest::create([
                'institution_id'     => $institution->id,
                'financial_year_id'  => $financialYear->id,
                'vote_id'            => $primaryVoteId,
                'financial_head_id'  => $primaryHeadId,
                'request_type'       => $requestType,
                'month'              => (int) $data['month'],
                'requested_amount'   => round($totalRequested, 2),
                'description'        => $description ?: null,
                'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
                'reference_no'       => $referenceNo,
                'submitted_at'       => $data['submitted_at'] ?? now()->toDateString(),
                'created_by_user_id' => $user->id,
            ]);

            foreach ($preparedItems as $itemData) {
                $imprest->items()->create($itemData);
            }

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'REQUEST_IMPREST',
                'table_name'   => 'institution_imprest_requests',
                'record_id'    => $imprest->id,
                'old_values'   => null,
                'new_values'   => $imprest->load('items')->toArray(),
                'performed_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id'   => $imprest->id,
                'approver_user_id' => $user->id,
                'action'           => 'submit',
                'comment'          => 'Imprest requested by Institute ' . ($user->designation ?: 'User') . ' and submitted for administrative certification.',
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
                'comment'          => $remarks ?: 'Certified by Institute ' . ($user->designation ?: 'Admin') . ' and forwarded to Northern Provincial Treasury.',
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
        ?string $remarks = null,
        array $itemRecommendedAmounts = []
    ): InstitutionImprestRequest {
        return DB::transaction(function () use ($request, $user, $recommendedAmount, $remarks, $itemRecommendedAmounts) {
            $oldValues = $request->loadMissing('items')->toArray();

            if ($request->items->isNotEmpty() && !empty($itemRecommendedAmounts)) {
                $sumRecommended = 0.0;
                foreach ($request->items as $item) {
                    $key = (string) $item->id;
                    $adjAmt = array_key_exists($key, $itemRecommendedAmounts)
                        ? round((float) $itemRecommendedAmounts[$key], 2)
                        : (array_key_exists($item->id, $itemRecommendedAmounts)
                            ? round((float) $itemRecommendedAmounts[$item->id], 2)
                            : round((float) $item->requested_amount, 2));

                    $item->update(['recommended_amount' => max(0.0, $adjAmt)]);
                    $sumRecommended += max(0.0, $adjAmt);
                }
                $recommendedAmount = round($sumRecommended, 2);
            }

            $eval = $this->evaluateRequest($request->fresh('items'));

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
                'new_values'   => $request->fresh('items')->toArray(),
                'performed_at' => now(),
            ]);

            $limitStatus = ($eval['is_within_monthly_limit'] ?? true)
                ? 'Within Monthly Limit'
                : 'Exceeds Monthly Limit';
            $remarksPart = trim((string) ($remarks ?? ''));

            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'verify',
                'comment'          => sprintf(
                    'Budget availability verified: Balance Allocation LKR %s. Requested Amount: LKR %s. Adjusted / Recommended Amount: LKR %s (%s).%s',
                    number_format($eval['available_balance'], 2),
                    number_format((float) $request->requested_amount, 2),
                    number_format($recommendedAmount, 2),
                    $limitStatus,
                    $remarksPart !== '' ? ' Remarks: ' . $remarksPart : ''
                ),
                'acted_at'         => now(),
            ]);

            return $request;
        });
    }

    /**
     * Step 4: Treasury Admin approves verified request (with optional per-item adjustment)
     * and adds it to the Ready to Release Imprest List.
     */
    public function approveForRelease(
        InstitutionImprestRequest $request,
        User $user,
        float $approvedAmount,
        ?string $remarks = null,
        array $itemApprovedAmounts = []
    ): InstitutionImprestRequest {
        return DB::transaction(function () use ($request, $user, $approvedAmount, $remarks, $itemApprovedAmounts) {
            $oldValues = $request->loadMissing('items')->toArray();

            if ($request->items->isNotEmpty() && !empty($itemApprovedAmounts)) {
                $sumApproved = 0.0;
                foreach ($request->items as $item) {
                    $key = (string) $item->id;
                    $fallback = $item->recommended_amount !== null
                        ? (float) $item->recommended_amount
                        : (float) $item->requested_amount;
                    $adjAmt = array_key_exists($key, $itemApprovedAmounts)
                        ? round((float) $itemApprovedAmounts[$key], 2)
                        : (array_key_exists($item->id, $itemApprovedAmounts)
                            ? round((float) $itemApprovedAmounts[$item->id], 2)
                            : round($fallback, 2));

                    $adjAmt = max(0.0, $adjAmt);
                    $item->update(['approved_amount' => $adjAmt]);
                    $sumApproved += $adjAmt;
                }
                $approvedAmount = round($sumApproved, 2);
            } elseif ($request->items->isNotEmpty()) {
                foreach ($request->items as $item) {
                    $fallback = $item->recommended_amount !== null
                        ? (float) $item->recommended_amount
                        : (float) $item->requested_amount;
                    $item->update(['approved_amount' => round($fallback, 2)]);
                }
            }

            $approvedAmount = max(0.0, round($approvedAmount, 2));

            $request->update([
                'status'              => InstitutionImprestRequest::STATUS_READY_TO_RELEASE,
                'approved_by_user_id' => $user->id,
                'approved_at'         => now(),
                'approved_amount'     => $approvedAmount,
                'admin_remarks'       => $remarks,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'APPROVE_FOR_RELEASE',
                'table_name'   => 'institution_imprest_requests',
                'record_id'    => $request->id,
                'old_values'   => $oldValues,
                'new_values'   => $request->fresh('items')->toArray(),
                'performed_at' => now(),
            ]);

            $remarksPart = trim((string) ($remarks ?? ''));
            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'approve_for_release',
                'comment'          => sprintf(
                    '%s approved imprest for release (Approved Amount: LKR %s) and added to Ready to Release List.%s',
                    $user->designation ?: 'Treasury Admin',
                    number_format($approvedAmount, 2),
                    $remarksPart !== '' ? ' Remarks: ' . $remarksPart : ''
                ),
                'acted_at'         => now(),
            ]);

            return $request->fresh('items');
        });
    }

    /**
     * Step 5: Treasury User selects Ready-to-Release imprests, enters Cheque No & Cheque Date,
     * and forwards them to Treasury Admin for final Release Approval.
     *
     * @param array<int, array{imprest_id:int, cheque_number:string, cheque_date:string}> $releaseEntries
     */
    public function submitForReleaseApproval(
        array $releaseEntries,
        User $user,
        ?string $remarks = null
    ): \Illuminate\Support\Collection {
        return DB::transaction(function () use ($releaseEntries, $user, $remarks) {
            $updated = collect();

            foreach ($releaseEntries as $entry) {
                $imprest = InstitutionImprestRequest::with('institution')
                    ->lockForUpdate()
                    ->findOrFail($entry['imprest_id']);

                if (!$imprest->isReadyToRelease()) {
                    throw new \RuntimeException("Imprest request '{$imprest->reference_no}' is not in Ready to Release status.");
                }

                $oldValues = $imprest->toArray();
                $chequeNo = trim((string) $entry['cheque_number']);
                $chequeDate = $entry['cheque_date'];

                $imprest->update([
                    'status'                       => InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL,
                    'release_cheque_number'        => $chequeNo,
                    'release_cheque_date'          => $chequeDate,
                    'release_submitted_by_user_id' => $user->id,
                    'release_submitted_at'         => now(),
                    'release_remarks'              => $remarks,
                ]);

                AuditLog::create([
                    'user_id'      => $user->id,
                    'action'       => 'SUBMIT_FOR_RELEASE_APPROVAL',
                    'table_name'   => 'institution_imprest_requests',
                    'record_id'    => $imprest->id,
                    'old_values'   => $oldValues,
                    'new_values'   => $imprest->fresh()->toArray(),
                    'performed_at' => now(),
                ]);

                $remarksPart = trim((string) ($remarks ?? ''));
                ApprovalHistory::create([
                    'transaction_id'   => $imprest->id,
                    'approver_user_id' => $user->id,
                    'action'           => 'submit_release',
                    'comment'          => sprintf(
                        'Cheque No: %s (Date: %s) entered for LKR %s and forwarded to Treasury Admin for release approval.%s',
                        $chequeNo,
                        \Carbon\Carbon::parse($chequeDate)->format('d M Y'),
                        number_format($imprest->effective_approved_amount, 2),
                        $remarksPart !== '' ? ' Remarks: ' . $remarksPart : ''
                    ),
                    'acted_at'         => now(),
                ]);

                $updated->push($imprest->fresh());
            }

            return $updated;
        });
    }

    /**
     * Step 6: Treasury Admin approves the submitted release -> creates disbursement record,
     * marks status as ISSUED, and credits the related Institution's Received Imprest.
     */
    public function approveRelease(
        InstitutionImprestRequest $request,
        User $user,
        ?string $adminRemarks = null
    ): InstitutionImprestDistribution {
        return DB::transaction(function () use ($request, $user, $adminRemarks) {
            $oldValues = $request->toArray();

            $releasedAmount = $request->effective_approved_amount;
            $paymentRef = $this->generatePaymentReference($request->financialYear, $request->institution);
            $chequeNo = $request->release_cheque_number ?: '-';
            $chequeDate = $request->release_cheque_date
                ? $request->release_cheque_date->toDateString()
                : now()->toDateString();

            $distribution = InstitutionImprestDistribution::create([
                'institution_imprest_request_id' => $request->id,
                'released_amount'                => $releasedAmount,
                'payment_reference'              => $paymentRef,
                'payment_method'                 => 'Treasury Cheque',
                'bank_name'                      => $request->institution->bank_name ?: "People's Bank",
                'account_number'                 => $request->institution->account_number ?: '',
                'released_at'                    => $chequeDate,
                'issued_by_user_id'              => $user->id,
                'remarks'                        => $adminRemarks ?: "Release approved by Treasury Admin (Ref: {$paymentRef}, Cheque No: {$chequeNo}).",
            ]);

            $request->update([
                'status'                      => InstitutionImprestRequest::STATUS_RELEASED,
                'approved_by_user_id'         => $request->approved_by_user_id ?? $user->id,
                'approved_at'                 => $request->approved_at ?? now(),
                'release_approved_by_user_id' => $user->id,
                'release_approved_at'         => now(),
                'admin_remarks'               => $adminRemarks ?: $request->admin_remarks,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'APPROVE_IMPREST_RELEASE',
                'table_name'   => 'institution_imprest_distributions',
                'record_id'    => $distribution->id,
                'old_values'   => $oldValues,
                'new_values'   => [
                    'request'      => $request->fresh()->toArray(),
                    'distribution' => $distribution->toArray(),
                ],
                'performed_at' => now(),
            ]);

            $remarksPart = trim((string) ($adminRemarks ?? ''));
            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'release_approved',
                'comment'          => sprintf(
                    '%s approved imprest release of LKR %s (Ref: %s, Cheque No: %s, Date: %s). Awaiting Institute User receipt entry (Receipt No & Received Date).%s',
                    $user->designation ?: 'Treasury Admin',
                    number_format($releasedAmount, 2),
                    $paymentRef,
                    $chequeNo,
                    \Carbon\Carbon::parse($chequeDate)->format('d M Y'),
                    $remarksPart !== '' ? ' Remarks: ' . $remarksPart : ''
                ),
                'acted_at'         => now(),
            ]);

            return $distribution;
        });
    }

    /**
     * Step 7: Institute User enters Receipt Number & Received Date to acknowledge receipt of released imprest.
     * Only after this acknowledgement is the imprest credited (STATUS_ISSUED) to the Institution's Received Imprests.
     */
    public function acknowledgeReceipt(
        InstitutionImprestRequest $request,
        User $user,
        string $receiptNumber,
        string $receivedDate,
        ?string $remarks = null
    ): InstitutionImprestRequest {
        return DB::transaction(function () use ($request, $user, $receiptNumber, $receivedDate, $remarks) {
            $oldValues = $request->toArray();
            $cleanReceiptNo = trim($receiptNumber);

            $request->update([
                'status'              => InstitutionImprestRequest::STATUS_ISSUED,
                'receipt_number'      => $cleanReceiptNo,
                'received_date'       => $receivedDate,
                'received_by_user_id' => $user->id,
                'received_at'         => now(),
                'receipt_remarks'     => $remarks,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'ACKNOWLEDGE_IMPREST_RECEIPT',
                'table_name'   => 'institution_imprest_requests',
                'record_id'    => $request->id,
                'old_values'   => $oldValues,
                'new_values'   => $request->fresh()->toArray(),
                'performed_at' => now(),
            ]);

            $distSum = (float) $request->distributions()->sum('released_amount');
            $receivedAmt = $distSum > 0 ? $distSum : $request->effective_approved_amount;
            $remarksPart = trim((string) ($remarks ?? ''));

            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'received',
                'comment'          => sprintf(
                    'Institute %s acknowledged receipt of LKR %s (Receipt No: %s, Received Date: %s). Credited to Institution Received Imprest.%s',
                    $user->designation ?: 'User',
                    number_format($receivedAmt, 2),
                    $cleanReceiptNo,
                    \Carbon\Carbon::parse($receivedDate)->format('d M Y'),
                    $remarksPart !== '' ? ' Remarks: ' . $remarksPart : ''
                ),
                'acted_at'         => now(),
            ]);

            return $request->fresh(['distributions', 'receivedBy']);
        });
    }

    /**
     * Return a Pending Release Approval request back to Ready to Release queue (e.g. wrong cheque details).
     */
    public function returnReleaseToQueue(
        InstitutionImprestRequest $request,
        User $user,
        ?string $reason = null
    ): InstitutionImprestRequest {
        return DB::transaction(function () use ($request, $user, $reason) {
            $oldValues = $request->toArray();

            $request->update([
                'status'                       => InstitutionImprestRequest::STATUS_READY_TO_RELEASE,
                'release_cheque_number'        => null,
                'release_cheque_date'          => null,
                'release_submitted_by_user_id' => null,
                'release_submitted_at'         => null,
                'release_remarks'              => null,
            ]);

            AuditLog::create([
                'user_id'      => $user->id,
                'action'       => 'RETURN_RELEASE_TO_QUEUE',
                'table_name'   => 'institution_imprest_requests',
                'record_id'    => $request->id,
                'old_values'   => $oldValues,
                'new_values'   => $request->fresh()->toArray(),
                'performed_at' => now(),
            ]);

            ApprovalHistory::create([
                'transaction_id'   => $request->id,
                'approver_user_id' => $user->id,
                'action'           => 'return_release',
                'comment'          => 'Returned to Ready to Release queue by ' . ($user->designation ?: 'Treasury Admin') . ($reason ? ': ' . $reason : '.'),
                'acted_at'         => now(),
            ]);

            return $request->fresh();
        });
    }

    /**
     * Legacy / direct issue helper: Treasury Admin issues imprest to institution.
     */
    public function issueImprest(
        InstitutionImprestRequest $request,
        User $user,
        array $issueData
    ): InstitutionImprestDistribution {
        return DB::transaction(function () use ($request, $user, $issueData) {
            $oldValues = $request->toArray();

            $releasedAmount = (float) ($issueData['released_amount'] ?? $request->recommended_amount ?? $request->requested_amount);
            $paymentRef = $issueData['payment_reference'] ?? $this->generatePaymentReference($request->financialYear, $request->institution);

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
                    '%s issued imprest of LKR %s (Ref: %s) via %s.',
                    $user->designation ?: 'Treasury Admin',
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
