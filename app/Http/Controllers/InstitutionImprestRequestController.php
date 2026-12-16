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
        $readyForIssueCount         = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_VERIFIED)->count();
        $issuedCount                = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_ISSUED)->count();
        $totalRequestedAmount       = (clone $metricsQuery)->sum('requested_amount');
        $totalIssuedAmount          = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_ISSUED)->sum('requested_amount');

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

        // Strict Institutional Isolation: Must belong to the same institution (or be Central Treasury)
        if ($user->isRestrictedToInstitution() && (int)$user->institution_id !== (int)$imprest->institution_id) {
            abort(403, 'A user from one institution must never certify another institution\'s records.');
        }

        // Authorization: Institute Admin or Treasury Admin
        if (!$user->isInstituteAdmin() && !$user->isTreasuryAdmin()) {
            abort(403, 'Only Institute Administrators are authorized to certify and forward requests to Treasury.');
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

        if ($user->isRestrictedToInstitution() || !$user->isCentralTreasury()) {
            abort(403, 'A user from one institution must never verify or approve requests. Availability checks require central Treasury authorization.');
        }

        if (!$imprest->isCertified()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Only certified requests at Treasury can undergo availability verification.');
        }

        if (!$user->isTreasuryUser() && !$user->isTreasuryAdmin()) {
            abort(403, 'Only Treasury personnel (Budget Officer / Treasury User) can perform fund availability verification.');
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
            ->with('success', "Treasury fund availability verified for '{$imprest->reference_no}'. Request forwarded to Treasury Admin for issuance.");
    }

    /**
     * Step 4: Treasury Admin issues imprest to institution.
     */
    public function issue(Request $request, InstitutionImprestRequest $imprest)
    {
        $user = Auth::user();

        if (!$imprest->isVerified() && !$imprest->isCertified()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Request must be verified by Treasury prior to final issuance.');
        }

        if (!$user->isTreasuryAdmin()) {
            abort(403, 'Only Provincial Treasury Administrators have executive authority to issue imprest disbursements.');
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

        if (!$imprest->isIssued()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Voucher is only available after imprest is officially issued.');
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
