<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\FinancialYear;
use App\Models\ImprestReceipt;
use App\Models\TodImprestType;
use App\Services\TodImprestService;

class TodImprestTest extends TestCase
{
    protected User $treasuryUser;
    protected User $treasuryAdmin;
    protected FinancialYear $financialYear;
    protected TodImprestType $mainType;
    protected ?TodImprestType $subType;

    protected array $createdReceiptIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->financialYear = FinancialYear::where('year', 2026)->first() ?? FinancialYear::first();
        $this->mainType = TodImprestType::mainTypes()->active()->first();
        $this->subType = $this->mainType ? $this->mainType->subTypes()->active()->first() : null;

        $this->treasuryUser = User::where('email', 'officer@npc.gov.lk')->first() ?? User::factory()->create();
        $this->treasuryAdmin = User::where('email', 'admin@npc.gov.lk')->first() ?? User::factory()->create();

        if (!$this->treasuryUser->hasRole('Budget Officer')) {
            $this->treasuryUser->assignRole('Budget Officer');
        }
        if (!$this->treasuryAdmin->hasRole('Provincial Treasury Admin')) {
            $this->treasuryAdmin->assignRole('Provincial Treasury Admin');
        }
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdReceiptIds)) {
            ImprestReceipt::whereIn('id', $this->createdReceiptIds)->delete();
        }
        parent::tearDown();
    }

    public function test_guest_is_redirected_from_tod_imprests(): void
    {
        $response = $this->get(route('tod-imprests.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_treasury_user_can_view_received_tod_imprests_index(): void
    {
        $response = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.index'));
        $response->assertStatus(200);
        $response->assertSee('Received Imprest from TOD');
        $response->assertSee('TOTAL RECEIVED FROM TOD');
        $response->assertSee('Reference Number');
        $response->assertSee('Receipt Number');
        $response->assertSee('Received Date');
        $response->assertSee('Type of Imprest');
        $response->assertDontSee('Requisition Imprest from TOD');
        $response->assertDontSee('TOTAL REQUESTED FROM TOD');
    }

    public function test_treasury_user_can_view_received_tod_imprest_create_page(): void
    {
        $response = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.create'));
        $response->assertStatus(200);
        $response->assertSee('Received Imprest from TOD');
        $response->assertSee('Reference Number');
        $response->assertSee('Receipt Number');
        $response->assertSee('Received Date');
        $response->assertSee('Add Type');
        $response->assertSee('Total Received Imprest');
        $response->assertSee('Type of Imprest');
    }

    public function test_treasury_user_can_record_multi_type_received_imprest_with_auto_total(): void
    {
        $uniqueRef = 'TOD/REF/MULTI/' . uniqid();
        $uniqueReceiptNo = 'RCPT/MULTI/' . uniqid();

        $recurrentType = TodImprestType::where('code', 'RECURRENT')->first() ?? $this->mainType;
        $capitalType = TodImprestType::where('code', 'CAPITAL')->first() ?? $this->mainType;
        $recSubType = $recurrentType->subTypes()->active()->first();
        $capSubType = $capitalType->subTypes()->active()->first();

        $payload = [
            'reference_no'      => $uniqueRef,
            'receipt_number'    => $uniqueReceiptNo,
            'received_at'       => '2026-05-15',
            'financial_year_id' => $this->financialYear->id,
            'remarks'           => 'Multi-type TOD remittance test',
            'items'             => [
                [
                    'imprest_type_id'     => $recurrentType->id,
                    'imprest_sub_type_id' => $recSubType?->id,
                    'amount'              => 50000000.00,
                ],
                [
                    'imprest_type_id'     => $capitalType->id,
                    'imprest_sub_type_id' => $capSubType?->id,
                    'amount'              => 20000000.00,
                ],
            ],
        ];

        $response = $this->actingAs($this->treasuryUser)->post(route('tod-imprests.store'), $payload);
        $response->assertRedirect(route('tod-imprests.index'));
        $response->assertSessionHas('success');

        $receipt = ImprestReceipt::with('items')->where('reference_no', $uniqueRef)->first();
        $this->assertNotNull($receipt);
        $this->createdReceiptIds[] = $receipt->id;

        $this->assertNull($receipt->imprest_request_id);
        $this->assertEquals($uniqueReceiptNo, $receipt->receipt_number);
        $this->assertEquals(70000000.00, (float) $receipt->received_amount);
        $this->assertCount(2, $receipt->items);
        $this->assertEquals(50000000.00, (float) $receipt->items[0]->amount);
        $this->assertEquals(20000000.00, (float) $receipt->items[1]->amount);

        // Verify show and voucher views display both items and total
        $showResp = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.show', $receipt));
        $showResp->assertStatus(200);
        $showResp->assertSee('70,000,000.00');
        $showResp->assertSee('50,000,000.00');
        $showResp->assertSee('20,000,000.00');
    }

    public function test_treasury_user_can_edit_and_update_multi_type_received_imprest(): void
    {
        $uniqueRef = 'TOD/EDIT/' . uniqid();
        $uniqueReceiptNo = 'RCPT/EDIT/' . uniqid();

        $receipt = ImprestReceipt::create([
            'financial_year_id'   => $this->financialYear->id,
            'reference_no'        => $uniqueRef,
            'receipt_number'      => $uniqueReceiptNo,
            'received_at'         => '2026-06-01',
            'received_amount'     => 10000000.00,
            'imprest_type_id'     => $this->mainType->id,
            'received_by_user_id' => $this->treasuryUser->id,
        ]);
        $receipt->items()->create([
            'imprest_type_id' => $this->mainType->id,
            'amount'          => 10000000.00,
        ]);
        $this->createdReceiptIds[] = $receipt->id;

        $editResp = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.edit', $receipt));
        $editResp->assertStatus(200);
        $editResp->assertSee($uniqueRef);

        $secondType = TodImprestType::mainTypes()->where('id', '!=', $this->mainType->id)->first() ?? $this->mainType;

        $updateResp = $this->actingAs($this->treasuryUser)->put(route('tod-imprests.update', $receipt), [
            'reference_no'      => $uniqueRef,
            'receipt_number'    => $uniqueReceiptNo,
            'received_at'       => '2026-06-02',
            'financial_year_id' => $this->financialYear->id,
            'remarks'           => 'Updated with two imprest types',
            'items'             => [
                [
                    'imprest_type_id' => $this->mainType->id,
                    'amount'          => 12500000.00,
                ],
                [
                    'imprest_type_id' => $secondType->id,
                    'amount'          => 7500000.00,
                ],
            ],
        ]);

        $updateResp->assertRedirect(route('tod-imprests.index'));
        $receipt->refresh()->load('items');
        $this->assertEquals(20000000.00, (float) $receipt->received_amount);
        $this->assertCount(2, $receipt->items);
        $this->assertEquals('2026-06-02', $receipt->received_at->format('Y-m-d'));
    }

    public function test_treasury_admin_can_delete_received_imprest(): void
    {
        $receipt = ImprestReceipt::create([
            'financial_year_id'   => $this->financialYear->id,
            'reference_no'        => 'TOD/DEL/' . uniqid(),
            'receipt_number'      => 'RCPT/DEL/' . uniqid(),
            'received_at'         => '2026-06-10',
            'received_amount'     => 5000000.00,
            'imprest_type_id'     => $this->mainType->id,
            'received_by_user_id' => $this->treasuryAdmin->id,
        ]);

        $response = $this->actingAs($this->treasuryAdmin)->delete(route('tod-imprests.destroy', $receipt));
        $response->assertRedirect(route('tod-imprests.index'));
        $this->assertDatabaseMissing('imprest_receipts', ['id' => $receipt->id]);
    }

    public function test_tod_imprest_service_computes_correct_summary(): void
    {
        $service = app(TodImprestService::class);
        $summary = $service->getTodSummary($this->financialYear->id);

        $this->assertArrayHasKey('total_received', $summary);
        $this->assertArrayHasKey('total_receipts', $summary);
        $this->assertArrayHasKey('recurrent_received', $summary);
        $this->assertArrayHasKey('capital_received', $summary);
        $this->assertArrayHasKey('current_month_received', $summary);
        $this->assertGreaterThan(0, $summary['total_received']);
    }

    public function test_can_view_tod_receipt_show_and_voucher(): void
    {
        $receipt = ImprestReceipt::first();
        $this->assertNotNull($receipt);

        $showResp = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.show', $receipt));
        $showResp->assertStatus(200);
        $showResp->assertSee($receipt->reference_no);

        $voucherResp = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.receipts.voucher', $receipt));
        $voucherResp->assertStatus(200);
        $voucherResp->assertSee('Official TOD Imprest Receipt Acknowledgment');
        $voucherResp->assertSee($receipt->reference_no);
    }
}
