<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\ImprestRequest;
use App\Models\ImprestReceipt;
use App\Services\TodImprestService;

class TodImprestTest extends TestCase
{
    protected User $treasuryUser;
    protected User $treasuryAdmin;
    protected FinancialYear $financialYear;
    protected Vote $vote;
    protected FinancialHead $head;

    protected array $createdRequestIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->financialYear = FinancialYear::where('year', 2026)->first() ?? FinancialYear::first();
        $this->vote = Vote::first();
        $this->head = FinancialHead::first();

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
        if (!empty($this->createdRequestIds)) {
            ImprestReceipt::whereIn('imprest_request_id', $this->createdRequestIds)->delete();
            ImprestRequest::whereIn('id', $this->createdRequestIds)->delete();
        }
        parent::tearDown();
    }

    public function test_guest_is_redirected_from_tod_imprests(): void
    {
        $response = $this->get(route('tod-imprests.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_treasury_user_can_view_tod_imprests_index(): void
    {
        $response = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.index'));
        $response->assertStatus(200);
        $response->assertSee('Imprest from TOD');
        $response->assertSee('TOTAL REQUESTED FROM TOD');
        $response->assertSee('TOTAL RECEIVED FROM TOD');
        $response->assertSee('PENDING FROM TOD');
    }

    public function test_treasury_user_can_view_tod_requisition_create_page(): void
    {
        $response = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.create'));
        $response->assertStatus(200);
        $response->assertSee('Requisition Imprest from TOD');
        $response->assertSee('Target Month');
        $response->assertSee('Budget Vote');
    }

    public function test_treasury_user_can_create_tod_imprest_requisition(): void
    {
        $uniqueDesc = 'Q3 Specialized Provincial Flood Relief Cash Requisition ' . uniqid();
        $payload = [
            'financial_year_id' => $this->financialYear->id,
            'vote_id'           => $this->vote->id,
            'financial_head_id' => $this->head->id,
            'month'             => 7,
            'requested_amount'  => 30000000.00,
            'description'       => $uniqueDesc,
            'submitted_at'      => now()->toDateString(),
        ];

        $response = $this->actingAs($this->treasuryUser)->post(route('tod-imprests.store'), $payload);

        $request = ImprestRequest::where('description', $uniqueDesc)->first();
        $this->assertNotNull($request);
        $this->createdRequestIds[] = $request->id;

        $this->assertEquals(ImprestRequest::STATUS_PENDING, $request->status);
        $this->assertEquals(30000000.00, (float) $request->requested_amount);
        $this->assertStringStartsWith('TOD-REQ/', $request->reference_no);

        $response->assertRedirect(route('tod-imprests.show', $request));
    }

    public function test_recording_receipt_updates_status_to_partial(): void
    {
        $request = ImprestRequest::create([
            'financial_year_id'  => $this->financialYear->id,
            'vote_id'            => $this->vote->id,
            'financial_head_id'  => $this->head->id,
            'month'              => 8,
            'requested_amount'   => 40000000.00,
            'description'        => 'August Provincial Services Requisition',
            'status'             => ImprestRequest::STATUS_PENDING,
            'reference_no'       => 'TOD-REQ/TEST/' . uniqid(),
            'submitted_at'       => now()->toDateString(),
            'created_by_user_id' => $this->treasuryUser->id,
        ]);
        $this->createdRequestIds[] = $request->id;

        // Record partial receipt (15M out of 40M)
        $payload = [
            'received_amount' => 15000000.00,
            'received_at'     => now()->toDateString(),
            'receipt_method'  => 'CBSL RTGS Transfer',
            'bank_name'       => 'Bank of Ceylon - Provincial Treasury Account',
            'account_number'  => '7040001234',
            'remarks'         => 'First tranche received from General Treasury.',
        ];

        $response = $this->actingAs($this->treasuryUser)->post(route('tod-imprests.receipts.store', $request), $payload);

        $request->refresh();
        $this->assertEquals(ImprestRequest::STATUS_PARTIAL, $request->status);
        $this->assertEquals(15000000.00, $request->total_received_amount);
        $this->assertEquals(25000000.00, $request->balance_due);

        $response->assertRedirect(route('tod-imprests.show', $request));
    }

    public function test_recording_full_receipt_updates_status_to_completed(): void
    {
        $request = ImprestRequest::create([
            'financial_year_id'  => $this->financialYear->id,
            'vote_id'            => $this->vote->id,
            'financial_head_id'  => $this->head->id,
            'month'              => 9,
            'requested_amount'   => 20000000.00,
            'description'        => 'September Transport & Roads Maintenance',
            'status'             => ImprestRequest::STATUS_PENDING,
            'reference_no'       => 'TOD-REQ/TEST/' . uniqid(),
            'submitted_at'       => now()->toDateString(),
            'created_by_user_id' => $this->treasuryUser->id,
        ]);
        $this->createdRequestIds[] = $request->id;

        // Record full receipt (20M out of 20M)
        $payload = [
            'received_amount' => 20000000.00,
            'received_at'     => now()->toDateString(),
            'receipt_method'  => 'CBSL RTGS Transfer',
            'bank_name'       => 'Bank of Ceylon - Provincial Treasury Account',
            'account_number'  => '7040001234',
            'remarks'         => 'Full settlement received per TOD advice.',
        ];

        $response = $this->actingAs($this->treasuryAdmin)->post(route('tod-imprests.receipts.store', $request), $payload);

        $request->refresh();
        $this->assertTrue($request->isCompleted());
        $this->assertEquals(20000000.00, $request->total_received_amount);
        $this->assertEquals(0.00, $request->balance_due);
        $this->assertEquals(100.0, $request->fulfillment_percentage);

        $response->assertRedirect(route('tod-imprests.show', $request));
    }

    public function test_tod_imprest_service_computes_correct_summary(): void
    {
        $service = app(TodImprestService::class);
        $summary = $service->getTodSummary($this->financialYear->id);

        $this->assertArrayHasKey('total_requested', $summary);
        $this->assertArrayHasKey('total_received', $summary);
        $this->assertArrayHasKey('balance_pending', $summary);
        $this->assertArrayHasKey('fulfillment_rate', $summary);
        $this->assertGreaterThan(0, $summary['total_requested']);
        $this->assertGreaterThan(0, $summary['total_received']);
    }

    public function test_can_view_tod_receipt_voucher(): void
    {
        $receipt = ImprestReceipt::first();
        if ($receipt) {
            $response = $this->actingAs($this->treasuryUser)->get(route('tod-imprests.receipts.voucher', $receipt));
            $response->assertStatus(200);
            $response->assertSee('Official TOD Imprest Receipt Acknowledgment');
            $response->assertSee($receipt->reference_no);
        }
    }
}
