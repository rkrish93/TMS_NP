<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreImprestRequestRequest;
use App\Models\InstitutionImprestRequest;
use App\Models\Institution;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\SubProject;
use App\Models\FinancialHead;
use App\Models\ImprestTypeSetting;
use App\Models\ApprovalHistory;
use App\Services\ImprestManagementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InstitutionImprestRequestController extends Controller
{
    protected ImprestManagementService $imprestService;

    public function __construct(ImprestManagementService $imprestService)
    {
        $this->middleware('auth');
        $this->imprestService = $imprestService;
    }

    /**
     * Display a listing of imprest requests with workflow filters.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $isTreasury = $user->isTreasuryUser() || $user->isTreasuryAdmin();
        $userInstitutionId = $user->institution_id;

        $search           = $request->input('search');
        $statusFilter     = $request->input('status');
        $instFilter       = $request->input('institution_id');
        $fyFilter         = $request->input('financial_year_id');
        $voteFilter       = $request->input('vote_id');
        $subProjectFilter = $request->input('sub_project_id');
        $fromDate         = $request->input('from_date');
        $toDate           = $request->input('to_date');
        $monthFilter      = $request->input('month');

        $query = InstitutionImprestRequest::with([
            'institution',
            'financialYear',
            'vote.subProject',
            'financialHead',
            'items.setting.subProject',
            'items.subProject',
            'createdBy',
            'certifiedBy',
            'verifiedBy',
            'approvedBy',
            'distributions',
        ]);

        // Strict Institutional Isolation: Non-treasury users can only view their assigned institution's requests
        if ($user->isRestrictedToInstitution()) {
            $query->where('institution_id', $user->institution_id);
        } elseif ($instFilter) {
            $query->where('institution_id', $instFilter);
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        if ($fyFilter) {
            $query->where('financial_year_id', $fyFilter);
        }

        if ($voteFilter) {
            $query->where('vote_id', $voteFilter);
        }

        if ($subProjectFilter) {
            if ($subProjectFilter === 'line_ministry') {
                $query->where('request_type', 'line_ministry');
            } else {
                $sp = SubProject::find($subProjectFilter);
                $spCodes = $sp ? array_values(array_unique([
                    (string) $sp->code,
                    ltrim((string) $sp->code, '0') ?: '0',
                    is_numeric($sp->code) ? sprintf('%03d', (int) $sp->code) : (string) $sp->code,
                ])) : [];

                $query->where(function ($q) use ($subProjectFilter, $spCodes) {
                    $q->whereHas('items', function ($iq) use ($subProjectFilter) {
                        $iq->where('sub_project_id', $subProjectFilter)
                           ->orWhereHas('setting', function ($sq) use ($subProjectFilter) {
                               $sq->where('sub_project_id', $subProjectFilter);
                           });
                    })
                    ->orWhereHas('vote', function ($vq) use ($subProjectFilter, $spCodes) {
                        $vq->where('sub_project_id', $subProjectFilter);
                        if (!empty($spCodes)) {
                            $vq->orWhereIn('sub_project', $spCodes);
                        }
                    });
                });
            }
        }

        if ($fromDate) {
            $query->whereRaw('DATE(COALESCE(submitted_at, created_at)) >= ?', [$fromDate]);
        }

        if ($toDate) {
            $query->whereRaw('DATE(COALESCE(submitted_at, created_at)) <= ?', [$toDate]);
        }

        if ($monthFilter) {
            $query->where('month', $monthFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('institution', function ($instQuery) use ($search) {
                      $instQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('head_no', 'like', "%{$search}%");
                  });
            });
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate(15)->appends($request->query());

        // KPI Metrics (strictly scoped to assigned institution for non-treasury users)
        $metricsQuery = InstitutionImprestRequest::query();
        if ($user->isRestrictedToInstitution()) {
            $metricsQuery->where('institution_id', $user->institution_id);
        }

        $totalCount                 = (clone $metricsQuery)->count();
        $pendingCertificationCount  = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_SUBMITTED)->count();
        $atTreasuryCheckCount       = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_CERTIFIED)->count();
        $readyForIssueCount         = (clone $metricsQuery)->whereIn('status', [
            InstitutionImprestRequest::STATUS_VERIFIED,
            InstitutionImprestRequest::STATUS_READY_TO_RELEASE,
            InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL,
        ])->count();
        $readyToReleaseCount         = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_READY_TO_RELEASE)->count();
        $pendingReleaseApprovalCount = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL)->count();
        $issuedCount                 = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_ISSUED)->count();
        $totalRequestedAmount        = (clone $metricsQuery)->sum('requested_amount');
        $totalIssuedAmount           = (float) \App\Models\InstitutionImprestDistribution::whereHas('imprestRequest', function ($q) use ($user) {
            $q->where('status', InstitutionImprestRequest::STATUS_ISSUED);
            if ($user->isRestrictedToInstitution()) {
                $q->where('institution_id', $user->institution_id);
            }
        })->sum('released_amount');
        if ($totalIssuedAmount <= 0 && $issuedCount > 0) {
            $totalIssuedAmount = (float) (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_ISSUED)->sum('requested_amount');
        }

        // Filter Dropdowns
        if ($user->isRestrictedToInstitution()) {
            $institutions = Institution::where('id', $user->institution_id)->get(['id', 'name', 'head_no']);
        } else {
            $institutions = Institution::orderBy('name')->get(['id', 'name', 'head_no']);
        }
        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $votes          = Vote::where('is_active', true)->orderBy('number')->get();

        // Only include Sub-Projects that actually have available allocation for the scoped institution & active FY
        $targetInstId = $user->isRestrictedToInstitution() ? $user->institution_id : $instFilter;
        $activeFy = $fyFilter
            ? FinancialYear::find($fyFilter)
            : (FinancialYear::where('is_active', true)->first() ?? FinancialYear::orderByDesc('year')->first());

        $allocatedSpIds = $this->getAllocatedSubProjectIds($targetInstId ? (int) $targetInstId : null, $activeFy);
        $subProjects = !empty($allocatedSpIds)
            ? SubProject::where('is_active', true)
                ->whereIn('id', $allocatedSpIds)
                ->orderByRaw('CAST(code AS UNSIGNED) ASC, code ASC')
                ->get()
            : collect();

        return view('imprests.index', compact(
            'requests',
            'institutions',
            'financialYears',
            'votes',
            'subProjects',
            'totalCount',
            'pendingCertificationCount',
            'atTreasuryCheckCount',
            'readyForIssueCount',
            'readyToReleaseCount',
            'pendingReleaseApprovalCount',
            'issuedCount',
            'totalRequestedAmount',
            'totalIssuedAmount',
            'isTreasury',
            'user'
        ));
    }

    /**
     * Show the form for creating a new imprest request (Institute User).
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->canRequestImprest()) {
            abort(403, 'Only Institution Users are authorized to submit Imprest Requests.');
        }

        $isTreasury = $user->isCentralTreasury();

        // Strict Institutional Isolation: non-treasury users only see their own institution
        if ($user->isRestrictedToInstitution()) {
            $institutions = Institution::where('id', $user->institution_id)->get();
            $defaultInstitutionId = $user->institution_id;
        } else {
            $institutions = Institution::where('is_active', true)->orderBy('name')->get();
            $defaultInstitutionId = $user->institution_id ?? $institutions->first()?->id;
        }

        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $activeYear = FinancialYear::where('is_active', true)->first() ?? FinancialYear::first();
        $votes = Vote::where('is_active', true)->orderBy('number')->get();
        $financialHeads = FinancialHead::where('is_active', true)->orderBy('code')->get();

        $imprestTypeSettings = ImprestTypeSetting::with('subProject')
            ->where('is_active', true)
            ->orderBy('category')
            ->orderBy('id')
            ->get();

        // Map each selectable institution to its allocated Sub-Project IDs for the active FY
        $allocatedSubProjectsByInstitution = [];
        foreach ($institutions as $inst) {
            $allocatedSubProjectsByInstitution[(string) $inst->id] = $this->getAllocatedSubProjectIds((int) $inst->id, $activeYear);
        }

        $formatSetting = fn($s) => [
            'id'             => $s->id,
            'label'          => $s->dropdown_label,
            'name'           => $s->name,
            'sub_project_id' => $s->sub_project_id,
            'sub_project'    => $s->subProject ? sprintf('%03d - %s', (int) $s->subProject->code, $s->subProject->name) : null,
            'object_codes'   => $s->object_codes_list,
        ];

        $allSettingsByCategory = [
            'recurrent'     => $imprestTypeSettings->where('category', 'recurrent')->values()->map($formatSetting)->all(),
            'capital'       => $imprestTypeSettings->where('category', 'capital')->values()->map($formatSetting)->all(),
            'line_ministry' => $imprestTypeSettings->where('category', 'line_ministry')->values()->map($formatSetting)->all(),
        ];

        // Filter initial settings & available request types strictly by the active institution's allocated Sub-Projects
        $initialInstId = $defaultInstitutionId ? (string) $defaultInstitutionId : null;
        $initialAllocatedSpIds = $initialInstId ? ($allocatedSubProjectsByInstitution[$initialInstId] ?? []) : [];

        $settingsByCategory = $allSettingsByCategory;
        if ($user->isRestrictedToInstitution() && $initialInstId) {
            foreach (['recurrent', 'capital', 'line_ministry'] as $catKey) {
                $settingsByCategory[$catKey] = array_values(array_filter(
                    $allSettingsByCategory[$catKey],
                    fn($item) => !empty($item['sub_project_id']) && in_array((int) $item['sub_project_id'], $initialAllocatedSpIds, true)
                ));
            }
        }

        $availableRequestTypes = [];
        foreach (['recurrent', 'capital', 'line_ministry'] as $catKey) {
            if ($user->isRestrictedToInstitution()) {
                if (!empty($settingsByCategory[$catKey])) {
                    $availableRequestTypes[] = $catKey;
                }
            } else {
                // For Central Treasury: dynamically filtered in JS per chosen institution; initially filter if default institution has items
                $hasItemsForDefault = empty($initialInstId) || count(array_filter(
                    $allSettingsByCategory[$catKey],
                    fn($item) => !empty($item['sub_project_id']) && in_array((int) $item['sub_project_id'], $initialAllocatedSpIds, true)
                )) > 0;
                if ($hasItemsForDefault) {
                    $availableRequestTypes[] = $catKey;
                }
            }
        }

        return view('imprests.create', compact(
            'institutions',
            'financialYears',
            'activeYear',
            'votes',
            'financialHeads',
            'defaultInstitutionId',
            'isTreasury',
            'settingsByCategory',
            'allSettingsByCategory',
            'allocatedSubProjectsByInstitution',
            'availableRequestTypes'
        ));
    }

    /**
     * Resolve active Sub-Project IDs that have available/approved allocation for an institution in a given FY.
     */
    protected function getAllocatedSubProjectIds(?int $institutionId, ?FinancialYear $activeFy): array
    {
        $activeFyId = $activeFy?->id;
        $isFy2026 = $activeFy && (int) $activeFy->year === 2026;

        $allocatedVotesQuery = Vote::where('is_active', true);
        if ($institutionId) {
            $allocatedVotesQuery->where(function ($q) use ($institutionId) {
                $q->where('institution_id', $institutionId)
                  ->orWhereHas('institutions', function ($iq) use ($institutionId) {
                      $iq->where('institutions.id', $institutionId);
                  })
                  ->orWhereHas('allocationDistributions', function ($dq) use ($institutionId) {
                      $dq->where('institution_id', $institutionId)
                         ->where('status', 'approved')
                         ->where('amount', '>', 0);
                  });
            });
        }

        $allocatedVotesQuery->where(function ($q) use ($activeFyId, $isFy2026, $institutionId) {
            $q->whereHas('budgetAllocations', function ($bq) use ($activeFyId) {
                if ($activeFyId) {
                    $bq->where('financial_year_id', $activeFyId);
                }
                $bq->where('status', 'approved')->where('amount', '>', 0);
            })
            ->orWhereHas('supplementaryAllocations', function ($sq) use ($activeFyId) {
                if ($activeFyId) {
                    $sq->where('financial_year_id', $activeFyId);
                }
                $sq->where('status', 'approved')->where('amount', '>', 0);
            })
            ->orWhereHas('allocationDistributions', function ($dq) use ($activeFyId, $institutionId) {
                if ($activeFyId) {
                    $dq->where('financial_year_id', $activeFyId);
                }
                if ($institutionId) {
                    $dq->where('institution_id', $institutionId);
                }
                $dq->where('status', 'approved')->where('amount', '>', 0);
            });

            if ($isFy2026) {
                $q->orWhere('initial_budget_2026', '>', 0);
            }
        });

        $allocatedVotes = $allocatedVotesQuery->get(['sub_project_id', 'sub_project']);
        $spIds = $allocatedVotes->pluck('sub_project_id')->filter()->map(fn($id) => (int) $id)->unique()->values()->toArray();
        $spCodesRaw = $allocatedVotes->pluck('sub_project')->filter()->unique()->values()->toArray();

        if (!empty($spCodesRaw)) {
            $spCodesExpanded = [];
            foreach ($spCodesRaw as $c) {
                $spCodesExpanded[] = (string) $c;
                $spCodesExpanded[] = ltrim((string) $c, '0') ?: '0';
                if (is_numeric($c)) {
                    $spCodesExpanded[] = sprintf('%03d', (int) $c);
                }
            }
            $matchedByCode = SubProject::where('is_active', true)
                ->whereIn('code', array_values(array_unique($spCodesExpanded)))
                ->pluck('id')
                ->map(fn($id) => (int) $id)
                ->toArray();
            $spIds = array_values(array_unique(array_merge($spIds, $matchedByCode)));
        }

        return $spIds;
    }

    /**
     * Store a newly created imprest request (Step 1: Institute User).
     */
    public function store(StoreImprestRequestRequest $request)
    {
        $user = Auth::user();
        if (!$user || !$user->canRequestImprest()) {
            abort(403, 'Only Institution Users are authorized to submit Imprest Requests.');
        }

        $data = $request->validated();

        // Strict Institutional Isolation: Non-treasury users can only create for their assigned institution
        if ($user->isRestrictedToInstitution()) {
            if ($request->filled('institution_id') && (int)$request->input('institution_id') !== (int)$user->institution_id) {
                abort(403, 'A user from one institution must never create records for another institution.');
            }
            $data['institution_id'] = $user->institution_id;
        }

        // Always enforce Active Financial Year for Request Imprest submissions (cannot be tampered/changed)
        $activeFy = FinancialYear::where('is_active', true)->first();
        if ($activeFy && ($request->has('items') || $request->filled('request_type'))) {
            $data['financial_year_id'] = $activeFy->id;
        }

        $imprest = $this->imprestService->createRequest($data, $user);

        return redirect()->route('imprests.show', $imprest)
            ->with('success', "Imprest request '{$imprest->reference_no}' submitted successfully. It is now awaiting certification by Institute Admin.");
    }

    /**
     * Display the specified imprest request details and 4-step workflow hub.
     */
    public function show(InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();
        $isTreasury = $user->isCentralTreasury();

        // Strict Institutional Isolation
        if ($user->isRestrictedToInstitution() && (int)$imprest->institution_id !== (int)$user->institution_id) {
            abort(403, 'A user from one institution must never view another institution\'s records.');
        }

        $imprest->load([
            'institution',
            'financialYear',
            'vote',
            'financialHead',
            'items.setting',
            'items.subProject',
            'createdBy',
            'certifiedBy',
            'verifiedBy',
            'approvedBy',
            'releaseSubmittedBy',
            'releaseApprovedBy',
            'receivedBy',
            'rejectedBy',
            'distributions.issuedBy',
        ]);

        $evaluation = $this->imprestService->evaluateRequest($imprest);

        $approvalHistory = ApprovalHistory::where('transaction_id', $imprest->id)
            ->with('approver')
            ->orderBy('acted_at', 'asc')
            ->get();

        return view('imprests.show', compact('imprest', 'evaluation', 'approvalHistory', 'user', 'isTreasury'));
    }

    /**
     * Step 2: Institute Admin certifies and forwards the request to Treasury.
     */
    public function certify(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();

        // Authorization: Strictly Institution Admin only (Stage 2)
        if (!$user || !$user->canCertifyImprest()) {
            abort(403, 'Only Institute Administrators are authorized to certify and forward requests to Treasury.');
        }

        // Strict Institutional Isolation: Must belong to the same institution
        if ((int) $user->institution_id !== (int) $imprest->institution_id) {
            abort(403, 'A user from one institution must never certify another institution\'s records.');
        }

        // Validation: must be in submitted state
        if (!$imprest->isSubmitted()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'This request is not in a state awaiting certification.');
        }

        $request->validate([
            'certifier_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->imprestService->certifyRequest($imprest, $user, $request->input('certifier_remarks'));

        return redirect()->route('imprests.show', $imprest)
            ->with('success', "Imprest request '{$imprest->reference_no}' has been officially certified and dispatched to Northern Provincial Treasury.");
    }

    /**
     * Step 3: Treasury User checks fund availability, records recommendations,
     * and forwards to Treasury Admin.
     */
    public function verify(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();

        if (!$user || !$user->canVerifyImprest()) {
            abort(403, 'Only Treasury Users (Budget Officer / Treasury User) are authorized to perform fund availability verification.');
        }

        if (!$imprest->isCertified()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Only certified requests at Treasury can undergo availability verification.');
        }

        if ($request->filled('recommended_amount') && is_string($request->input('recommended_amount'))) {
            $request->merge([
                'recommended_amount' => str_replace(',', '', trim($request->input('recommended_amount'))),
            ]);
        }
        if (is_array($request->input('item_recommended_amounts'))) {
            $cleanedItems = [];
            foreach ($request->input('item_recommended_amounts') as $k => $v) {
                $cleanedItems[$k] = is_string($v) ? str_replace(',', '', trim($v)) : $v;
            }
            $request->merge(['item_recommended_amounts' => $cleanedItems]);
        }

        $request->validate([
            'recommended_amount'         => ['required', 'numeric', 'min:0'],
            'verifier_remarks'           => ['required', 'string', 'max:1000'],
            'item_recommended_amounts'   => ['nullable', 'array'],
            'item_recommended_amounts.*' => ['required', 'numeric', 'min:0'],
        ]);

        $this->imprestService->verifyAvailability(
            $imprest,
            $user,
            (float) $request->input('recommended_amount'),
            $request->input('verifier_remarks'),
            $request->input('item_recommended_amounts', [])
        );

        return redirect()->route('imprests.show', $imprest)
            ->with('success', "Budget availability verified for '{$imprest->reference_no}'. Request forwarded to Treasury Admin for issuance.");
    }

    /**
     * Step 4: Treasury Admin approves verified request (with optional adjustment)
     * and adds it to the Ready to Release Imprest List.
     */
    public function approveForRelease(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();

        if (!$user || !$user->isTreasuryAdmin()) {
            abort(403, 'Only Provincial Treasury Administrators are authorized to approve verified imprest requests for release.');
        }

        if (!$imprest->isVerified()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Only Treasury-verified imprest requests can be approved for the Ready to Release list.');
        }

        if ($request->filled('approved_amount') && is_string($request->input('approved_amount'))) {
            $request->merge([
                'approved_amount' => str_replace(',', '', trim($request->input('approved_amount'))),
            ]);
        }
        if (is_array($request->input('item_approved_amounts'))) {
            $cleanedItems = [];
            foreach ($request->input('item_approved_amounts') as $k => $v) {
                $cleanedItems[$k] = is_string($v) ? str_replace(',', '', trim($v)) : $v;
            }
            $request->merge(['item_approved_amounts' => $cleanedItems]);
        }

        $request->validate([
            'approved_amount'         => ['required', 'numeric', 'min:0.01'],
            'admin_remarks'           => ['nullable', 'string', 'max:1000'],
            'item_approved_amounts'   => ['nullable', 'array'],
            'item_approved_amounts.*' => ['required', 'numeric', 'min:0'],
        ]);

        $updated = $this->imprestService->approveForRelease(
            $imprest,
            $user,
            (float) $request->input('approved_amount'),
            $request->input('admin_remarks'),
            $request->input('item_approved_amounts', [])
        );

        return redirect()->route('imprests.ready-to-release')
            ->with('success', "Imprest request '{$updated->reference_no}' approved for LKR " . number_format((float) $updated->approved_amount, 2) . " and added to the Ready to Release Imprest List.");
    }

    /**
     * Ready to Release Imprest List & Release Approval Queue (Treasury User & Treasury Admin).
     * Ordered strictly by Institution order (head_no, name) and Imprest Request Type (Recurrent, Capital, Line Ministry).
     */
    public function readyToRelease(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isCentralTreasury()) {
            abort(403, 'Only Central Treasury personnel can access the Ready to Release Imprest List.');
        }

        $tab = $request->input('tab', $user->isTreasuryAdmin() && !$user->canVerifyImprest() ? 'pending_approval' : 'ready');
        if (!in_array($tab, ['ready', 'pending_approval', 'released'], true)) {
            $tab = 'ready';
        }

        $instFilter = $request->input('institution_id');
        $typeFilter = $request->input('request_type');
        $monthFilter = $request->input('month');
        $search = $request->input('search');

        $applyFilters = function ($query) use ($instFilter, $typeFilter, $monthFilter, $search) {
            if ($instFilter) {
                $query->where('institution_imprest_requests.institution_id', $instFilter);
            }
            if ($typeFilter) {
                $query->where('institution_imprest_requests.request_type', $typeFilter);
            }
            if ($monthFilter) {
                $query->where('institution_imprest_requests.month', $monthFilter);
            }
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('institution_imprest_requests.reference_no', 'like', "%{$search}%")
                      ->orWhere('institution_imprest_requests.release_cheque_number', 'like', "%{$search}%")
                      ->orWhere('institution_imprest_requests.description', 'like', "%{$search}%")
                      ->orWhereHas('distributions', function ($dq) use ($search) {
                          $dq->where('payment_reference', 'like', "%{$search}%");
                      })
                      ->orWhereHas('institution', function ($iq) use ($search) {
                          $iq->where('name', 'like', "%{$search}%")
                             ->orWhere('head_no', 'like', "%{$search}%");
                      });
                });
            }
            return $query;
        };

        $orderByInstituteAndType = function ($query) {
            return $query
                ->join('institutions as inst_ord', 'inst_ord.id', '=', 'institution_imprest_requests.institution_id')
                ->select('institution_imprest_requests.*')
                ->orderByRaw('CAST(COALESCE(NULLIF(inst_ord.head_no, \'\'), 999999) AS UNSIGNED) ASC')
                ->orderBy('inst_ord.name', 'asc')
                ->orderByRaw("FIELD(COALESCE(institution_imprest_requests.request_type, 'other'), 'recurrent', 'capital', 'line_ministry', 'other') ASC")
                ->orderBy('institution_imprest_requests.month', 'asc')
                ->orderBy('institution_imprest_requests.id', 'asc');
        };

        $eagerLoads = [
            'institution',
            'financialYear',
            'items.setting',
            'items.subProject',
            'approvedBy',
            'releaseSubmittedBy',
            'releaseApprovedBy',
            'distributions',
        ];

        $readyList = $orderByInstituteAndType(
            $applyFilters(
                InstitutionImprestRequest::with($eagerLoads)
                    ->where('institution_imprest_requests.status', InstitutionImprestRequest::STATUS_READY_TO_RELEASE)
            )
        )->get();

        $pendingApprovalList = $orderByInstituteAndType(
            $applyFilters(
                InstitutionImprestRequest::with($eagerLoads)
                    ->where('institution_imprest_requests.status', InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL)
            )
        )->get();

        $releasedList = $applyFilters(
            InstitutionImprestRequest::with(array_merge($eagerLoads, ['receivedBy']))
                ->whereIn('institution_imprest_requests.status', [
                    InstitutionImprestRequest::STATUS_RELEASED,
                    InstitutionImprestRequest::STATUS_ISSUED,
                ])
        )->orderByDesc('release_approved_at')->orderByDesc('approved_at')->limit(50)->get();

        // Group Ready to Release list by Institution -> Imprest Request Type
        $readyGrouped = $readyList->groupBy('institution_id');
        $pendingGrouped = $pendingApprovalList->groupBy('institution_id');

        $readyCount = InstitutionImprestRequest::where('status', InstitutionImprestRequest::STATUS_READY_TO_RELEASE)->count();
        $readyTotalAmount = (float) InstitutionImprestRequest::where('status', InstitutionImprestRequest::STATUS_READY_TO_RELEASE)
            ->selectRaw('COALESCE(SUM(COALESCE(approved_amount, recommended_amount, requested_amount)), 0) as total')
            ->value('total');

        $pendingApprovalCount = InstitutionImprestRequest::where('status', InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL)->count();
        $pendingApprovalTotalAmount = (float) InstitutionImprestRequest::where('status', InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL)
            ->selectRaw('COALESCE(SUM(COALESCE(approved_amount, recommended_amount, requested_amount)), 0) as total')
            ->value('total');

        // Default to 'ready' if Treasury Admin opened page with 0 pending approvals and >0 ready items (unless explicitly requested)
        if (!$request->filled('tab') && $tab === 'pending_approval' && $pendingApprovalCount === 0 && $readyCount > 0) {
            $tab = 'ready';
        }

        $institutions = Institution::orderByRaw('CAST(COALESCE(NULLIF(head_no, \'\'), 999999) AS UNSIGNED) ASC')
            ->orderBy('name')
            ->get(['id', 'name', 'head_no']);

        return view('imprests.ready_to_release', compact(
            'tab',
            'readyList',
            'readyGrouped',
            'pendingApprovalList',
            'pendingGrouped',
            'releasedList',
            'readyCount',
            'readyTotalAmount',
            'pendingApprovalCount',
            'pendingApprovalTotalAmount',
            'institutions',
            'user'
        ));
    }

    /**
     * Step 5: Treasury User selects Ready-to-Release requests, enters Cheque No & Date,
     * and submits them to Treasury Admin for Release Approval.
     */
    public function submitReleaseForApproval(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->canVerifyImprest()) {
            abort(403, 'Only Treasury Users are authorized to enter cheque details and submit imprests for release approval.');
        }

        $request->validate([
            'selected_ids'   => ['required', 'array', 'min:1'],
            'selected_ids.*' => ['required', 'integer', 'exists:institution_imprest_requests,id'],
            'cheque_numbers' => ['required', 'array'],
            'cheque_dates'   => ['required', 'array'],
            'release_remarks'=> ['nullable', 'string', 'max:1000'],
        ], [
            'selected_ids.required' => 'Please select at least one Ready to Release imprest request.',
            'selected_ids.min'      => 'Please select at least one Ready to Release imprest request.',
        ]);

        $selectedIds = array_values(array_unique(array_map('intval', $request->input('selected_ids', []))));
        $chequeNumbers = $request->input('cheque_numbers', []);
        $chequeDates = $request->input('cheque_dates', []);

        $entries = [];
        $errors = [];
        foreach ($selectedIds as $id) {
            $cNo = trim((string) ($chequeNumbers[$id] ?? $chequeNumbers[(string) $id] ?? ''));
            $cDate = trim((string) ($chequeDates[$id] ?? $chequeDates[(string) $id] ?? ''));

            if ($cNo === '') {
                $errors["cheque_numbers.{$id}"] = 'Cheque number is required for every selected imprest.';
            }
            if ($cDate === '' || !strtotime($cDate)) {
                $errors["cheque_dates.{$id}"] = 'Valid cheque date is required for every selected imprest.';
            }

            $entries[] = [
                'imprest_id'    => $id,
                'cheque_number' => $cNo,
                'cheque_date'   => $cDate,
            ];
        }

        if (!empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        try {
            $submitted = $this->imprestService->submitForReleaseApproval(
                $entries,
                $user,
                $request->input('release_remarks')
            );
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        $count = $submitted->count();
        return redirect()->route('imprests.ready-to-release', ['tab' => 'pending_approval'])
            ->with('success', "{$count} imprest " . \Illuminate\Support\Str::plural('release', $count) . " submitted with cheque details and forwarded to Treasury Admin for Release Approval.");
    }

    /**
     * Step 6 (Single): Treasury Admin approves a Pending Release Approval request -> credits Institution Received Imprest.
     */
    public function approveRelease(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();
        if (!$user || !$user->isTreasuryAdmin()) {
            abort(403, 'Only Provincial Treasury Administrators can approve final imprest release.');
        }

        if (!$imprest->isPendingReleaseApproval()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'This request is not awaiting final Release Approval.');
        }

        $request->validate([
            'admin_remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $distribution = $this->imprestService->approveRelease($imprest, $user, $request->input('admin_remarks'));

        return redirect()->route('imprests.show', $imprest)
            ->with('success', "Imprest release approved! Ref: {$distribution->payment_reference} (Cheque No: " . ($imprest->release_cheque_number ?: '-') . ") for LKR " . number_format((float) $distribution->released_amount, 2) . " has been dispatched to {$imprest->institution->name}. Institute User must enter Receipt No & Received Date to credit the institute.");
    }

    /**
     * Step 6 (Batch): Treasury Admin approves one or more Pending Release Approval requests at once.
     */
    public function approveReleaseBatch(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isTreasuryAdmin()) {
            abort(403, 'Only Provincial Treasury Administrators can approve final imprest releases.');
        }

        $request->validate([
            'selected_ids'   => ['required', 'array', 'min:1'],
            'selected_ids.*' => ['required', 'integer', 'exists:institution_imprest_requests,id'],
            'admin_remarks'  => ['nullable', 'string', 'max:1000'],
        ], [
            'selected_ids.required' => 'Please select at least one pending release to approve.',
        ]);

        $selectedIds = array_values(array_unique(array_map('intval', $request->input('selected_ids', []))));
        $requestsToApprove = InstitutionImprestRequest::with('institution')
            ->whereIn('id', $selectedIds)
            ->where('status', InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL)
            ->get();

        if ($requestsToApprove->isEmpty()) {
            return back()->with('error', 'No selected requests are currently pending Release Approval.');
        }

        $totalReleased = 0.0;
        foreach ($requestsToApprove as $imp) {
            $dist = $this->imprestService->approveRelease($imp, $user, $request->input('admin_remarks'));
            $totalReleased += (float) $dist->released_amount;
        }

        $count = $requestsToApprove->count();
        return redirect()->route('imprests.ready-to-release', ['tab' => 'released'])
            ->with('success', "Approved {$count} imprest " . \Illuminate\Support\Str::plural('release', $count) . " totaling LKR " . number_format($totalReleased, 2) . ". Awaiting Institute User receipt acknowledgement (Receipt No & Received Date) before crediting each institution.");
    }

    /**
     * Return a Pending Release Approval request back to Ready to Release queue.
     */
    public function returnReleaseToQueue(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();
        if (!$user || !$user->isTreasuryAdmin()) {
            abort(403, 'Only Provincial Treasury Administrators can return pending releases to the queue.');
        }

        if (!$imprest->isPendingReleaseApproval()) {
            return back()->with('error', 'Only requests awaiting Release Approval can be returned to the queue.');
        }

        $request->validate([
            'return_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->imprestService->returnReleaseToQueue($imprest, $user, $request->input('return_reason'));

        return redirect()->route('imprests.ready-to-release', ['tab' => 'ready'])
            ->with('success', "Imprest request '{$imprest->reference_no}' returned to Ready to Release queue for cheque re-entry.");
    }

    /**
     * Step 7: Institute User enters Receipt Number & Received Date to acknowledge receipt of a released imprest.
     * Only after this step is the imprest credited (STATUS_ISSUED) to the Institution's Received Imprests.
     */
    public function acknowledgeReceipt(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();
        if (!$user || !$user->canRequestImprest()) {
            abort(403, 'Only Institution Users are authorized to acknowledge receipt and enter receipt details.');
        }

        if ((int) $user->institution_id !== (int) $imprest->institution_id) {
            abort(403, 'A user from one institution must never acknowledge receipt for another institution.');
        }

        if (!$imprest->isReleasedPendingReceipt()) {
            return back()->with('error', 'This imprest is not awaiting Institute receipt acknowledgement.');
        }

        $request->validate([
            'receipt_number'  => ['required', 'string', 'max:100'],
            'received_date'   => ['required', 'date'],
            'receipt_remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'receipt_number.required' => 'Please enter the official Receipt Number.',
            'received_date.required'  => 'Please enter the Received Date.',
        ]);

        $updated = $this->imprestService->acknowledgeReceipt(
            $imprest,
            $user,
            $request->input('receipt_number'),
            $request->input('received_date'),
            $request->input('receipt_remarks')
        );

        $distSum = (float) $updated->distributions->sum('released_amount');
        $amt = $distSum > 0 ? $distSum : $updated->effective_approved_amount;

        $redirectRoute = $request->input('redirect_to') === 'show'
            ? route('imprests.show', $updated)
            : route('imprests.received');

        return redirect($redirectRoute)
            ->with('success', "Receipt acknowledged (Receipt No: {$updated->receipt_number})! LKR " . number_format($amt, 2) . " has been added to {$updated->institution->name}'s Received Imprests.");
    }

    /**
     * Step 7 (Batch): Institute User acknowledges receipt of multiple released imprests at once
     * (supporting the same Receipt Number & Received Date across multiple imprests, or per-row values).
     */
    public function acknowledgeReceiptBatch(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->canRequestImprest()) {
            abort(403, 'Only Institution Users are authorized to acknowledge receipt and enter receipt details.');
        }

        $request->validate([
            'selected_ids'               => ['required', 'array', 'min:1'],
            'selected_ids.*'             => ['required', 'integer', 'exists:institution_imprest_requests,id'],
            'entries'                    => ['nullable', 'array'],
            'bulk_receipt_number'        => ['nullable', 'string', 'max:100'],
            'bulk_received_date'         => ['nullable', 'date'],
            'receipt_remarks'            => ['nullable', 'string', 'max:1000'],
        ], [
            'selected_ids.required' => 'Please select at least one released imprest to acknowledge receipt.',
        ]);

        $selectedIds = array_values(array_unique(array_map('intval', $request->input('selected_ids', []))));
        $entries = $request->input('entries', []);
        $defaultReceiptNo = trim((string) $request->input('bulk_receipt_number', ''));
        $defaultReceivedDate = trim((string) $request->input('bulk_received_date', ''));
        $remarks = $request->input('receipt_remarks');

        $requestsToAck = InstitutionImprestRequest::with(['institution', 'distributions'])
            ->whereIn('id', $selectedIds)
            ->get();

        // Enforce strict institutional isolation
        foreach ($requestsToAck as $imp) {
            if ((int) $imp->institution_id !== (int) $user->institution_id) {
                abort(403, 'A user from one institution must never acknowledge receipt for another institution.');
            }
        }

        $eligible = $requestsToAck->filter(fn ($imp) => $imp->isReleasedPendingReceipt());
        if ($eligible->isEmpty()) {
            return back()->with('error', 'No selected imprests are currently awaiting receipt acknowledgement.');
        }

        $errors = [];
        $prepared = [];
        foreach ($eligible as $imp) {
            $rowEntry = $entries[$imp->id] ?? $entries[(string) $imp->id] ?? [];
            $receiptNo = trim((string) ($rowEntry['receipt_number'] ?? ''));
            if ($receiptNo === '') {
                $receiptNo = $defaultReceiptNo;
            }
            $receivedDate = trim((string) ($rowEntry['received_date'] ?? ''));
            if ($receivedDate === '') {
                $receivedDate = $defaultReceivedDate;
            }

            if ($receiptNo === '') {
                $errors["entries.{$imp->id}.receipt_number"] = "Receipt Number is required for {$imp->reference_no}.";
            } elseif (mb_strlen($receiptNo) > 100) {
                $errors["entries.{$imp->id}.receipt_number"] = "Receipt Number for {$imp->reference_no} must not exceed 100 characters.";
            }

            if ($receivedDate === '' || strtotime($receivedDate) === false) {
                $errors["entries.{$imp->id}.received_date"] = "Valid Received Date is required for {$imp->reference_no}.";
            }

            $prepared[] = [
                'imprest'       => $imp,
                'receipt_no'    => $receiptNo,
                'received_date' => $receivedDate,
            ];
        }

        if (!empty($errors)) {
            return back()->withErrors($errors)->withInput();
        }

        $totalCredited = 0.0;
        $receiptNumbers = [];
        \Illuminate\Support\Facades\DB::transaction(function () use ($prepared, $user, $remarks, &$totalCredited, &$receiptNumbers) {
            foreach ($prepared as $item) {
                $updated = $this->imprestService->acknowledgeReceipt(
                    $item['imprest'],
                    $user,
                    $item['receipt_no'],
                    $item['received_date'],
                    $remarks
                );
                $distSum = (float) $updated->distributions->sum('released_amount');
                $totalCredited += $distSum > 0 ? $distSum : $updated->effective_approved_amount;
                $receiptNumbers[] = $updated->receipt_number;
            }
        });

        $count = count($prepared);
        $uniqueReceipts = array_values(array_unique($receiptNumbers));
        $receiptSummary = count($uniqueReceipts) === 1
            ? "Receipt No: {$uniqueReceipts[0]}"
            : count($uniqueReceipts) . ' receipt numbers';
        $instName = $eligible->first()->institution->name ?? 'your institution';

        return redirect()->route('imprests.received')
            ->with('success', "Acknowledged {$count} " . \Illuminate\Support\Str::plural('imprest', $count) . " ({$receiptSummary})! LKR " . number_format($totalCredited, 2) . " has been added to {$instName}'s Received Imprests.");
    }

    /**
     * Received Imprests Register for Institution User & Institution Admin (and Treasury oversight).
     * Shows:
     *  1) Pending Receipt Acknowledgement (STATUS_RELEASED) — awaiting Institute User Receipt No & Received Date.
     *  2) Confirmed Received Imprests (STATUS_ISSUED) — credited to the Institution only AFTER receipt entry.
     */
    public function receivedImprests(Request $request)
    {
        $user = Auth::user();
        $isTreasury = $user->isCentralTreasury();

        $instFilter = $request->input('institution_id');
        $typeFilter = $request->input('request_type');
        $monthFilter = $request->input('month');
        $fyFilter = $request->input('financial_year_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $search = $request->input('search');

        $pendingReceiptsQuery = InstitutionImprestRequest::with([
            'institution',
            'financialYear',
            'items.setting',
            'items.subProject',
            'distributions.issuedBy',
            'releaseApprovedBy',
            'approvedBy',
        ])->where('status', InstitutionImprestRequest::STATUS_RELEASED);

        if ($user->isRestrictedToInstitution()) {
            $pendingReceiptsQuery->where('institution_id', $user->institution_id);
        } elseif ($instFilter) {
            $pendingReceiptsQuery->where('institution_id', $instFilter);
        }

        $pendingReceipts = $pendingReceiptsQuery
            ->orderByDesc('release_approved_at')
            ->orderByDesc('id')
            ->get();

        $query = InstitutionImprestRequest::with([
            'institution',
            'financialYear',
            'items.setting',
            'items.subProject',
            'distributions.issuedBy',
            'releaseApprovedBy',
            'receivedBy',
            'approvedBy',
        ])->where('status', InstitutionImprestRequest::STATUS_ISSUED);

        // Strict Institutional Isolation: Institution User & Institution Admin see ONLY their own institution's received imprests
        if ($user->isRestrictedToInstitution()) {
            $query->where('institution_id', $user->institution_id);
        } elseif ($instFilter) {
            $query->where('institution_id', $instFilter);
        }

        if ($typeFilter) {
            $query->where('request_type', $typeFilter);
        }
        if ($monthFilter) {
            $query->where('month', $monthFilter);
        }
        if ($fyFilter) {
            $query->where('financial_year_id', $fyFilter);
        }
        if ($fromDate && strtotime($fromDate) !== false) {
            $query->whereRaw(
                'DATE(COALESCE(received_date, release_cheque_date, release_approved_at, approved_at, created_at)) >= ?',
                [\Carbon\Carbon::parse($fromDate)->toDateString()]
            );
        }
        if ($toDate && strtotime($toDate) !== false) {
            $query->whereRaw(
                'DATE(COALESCE(received_date, release_cheque_date, release_approved_at, approved_at, created_at)) <= ?',
                [\Carbon\Carbon::parse($toDate)->toDateString()]
            );
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('release_cheque_number', 'like', "%{$search}%")
                  ->orWhere('receipt_number', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('distributions', function ($dq) use ($search) {
                      $dq->where('payment_reference', 'like', "%{$search}%");
                  });
            });
        }

        $receivedRequests = (clone $query)
            ->orderByDesc('received_at')
            ->orderByDesc('release_approved_at')
            ->orderByDesc('approved_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->appends($request->query());

        // Summary KPIs
        $kpiBase = InstitutionImprestRequest::where('status', InstitutionImprestRequest::STATUS_ISSUED);
        if ($user->isRestrictedToInstitution()) {
            $kpiBase->where('institution_id', $user->institution_id);
        } elseif ($instFilter) {
            $kpiBase->where('institution_id', $instFilter);
        }

        $activeYear = $fyFilter
            ? FinancialYear::find($fyFilter)
            : (FinancialYear::where('is_active', true)->first() ?? FinancialYear::orderByDesc('year')->first());
        if ($activeYear) {
            $kpiBase->where('financial_year_id', $activeYear->id);
        }

        $kpiRecords = $kpiBase->with('distributions')->get();
        $totalReceivedCount = $kpiRecords->count();
        $totalReceivedAmount = (float) $kpiRecords->sum(function ($r) {
            $distSum = (float) $r->distributions->sum('released_amount');
            return $distSum > 0 ? $distSum : $r->effective_approved_amount;
        });

        $currentMonth = (int) ($monthFilter ?: date('n'));
        $monthReceivedAmount = (float) $kpiRecords->where('month', $currentMonth)->sum(function ($r) {
            $distSum = (float) $r->distributions->sum('released_amount');
            return $distSum > 0 ? $distSum : $r->effective_approved_amount;
        });

        $recurrentReceived = (float) $kpiRecords->where('request_type', 'recurrent')->sum(function ($r) {
            $distSum = (float) $r->distributions->sum('released_amount');
            return $distSum > 0 ? $distSum : $r->effective_approved_amount;
        });
        $capitalReceived = (float) $kpiRecords->where('request_type', 'capital')->sum(function ($r) {
            $distSum = (float) $r->distributions->sum('released_amount');
            return $distSum > 0 ? $distSum : $r->effective_approved_amount;
        });

        $institutions = $user->isRestrictedToInstitution()
            ? Institution::where('id', $user->institution_id)->get(['id', 'name', 'head_no'])
            : Institution::orderBy('name')->get(['id', 'name', 'head_no']);
        $financialYears = FinancialYear::orderByDesc('year')->get();

        return view('imprests.received', compact(
            'pendingReceipts',
            'receivedRequests',
            'totalReceivedCount',
            'totalReceivedAmount',
            'monthReceivedAmount',
            'recurrentReceived',
            'capitalReceived',
            'currentMonth',
            'activeYear',
            'institutions',
            'financialYears',
            'isTreasury',
            'user'
        ));
    }

    /**
     * Legacy / direct issue endpoint: Treasury Admin issues imprest to institution.
     */
    public function issue(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();

        if (!$imprest->isVerified() && !$imprest->isPendingReleaseApproval()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Request must be verified by Treasury prior to final issuance.');
        }

        if (!$user->isTreasuryAdmin()) {
            abort(403, 'Only Provincial Treasury Administrators have executive authority to issue imprest disbursements.');
        }

        if ($request->filled('released_amount') && is_string($request->input('released_amount'))) {
            $request->merge([
                'released_amount' => str_replace(',', '', trim($request->input('released_amount'))),
            ]);
        }

        $request->validate([
            'released_amount'   => ['required', 'numeric', 'min:1'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payment_method'    => ['required', 'string', 'max:100'],
            'bank_name'         => ['required', 'string', 'max:191'],
            'account_number'    => ['required', 'string', 'max:100'],
            'released_at'       => ['required', 'date'],
            'admin_remarks'     => ['nullable', 'string', 'max:1000'],
        ]);

        $distribution = $this->imprestService->issueImprest($imprest, $user, $request->all());

        return redirect()->route('imprests.show', $imprest)
            ->with('success', "Treasury Imprest officially issued! Payment Reference: {$distribution->payment_reference} for LKR " . number_format($distribution->released_amount, 2));
    }

    /**
     * Reject request at any stage.
     */
    public function reject(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();

        if ($user->isRestrictedToInstitution()) {
            if ((int)$user->institution_id !== (int)$imprest->institution_id) {
                abort(403, 'A user from one institution must never reject another institution\'s records.');
            }
            if (!$imprest->isSubmitted()) {
                abort(403, 'Institution users cannot reject requests once forwarded to Treasury.');
            }
        }

        if ($imprest->isIssued()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Cannot reject an imprest that has already been issued.');
        }

        $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->imprestService->rejectRequest($imprest, $user, $request->input('rejection_reason'));

        return redirect()->route('imprests.show', $imprest)
            ->with('error', "Imprest request '{$imprest->reference_no}' has been rejected.");
    }

    /**
     * Display printable / PDF-ready Certified Imprest Request form.
     * Available to Institution User, Institution Admin, and Treasury once certified.
     */
    public function printRequest(InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();
        if ($user->isTreasuryAdmin()) {
            abort(403, 'Print view of certified imprest requests is not available for Treasury Admin.');
        }

        if ($user->isRestrictedToInstitution() && (int) $imprest->institution_id !== (int) $user->institution_id) {
            abort(403, 'A user from one institution must never view another institution\'s records.');
        }

        if (!$imprest->isCertifiedOrBeyond()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Printable / PDF imprest request is only available after administrative certification.');
        }

        $imprest->load([
            'institution',
            'financialYear',
            'vote',
            'items.subProject',
            'items.setting.subProject',
            'createdBy',
            'certifiedBy',
            'verifiedBy',
            'approvedBy',
        ]);

        return view('imprests.print', compact('imprest'));
    }

    /**
     * Display printable official Treasury Imprest Voucher.
     */
    public function voucher(InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();
        if ($user->isRestrictedToInstitution() && (int)$imprest->institution_id !== (int)$user->institution_id) {
            abort(403, 'A user from one institution must never view another institution\'s records.');
        }

        $imprest->load([
            'institution',
            'financialYear',
            'vote',
            'financialHead',
            'createdBy',
            'certifiedBy',
            'verifiedBy',
            'approvedBy',
            'distributions.issuedBy',
        ]);

        if (!$imprest->isIssued() && !$imprest->isReleasedPendingReceipt()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Voucher is only available after imprest release is officially approved.');
        }

        $latestDistribution = $imprest->distributions->last();

        return view('imprests.voucher', compact('imprest', 'latestDistribution'));
    }

    /**
     * AJAX endpoint to fetch live availability for dynamic forms.
     */
    public function apiAvailability(Request $request)
    {
        $user = Auth::user();
        if ($user && $user->isRestrictedToInstitution() && (int)$request->input('institution_id') !== (int)$user->institution_id) {
            abort(403, 'A user from one institution must never access another institution\'s records.');
        }

        $request->validate([
            'institution_id'    => ['required', 'integer'],
            'financial_year_id' => ['required', 'integer'],
            'vote_id'           => ['required', 'integer'],
            'financial_head_id' => ['required', 'integer'],
        ]);

        $data = $this->imprestService->getAvailability(
            (int) $request->institution_id,
            (int) $request->financial_year_id,
            (int) $request->vote_id,
            (int) $request->financial_head_id
        );

        return response()->json([
            'total_distributed'   => $data['total_distributed'],
            'total_issued'        => $data['total_issued'],
            'available_balance'   => $data['available_balance'],
            'uncommitted_balance' => $data['uncommitted_balance'],
            'formatted_available' => number_format($data['available_balance'], 2),
        ]);
    }

    /**
     * AJAX endpoint to fetch live available balance for a Settings-configured Imprest Type Item.
     */
    public function apiItemAvailability(Request $request)
    {
        $user = Auth::user();
        if ($user && $user->isRestrictedToInstitution() && (int) $request->input('institution_id') !== (int) $user->institution_id) {
            abort(403, 'A user from one institution must never access another institution\'s records.');
        }

        $request->validate([
            'institution_id'          => ['required', 'integer', 'exists:institutions,id'],
            'financial_year_id'       => ['required', 'integer', 'exists:financial_years,id'],
            'imprest_type_setting_id' => ['required', 'integer', 'exists:imprest_type_settings,id'],
            'month'                   => ['nullable', 'integer', 'between:1,12'],
        ]);

        $setting = ImprestTypeSetting::with('subProject')->findOrFail($request->input('imprest_type_setting_id'));
        $month = $request->filled('month') ? (int) $request->input('month') : (int) date('n');
        $data = $this->imprestService->getItemAvailability(
            (int) $request->input('institution_id'),
            (int) $request->input('financial_year_id'),
            $setting,
            null,
            $month
        );

        return response()->json($data);
    }
}
