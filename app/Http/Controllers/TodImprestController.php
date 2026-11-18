<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTodImprestRequest;
use App\Http\Requests\StoreTodImprestReceiptRequest;
use App\Models\ImprestRequest;
use App\Models\ImprestReceipt;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\TodImprestType;
use App\Services\TodImprestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TodImprestController extends Controller
{
    protected TodImprestService $todService;

    public function __construct(TodImprestService $todService)
    {
        $this->middleware('auth');
        $this->todService = $todService;
    }

    /**
     * Display a listing of Imprests requested from and received from TOD.
     */
    public function index(Request $request)
    {
        $search       = $request->input('search');
        $statusFilter = $request->input('status');
        $fyFilter     = $request->input('financial_year_id');
        $voteFilter   = $request->input('vote_id');
        $monthFilter  = $request->input('month');
        $typeFilter   = $request->input('imprest_type_id');

        $query = ImprestRequest::with([
            'financialYear',
            'vote',
            'financialHead',
            'createdBy',
            'approvedBy',
            'receipts',
            'imprestType',
            'imprestSubType',
        ]);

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

        if ($typeFilter) {
            $query->where('imprest_type_id', $typeFilter);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('receipts', function ($rQuery) use ($search) {
                      $rQuery->where('reference_no', 'like', "%{$search}%");
                  });
            });
        }

        $requests = $query->orderBy('submitted_at', 'desc')->paginate(15)->appends($request->query());

        // Macro Summary for TOD Inflows
        $summary = $this->todService->getTodSummary($fyFilter ? (int)$fyFilter : null);

        // Filter Dropdowns
        $financialYears  = FinancialYear::orderBy('year', 'desc')->get();
        $votes           = Vote::where('is_active', true)->orderBy('number')->get();
        $todImprestTypes = TodImprestType::mainTypes()->active()->orderBy('sort_order')->orderBy('name')->get();

        return view('tod_imprests.index', compact(
            'requests',
            'summary',
            'financialYears',
            'votes',
            'todImprestTypes'
        ));
    }

    /**
     * Show the form for creating a new Imprest Requisition to TOD.
     */
    public function create()
    {
        $financialYears  = FinancialYear::orderBy('year', 'desc')->get();
        $activeYear      = FinancialYear::where('is_active', true)->first() ?? FinancialYear::first();
        $votes           = Vote::where('is_active', true)->orderBy('number')->get();
        $financialHeads  = FinancialHead::where('is_active', true)->orderBy('code')->get();
        $mainTypes       = TodImprestType::mainTypes()->active()->with(['subTypes' => function ($q) {
            $q->active()->orderBy('sort_order')->orderBy('name');
        }])->orderBy('sort_order')->orderBy('name')->get();

        return view('tod_imprests.create', compact(
            'financialYears',
            'activeYear',
            'votes',
            'financialHeads',
            'mainTypes'
        ));
    }

    /**
     * Store a newly created Imprest Requisition to TOD.
     */
    public function store(StoreTodImprestRequest $request)
    {
        $imprest = $this->todService->createRequest($request->validated(), Auth::user());

        return redirect()->route('tod-imprests.show', $imprest)
            ->with('success', "Imprest requisition '{$imprest->reference_no}' to Treasury Operations Department (TOD) created successfully.");
    }

    /**
     * Display the specified TOD Imprest Request, receipts ledger, and fulfillment progress.
     */
    public function show(ImprestRequest $todImprest)
    {
        $todImprest->load([
            'financialYear',
            'vote',
            'financialHead',
            'createdBy',
            'approvedBy',
            'receipts.receivedBy',
            'imprestType',
            'imprestSubType',
        ]);

        return view('tod_imprests.show', compact('todImprest'));
    }

    /**
     * Record a new Imprest Receipt from TOD against this requisition.
     */
    public function storeReceipt(StoreTodImprestReceiptRequest $request, ImprestRequest $todImprest)
    {
        $receipt = $this->todService->recordReceipt($todImprest, $request->validated(), Auth::user());

        return redirect()->route('tod-imprests.show', $todImprest)
            ->with('success', "Imprest receipt '{$receipt->reference_no}' of LKR " . number_format($receipt->received_amount, 2) . " successfully recorded from TOD.");
    }

    /**
     * Printable Official TOD Imprest Receipt Acknowledgment Voucher.
     */
    public function printReceiptVoucher(ImprestReceipt $receipt)
    {
        $receipt->load(['imprestRequest.financialYear', 'imprestRequest.vote', 'imprestRequest.financialHead', 'receivedBy']);

        return view('tod_imprests.receipt_voucher', compact('receipt'));
    }
}
