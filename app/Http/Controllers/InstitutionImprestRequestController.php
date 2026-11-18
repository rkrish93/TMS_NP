<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreImprestRequestRequest;
use App\Models\InstitutionImprestRequest;
use App\Models\Institution;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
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

        $search        = $request->input('search');
        $statusFilter  = $request->input('status');
        $instFilter    = $request->input('institution_id');
        $fyFilter      = $request->input('financial_year_id');
        $voteFilter    = $request->input('vote_id');
        $monthFilter   = $request->input('month');

        $query = InstitutionImprestRequest::with([
            'institution',
            'financialYear',
            'vote',
            'financialHead',
            'createdBy',
            'certifiedBy',
            'verifiedBy',
            'approvedBy',
            'distributions',
        ]);

        // Role-based scoping: Non-treasury users can only view their own institution's requests
        if (!$isTreasury && $userInstitutionId) {
            $query->where('institution_id', $userInstitutionId);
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

        if ($monthFilter) {
            $query->where('month', $monthFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('institution', function ($instQuery) use ($search) {
                      $instQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('vote_code', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%");
                  });
            });
        }

        $requests = $query->orderBy('created_at', 'desc')->paginate(15)->appends($request->query());

        // KPI Metrics (scoped similarly)
        $metricsQuery = InstitutionImprestRequest::query();
        if (!$isTreasury && $userInstitutionId) {
            $metricsQuery->where('institution_id', $userInstitutionId);
        }

        $totalCount                 = (clone $metricsQuery)->count();
        $pendingCertificationCount  = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_SUBMITTED)->count();
        $atTreasuryCheckCount       = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_CERTIFIED)->count();
        $readyForIssueCount         = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_VERIFIED)->count();
        $issuedCount                = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_ISSUED)->count();
        $totalRequestedAmount       = (clone $metricsQuery)->sum('requested_amount');
        $totalIssuedAmount          = (clone $metricsQuery)->where('status', InstitutionImprestRequest::STATUS_ISSUED)->sum('requested_amount');

        // Filter Dropdowns
        $institutions   = Institution::orderBy('name')->get(['id', 'name', 'vote_code', 'code']);
        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $votes          = Vote::where('is_active', true)->orderBy('number')->get();

        return view('imprests.index', compact(
            'requests',
            'institutions',
            'financialYears',
            'votes',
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
        $isTreasury = $user->isTreasuryUser() || $user->isTreasuryAdmin();

        $institutions = Institution::where('is_active', true)->orderBy('name')->get();
        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $activeYear = FinancialYear::where('is_active', true)->first() ?? FinancialYear::first();
        $votes = Vote::where('is_active', true)->orderBy('number')->get();
        $financialHeads = FinancialHead::where('is_active', true)->orderBy('code')->get();

        // Default institution to logged-in user's institution
        $defaultInstitutionId = $user->institution_id ?? $institutions->first()?->id;

        return view('imprests.create', compact(
            'institutions',
            'financialYears',
            'activeYear',
            'votes',
            'financialHeads',
            'defaultInstitutionId',
            'isTreasury'
        ));
    }

    /**
     * Store a newly created imprest request (Step 1: Institute User).
     */
    public function store(StoreImprestRequestRequest $request)
    {
        $user = Auth::user();
        $data = $request->validated();

        // If user belongs to an institution, lock institution_id to their own
        if ($user->institution_id && !$user->isTreasuryAdmin()) {
            $data['institution_id'] = $user->institution_id;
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
        $isTreasury = $user->isTreasuryUser() || $user->isTreasuryAdmin();

        // Security check
        if (!$isTreasury && $user->institution_id && $imprest->institution_id !== $user->institution_id) {
            abort(403, 'Unauthorized access to this provincial institution request.');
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

        // Validation: must be in submitted state
        if (!$imprest->isSubmitted()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'This request is not in a state awaiting certification.');
        }

        // Authorization: Institute Admin or Treasury Admin
        if (!$user->isInstituteAdmin() && !$user->isTreasuryAdmin()) {
            abort(403, 'Only Institute Administrators are authorized to certify and forward requests to Treasury.');
        }

        // Must belong to the same institution (or be Treasury Admin)
        if ($user->institution_id && $user->institution_id !== $imprest->institution_id && !$user->isTreasuryAdmin()) {
            abort(403, 'You may only certify requests belonging to your own institution.');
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

        if (!$imprest->isCertified()) {
            return redirect()->route('imprests.show', $imprest)
                ->with('error', 'Only certified requests at Treasury can undergo availability verification.');
        }

        if (!$user->isTreasuryUser() && !$user->isTreasuryAdmin()) {
            abort(403, 'Only Treasury personnel (Budget Officer / Treasury User) can perform fund availability verification.');
        }

        $request->validate([
            'recommended_amount' => ['required', 'numeric', 'min:0'],
            'verifier_remarks'   => ['required', 'string', 'max:1000'],
        ]);

        $this->imprestService->verifyAvailability(
            $imprest,
            $user,
            (float) $request->input('recommended_amount'),
            $request->input('verifier_remarks')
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
     * Display printable official Treasury Imprest Voucher.
     */
    public function voucher(InstitutionImprestRequest $imprest)
    {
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
}
