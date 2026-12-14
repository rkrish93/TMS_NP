<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTodImprestRequest;
use App\Models\ImprestReceipt;
use App\Models\FinancialYear;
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
     * Display a listing of Imprests Received from TOD.
     */
    public function index(Request $request)
    {
        $search     = $request->input('search');
        $fyFilter   = $request->input('financial_year_id');
        $typeFilter = $request->input('imprest_type_id');
        $dateFrom   = $request->input('date_from');
        $dateTo     = $request->input('date_to');

        $query = ImprestReceipt::with([
            'financialYear',
            'imprestType',
            'imprestSubType',
            'items.imprestType',
            'items.imprestSubType',
            'receivedBy',
        ]);

        if ($fyFilter) {
            $query->where('financial_year_id', $fyFilter);
        }

        if ($typeFilter) {
            $query->where(function ($q) use ($typeFilter) {
                $q->where('imprest_type_id', $typeFilter)
                  ->orWhereHas('items', fn($iq) => $iq->where('imprest_type_id', $typeFilter));
            });
        }

        if ($dateFrom) {
            $query->whereDate('received_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('received_at', '<=', $dateTo);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                  ->orWhere('receipt_number', 'like', "%{$search}%")
                  ->orWhere('remarks', 'like', "%{$search}%");
            });
        }

        $receipts = $query
            ->orderBy('received_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->appends($request->query());

        // Macro Summary for TOD Received Inflows
        $summary = $this->todService->getTodSummary(
            $fyFilter ? (int) $fyFilter : null,
            $typeFilter ? (int) $typeFilter : null
        );

        // Filter Dropdowns
        $financialYears  = FinancialYear::orderBy('year', 'desc')->get();
        $todImprestTypes = TodImprestType::mainTypes()->active()->orderBy('sort_order')->orderBy('name')->get();

        return view('tod_imprests.index', compact(
            'receipts',
            'summary',
            'financialYears',
            'todImprestTypes'
        ));
    }

    /**
     * Show the form for recording a new Received Imprest from TOD.
     */
    public function create()
    {
        $this->authorizeCentralTreasury();

        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $activeYear     = FinancialYear::where('is_active', true)->first() ?? FinancialYear::first();
        $mainTypes      = TodImprestType::mainTypes()->active()->with(['subTypes' => function ($q) {
            $q->active()->orderBy('sort_order')->orderBy('name');
        }])->orderBy('sort_order')->orderBy('name')->get();

        return view('tod_imprests.create', compact(
            'financialYears',
            'activeYear',
            'mainTypes'
        ));
    }

    /**
     * Store a newly recorded Received Imprest from TOD.
     */
    public function store(StoreTodImprestRequest $request)
    {
        $this->authorizeCentralTreasury();

        $receipt = $this->todService->recordDirectReceipt($request->validated(), Auth::user());

        return redirect()->route('tod-imprests.index')
            ->with('success', "Received Imprest '{$receipt->reference_no}' (Receipt No: {$receipt->receipt_number}) of LKR " . number_format($receipt->received_amount, 2) . " recorded successfully.");
    }

    /**
     * Display the specified Received Imprest from TOD record.
     */
    public function show(ImprestReceipt $todImprest)
    {
        $todImprest->load([
            'financialYear',
            'imprestType',
            'imprestSubType',
            'items.imprestType',
            'items.imprestSubType',
            'receivedBy',
        ]);

        return view('tod_imprests.show', ['receipt' => $todImprest]);
    }

    /**
     * Show the form for editing the specified Received Imprest from TOD.
     */
    public function edit(ImprestReceipt $todImprest)
    {
        $this->authorizeCentralTreasury();

        $todImprest->load(['items.imprestType', 'items.imprestSubType']);

        $financialYears = FinancialYear::orderBy('year', 'desc')->get();
        $mainTypes      = TodImprestType::mainTypes()->active()->with(['subTypes' => function ($q) {
            $q->active()->orderBy('sort_order')->orderBy('name');
        }])->orderBy('sort_order')->orderBy('name')->get();

        return view('tod_imprests.edit', [
            'receipt'        => $todImprest,
            'financialYears' => $financialYears,
            'mainTypes'      => $mainTypes,
        ]);
    }

    /**
     * Update the specified Received Imprest from TOD record.
     */
    public function update(StoreTodImprestRequest $request, ImprestReceipt $todImprest)
    {
        $this->authorizeCentralTreasury();

        $updated = $this->todService->updateDirectReceipt($todImprest, $request->validated(), Auth::user());

        return redirect()->route('tod-imprests.index')
            ->with('success', "Received Imprest '{$updated->reference_no}' updated successfully.");
    }

    /**
     * Remove the specified Received Imprest from TOD record.
     */
    public function destroy(ImprestReceipt $todImprest)
    {
        $this->authorizeCentralTreasury();

        $ref = $todImprest->reference_no;
        $this->todService->deleteDirectReceipt($todImprest, Auth::user());

        return redirect()->route('tod-imprests.index')
            ->with('success', "Received Imprest '{$ref}' deleted successfully.");
    }

    /**
     * Printable Official TOD Imprest Receipt Acknowledgment Voucher.
     */
    public function printReceiptVoucher(ImprestReceipt $receipt)
    {
        $receipt->load([
            'financialYear',
            'imprestType',
            'imprestSubType',
            'items.imprestType',
            'items.imprestSubType',
            'receivedBy',
        ]);

        return view('tod_imprests.receipt_voucher', compact('receipt'));
    }

    private function authorizeCentralTreasury(): void
    {
        $user = Auth::user();
        if ($user && ($user->isRestrictedToInstitution() || !$user->isCentralTreasury())) {
            abort(403, 'National TOD Imprests are exclusively managed by the Central Provincial Treasury.');
        }
    }
}
