<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Institution;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\InstitutionImprestRequest;
use App\Models\InstitutionImprestDistribution;
use App\Models\AllocationDistribution;
use App\Services\ImprestManagementService;

class ImprestManagementTest extends TestCase
{
    protected User $instituteUser;
    protected User $instituteAdmin;
    protected User $treasuryUser;
    protected User $treasuryAdmin;
    protected Institution $institution;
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

        $this->institution = Institution::where('head_no', '450')->orWhere('name', 'like', '%Health%')->first() ?? Institution::first();

        // 4 Key Workflow Users
        $this->instituteUser = User::where('email', 'rdhs.jaffna@npc.gov.lk')->first()
            ?? User::role('Institution User')->whereNotNull('institution_id')->first()
            ?? User::factory()->create();
        $this->instituteAdmin = User::where('email', 'rdhs.admin@npc.gov.lk')->first()
            ?? User::role('Institution Admin')->whereNotNull('institution_id')->first()
            ?? User::factory()->create();
        $this->treasuryUser = User::where('email', 'officer@npc.gov.lk')->first()
            ?? User::role('Treasury User')->first()
            ?? User::factory()->create();
        $this->treasuryAdmin = User::where('email', 'admin@npc.gov.lk')->first()
            ?? User::role('Treasury Admin')->first()
            ?? User::factory()->create();

        // Ensure roles and institution affiliation
        $this->instituteUser->institution_id = $this->institution->id;
        $this->instituteUser->user_level = 'provincial_institution';
        $this->instituteUser->save();

        $this->instituteAdmin->institution_id = $this->institution->id;
        $this->instituteAdmin->user_level = 'provincial_institution';
        $this->instituteAdmin->save();

        if (!$this->instituteUser->hasRole('Institution User')) {
            $this->instituteUser->syncRoles(['Institution User']);
        }
        if (!$this->instituteAdmin->hasRole('Institution Admin')) {
            $this->instituteAdmin->syncRoles(['Institution Admin']);
        }
        if (!$this->treasuryUser->hasRole('Treasury User')) {
            $this->treasuryUser->syncRoles(['Treasury User']);
        }
        if (!$this->treasuryAdmin->hasRole('Super Admin') && !$this->treasuryAdmin->hasRole('Treasury Admin')) {
            $this->treasuryAdmin->syncRoles(['Treasury Admin']);
        }
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdRequestIds)) {
            InstitutionImprestDistribution::whereIn('institution_imprest_request_id', $this->createdRequestIds)->delete();
            InstitutionImprestRequest::whereIn('id', $this->createdRequestIds)->delete();
        }
        parent::tearDown();
    }

    public function test_guest_is_redirected_from_imprests(): void
    {
        $response = $this->get(route('imprests.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_user_can_view_imprest_index(): void
    {
        $response = $this->actingAs($this->instituteUser)->get(route('imprests.index'));
        $response->assertStatus(200);
        $response->assertSee('Imprest Management');
        $response->assertSee('Institute User');
        $response->assertSee('Institute Admin');
        $response->assertSee('Treasury User');
        $response->assertSee('Treasury Admin');
    }

    public function test_institute_user_can_view_create_page(): void
    {
        $response = $this->actingAs($this->instituteUser)->get(route('imprests.create'));
        $response->assertStatus(200);
        $response->assertSee('Stage 1: Institute Imprest Request');
        $response->assertSee('Requested Imprest Amount');
    }

    public function test_step_1_institute_user_can_request_imprest(): void
    {
        $this->withoutExceptionHandling();
        $uniqueDesc = 'May routine maternal clinic and outreach medical supply imprest advance ' . uniqid();
        $payload = [
            'institution_id'    => $this->institution->id,
            'financial_year_id' => $this->financialYear->id,
            'vote_id'           => $this->vote->id,
            'financial_head_id' => $this->head->id,
            'month'             => 5,
            'requested_amount'  => 1500000.00,
            'description'       => $uniqueDesc,
        ];

        $response = $this->actingAs($this->instituteUser)->post(route('imprests.store'), $payload);

        $imprest = InstitutionImprestRequest::where('description', $uniqueDesc)->first();
        $this->assertNotNull($imprest);
        $this->createdRequestIds[] = $imprest->id;

        $this->assertEquals(InstitutionImprestRequest::STATUS_SUBMITTED, $imprest->status);
        $this->assertEquals(1500000.00, (float) $imprest->requested_amount);
        $this->assertEquals($this->instituteUser->id, $imprest->created_by_user_id);

        $response->assertRedirect(route('imprests.show', $imprest));
    }

    public function test_step_2_institute_admin_can_certify_and_forward_to_treasury(): void
    {
        // 1. Create a submitted request
        $imprest = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->financialYear->id,
            'vote_id'            => $this->vote->id,
            'financial_head_id'  => $this->head->id,
            'month'              => 6,
            'requested_amount'   => 2000000.00,
            'description'        => 'June field medical staff allowances and fuel replenishment.',
            'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
            'reference_no'       => 'IMP-REQ/TEST/0001',
            'submitted_at'       => now(),
            'created_by_user_id' => $this->instituteUser->id,
        ]);
        $this->createdRequestIds[] = $imprest->id;

        // 2. Institute admin certifies
        $response = $this->actingAs($this->instituteAdmin)->post(route('imprests.certify', $imprest), [
            'certifier_remarks' => 'Certified and verified against annual departmental workplan.',
        ]);

        $imprest->refresh();
        $this->assertEquals(InstitutionImprestRequest::STATUS_CERTIFIED, $imprest->status);
        $this->assertEquals($this->instituteAdmin->id, $imprest->certified_by_user_id);
        $this->assertNotNull($imprest->certified_at);
        $this->assertStringContainsString('workplan', $imprest->certifier_remarks);

        $response->assertRedirect(route('imprests.show', $imprest));
    }

    public function test_step_3_treasury_user_can_verify_availability(): void
    {
        // 1. Create certified request
        $imprest = InstitutionImprestRequest::create([
            'institution_id'       => $this->institution->id,
            'financial_year_id'    => $this->financialYear->id,
            'vote_id'              => $this->vote->id,
            'financial_head_id'    => $this->head->id,
            'month'                => 7,
            'requested_amount'     => 1800000.00,
            'description'          => 'July regional hospital routine maintenance supplies.',
            'status'               => InstitutionImprestRequest::STATUS_CERTIFIED,
            'reference_no'         => 'IMP-REQ/TEST/0002',
            'submitted_at'         => now(),
            'created_by_user_id'   => $this->instituteUser->id,
            'certified_by_user_id' => $this->instituteAdmin->id,
            'certified_at'         => now(),
        ]);
        $this->createdRequestIds[] = $imprest->id;

        // 2. Treasury user audits availability & verifies
        $response = $this->actingAs($this->treasuryUser)->post(route('imprests.verify', $imprest), [
            'recommended_amount' => 1800000.00,
            'verifier_remarks'   => 'Availability audited under Vote ' . $this->vote->number . '. Adequate allocation balance available. Recommended in full.',
        ]);

        $imprest->refresh();
        $this->assertEquals(InstitutionImprestRequest::STATUS_VERIFIED, $imprest->status);
        $this->assertEquals($this->treasuryUser->id, $imprest->verified_by_user_id);
        $this->assertNotNull($imprest->verified_at);
        $this->assertEquals(1800000.00, (float) $imprest->recommended_amount);

        $response->assertRedirect(route('imprests.show', $imprest));
    }

    public function test_step_4_treasury_admin_can_issue_imprest(): void
    {
        // 1. Create verified request
        $imprest = InstitutionImprestRequest::create([
            'institution_id'                    => $this->institution->id,
            'financial_year_id'                 => $this->financialYear->id,
            'vote_id'                           => $this->vote->id,
            'financial_head_id'                 => $this->head->id,
            'month'                             => 8,
            'requested_amount'                  => 2500000.00,
            'recommended_amount'                => 2500000.00,
            'description'                       => 'August preventative health and outreach program imprest.',
            'status'                            => InstitutionImprestRequest::STATUS_VERIFIED,
            'reference_no'                      => 'IMP-REQ/TEST/0003',
            'submitted_at'                      => now(),
            'created_by_user_id'                => $this->instituteUser->id,
            'certified_by_user_id'              => $this->instituteAdmin->id,
            'certified_at'                      => now(),
            'verified_by_user_id'               => $this->treasuryUser->id,
            'verified_at'                       => now(),
            'available_balance_at_verification' => 10000000.00,
        ]);
        $this->createdRequestIds[] = $imprest->id;

        // 2. Treasury Admin issues imprest
        $payload = [
            'released_amount'   => 2500000.00,
            'payment_reference' => 'IMP-PAY/2026/TEST-01',
            'payment_method'    => 'Electronic Fund Transfer (EFT)',
            'bank_name'         => "People's Bank",
            'account_number'    => '7049998881',
            'released_at'       => now()->toDateString(),
            'admin_remarks'     => 'Sanctioned and released via Treasury Electronic Fund Transfer.',
        ];

        $response = $this->actingAs($this->treasuryAdmin)->post(route('imprests.issue', $imprest), $payload);

        $imprest->refresh();
        $this->assertEquals(InstitutionImprestRequest::STATUS_ISSUED, $imprest->status);
        $this->assertEquals($this->treasuryAdmin->id, $imprest->approved_by_user_id);
        $this->assertNotNull($imprest->approved_at);

        // Verify distribution record
        $distribution = InstitutionImprestDistribution::where('institution_imprest_request_id', $imprest->id)->first();
        $this->assertNotNull($distribution);
        $this->assertEquals(2500000.00, (float) $distribution->released_amount);
        $this->assertEquals('IMP-PAY/2026/TEST-01', $distribution->payment_reference);

        $response->assertRedirect(route('imprests.show', $imprest));
    }

    public function test_can_reject_imprest_with_reason(): void
    {
        $imprest = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->financialYear->id,
            'vote_id'            => $this->vote->id,
            'financial_head_id'  => $this->head->id,
            'month'              => 9,
            'requested_amount'   => 5000000.00,
            'description'        => 'September unbudgeted special conference expenditure.',
            'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
            'reference_no'       => 'IMP-REQ/TEST/0004',
            'submitted_at'       => now(),
            'created_by_user_id' => $this->instituteUser->id,
        ]);
        $this->createdRequestIds[] = $imprest->id;

        $response = $this->actingAs($this->instituteAdmin)->post(route('imprests.reject', $imprest), [
            'rejection_reason' => 'Expenditure not included in approved procurement schedule for Q3.',
        ]);

        $imprest->refresh();
        $this->assertEquals(InstitutionImprestRequest::STATUS_REJECTED, $imprest->status);
        $this->assertEquals($this->instituteAdmin->id, $imprest->rejected_by_user_id);
        $this->assertStringContainsString('procurement schedule', $imprest->rejection_reason);

        $response->assertRedirect(route('imprests.show', $imprest));
    }

    public function test_availability_service_computes_correct_balances(): void
    {
        $service = app(ImprestManagementService::class);

        $data = $service->getAvailability(
            $this->institution->id,
            $this->financialYear->id,
            $this->vote->id,
            $this->head->id
        );

        $this->assertArrayHasKey('total_distributed', $data);
        $this->assertArrayHasKey('total_issued', $data);
        $this->assertArrayHasKey('available_balance', $data);
        $this->assertGreaterThanOrEqual(0, $data['available_balance']);
        $this->assertEquals($data['total_distributed'] - $data['total_issued'], $data['available_balance']);
    }

    public function test_only_institute_user_can_create_or_submit_imprest_request(): void
    {
        $payload = [
            'institution_id'    => $this->institution->id,
            'financial_year_id' => $this->financialYear->id,
            'vote_id'           => $this->vote->id,
            'financial_head_id' => $this->head->id,
            'month'             => 5,
            'requested_amount'  => 500000.00,
            'description'       => 'Unauthorized role imprest request attempt',
        ];

        foreach ([$this->instituteAdmin, $this->treasuryUser, $this->treasuryAdmin] as $nonInstituteUser) {
            $this->actingAs($nonInstituteUser)
                ->get(route('imprests.create'))
                ->assertStatus(403);

            $this->actingAs($nonInstituteUser)
                ->post(route('imprests.store'), $payload)
                ->assertStatus(403);

            $indexRes = $this->actingAs($nonInstituteUser)->get(route('imprests.index'));
            $indexRes->assertStatus(200);
            $indexRes->assertDontSee('New Imprest Request');
            $indexRes->assertDontSee(route('imprests.create'), false);
        }

        // Institute User CAN access create page & see Request Imprest buttons
        $instIndex = $this->actingAs($this->instituteUser)->get(route('imprests.index'));
        $instIndex->assertStatus(200);
        $instIndex->assertSee('New Imprest Request');
        $instIndex->assertSee(route('imprests.create'), false);
    }

    public function test_only_institute_admin_can_certify_and_only_treasury_user_can_verify(): void
    {
        // 1. Submitted request: ONLY Institute Admin can certify
        $submitted = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->financialYear->id,
            'vote_id'            => $this->vote->id,
            'financial_head_id'  => $this->head->id,
            'month'              => 6,
            'requested_amount'   => 900000.00,
            'description'        => 'Stage 2 strict role check ' . uniqid(),
            'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
            'reference_no'       => 'IMP-ROLE-CERT-' . uniqid(),
            'submitted_at'       => now(),
            'created_by_user_id' => $this->instituteUser->id,
        ]);
        $this->createdRequestIds[] = $submitted->id;

        foreach ([$this->instituteUser, $this->treasuryUser, $this->treasuryAdmin] as $nonCertifier) {
            $this->actingAs($nonCertifier)
                ->post(route('imprests.certify', $submitted), ['certifier_remarks' => 'Unauthorized certify'])
                ->assertStatus(403);

            $showRes = $this->actingAs($nonCertifier)->get(route('imprests.show', $submitted));
            $showRes->assertStatus(200);
            $showRes->assertDontSee(route('imprests.certify', $submitted), false);

            $idxRes = $this->actingAs($nonCertifier)->get(route('imprests.index', ['search' => $submitted->reference_no]));
            $idxRes->assertStatus(200);
            $idxRes->assertDontSee('#certify-section', false);
        }

        // Institute Admin sees Certify button & form
        $this->actingAs($this->instituteAdmin)
            ->get(route('imprests.show', $submitted))
            ->assertStatus(200)
            ->assertSee(route('imprests.certify', $submitted), false);

        // 2. Certified request: ONLY Treasury User can check/verify
        $certified = InstitutionImprestRequest::create([
            'institution_id'       => $this->institution->id,
            'financial_year_id'    => $this->financialYear->id,
            'vote_id'              => $this->vote->id,
            'financial_head_id'    => $this->head->id,
            'month'                => 7,
            'requested_amount'     => 800000.00,
            'description'          => 'Stage 3 strict role check ' . uniqid(),
            'status'               => InstitutionImprestRequest::STATUS_CERTIFIED,
            'reference_no'         => 'IMP-ROLE-VER-' . uniqid(),
            'submitted_at'         => now(),
            'created_by_user_id'   => $this->instituteUser->id,
            'certified_by_user_id' => $this->instituteAdmin->id,
            'certified_at'         => now(),
        ]);
        $this->createdRequestIds[] = $certified->id;

        foreach ([$this->instituteUser, $this->instituteAdmin, $this->treasuryAdmin] as $nonVerifier) {
            $this->actingAs($nonVerifier)
                ->post(route('imprests.verify', $certified), [
                    'recommended_amount' => 800000.00,
                    'verifier_remarks'   => 'Unauthorized verify attempt',
                ])
                ->assertStatus(403);

            $showRes = $this->actingAs($nonVerifier)->get(route('imprests.show', $certified));
            $showRes->assertStatus(200);
            $showRes->assertDontSee(route('imprests.verify', $certified), false);

            $idxRes = $this->actingAs($nonVerifier)->get(route('imprests.index', ['search' => $certified->reference_no]));
            $idxRes->assertStatus(200);
            $idxRes->assertDontSee('#verify-section', false);
        }

        // Treasury User sees Check button & Verify form
        $this->actingAs($this->treasuryUser)
            ->get(route('imprests.show', $certified))
            ->assertStatus(200)
            ->assertSee(route('imprests.verify', $certified), false);
    }

    public function test_institute_user_can_batch_acknowledge_multiple_imprests_with_same_receipt_number_and_date(): void
    {
        $reqA = InstitutionImprestRequest::create([
            'institution_id'        => $this->institution->id,
            'financial_year_id'     => $this->financialYear->id,
            'vote_id'               => $this->vote->id,
            'financial_head_id'     => $this->head->id,
            'month'                 => 12,
            'requested_amount'      => 400000.00,
            'recommended_amount'    => 400000.00,
            'approved_amount'       => 400000.00,
            'description'           => 'Batch receipt A ' . uniqid(),
            'status'                => InstitutionImprestRequest::STATUS_RELEASED,
            'reference_no'          => 'IMP-BATCH-RCPT-A-' . uniqid(),
            'release_cheque_number' => 'CHQ-SHARED-99',
            'release_cheque_date'   => '2026-12-16',
            'release_approved_at'   => now(),
            'submitted_at'          => now(),
            'created_by_user_id'    => $this->instituteUser->id,
        ]);
        $reqB = InstitutionImprestRequest::create([
            'institution_id'        => $this->institution->id,
            'financial_year_id'     => $this->financialYear->id,
            'vote_id'               => $this->vote->id,
            'financial_head_id'     => $this->head->id,
            'month'                 => 12,
            'requested_amount'      => 600000.00,
            'recommended_amount'    => 600000.00,
            'approved_amount'       => 600000.00,
            'description'           => 'Batch receipt B ' . uniqid(),
            'status'                => InstitutionImprestRequest::STATUS_RELEASED,
            'reference_no'          => 'IMP-BATCH-RCPT-B-' . uniqid(),
            'release_cheque_number' => 'CHQ-SHARED-99',
            'release_cheque_date'   => '2026-12-16',
            'release_approved_at'   => now(),
            'submitted_at'          => now(),
            'created_by_user_id'    => $this->instituteUser->id,
        ]);
        $this->createdRequestIds[] = $reqA->id;
        $this->createdRequestIds[] = $reqB->id;

        // Non-Institute Users cannot batch acknowledge receipts
        foreach ([$this->instituteAdmin, $this->treasuryUser, $this->treasuryAdmin] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->post(route('imprests.acknowledge-receipt-batch'), [
                    'selected_ids'        => [$reqA->id, $reqB->id],
                    'bulk_receipt_number' => 'RCPT-SHARED-2026',
                    'bulk_received_date'  => '2026-12-16',
                ])
                ->assertStatus(403);
        }

        // Institute User sees bulk receipt controls on Received Imprests page
        $this->actingAs($this->instituteUser)
            ->get(route('imprests.received'))
            ->assertStatus(200)
            ->assertSee('Default Receipt No:')
            ->assertSee('Default Received Date:')
            ->assertSee('Apply to Selected')
            ->assertSee('Receive Selected');

        // Batch acknowledge both imprests using the exact same Receipt Number and Received Date
        $sharedReceiptNo = 'RCPT-SHARED-' . uniqid();
        $res = $this->actingAs($this->instituteUser)
            ->post(route('imprests.acknowledge-receipt-batch'), [
                'selected_ids'        => [$reqA->id, $reqB->id],
                'bulk_receipt_number' => $sharedReceiptNo,
                'bulk_received_date'  => '2026-12-16',
                'entries'             => [
                    $reqA->id => ['receipt_number' => $sharedReceiptNo, 'received_date' => '2026-12-16'],
                    $reqB->id => ['receipt_number' => $sharedReceiptNo, 'received_date' => '2026-12-16'],
                ],
                'receipt_remarks'     => 'Combined bank deposit receipt',
            ]);

        $res->assertRedirect(route('imprests.received'));
        $res->assertSessionHas('success');

        $reqA->refresh();
        $reqB->refresh();

        $this->assertEquals(InstitutionImprestRequest::STATUS_ISSUED, $reqA->status);
        $this->assertEquals(InstitutionImprestRequest::STATUS_ISSUED, $reqB->status);
        $this->assertEquals($sharedReceiptNo, $reqA->receipt_number);
        $this->assertEquals($sharedReceiptNo, $reqB->receipt_number);
        $this->assertEquals('2026-12-16', $reqA->received_date->toDateString());
        $this->assertEquals('2026-12-16', $reqB->received_date->toDateString());

        // Filter Received Imprests by From Date & To Date
        $this->actingAs($this->instituteUser)
            ->get(route('imprests.received', ['from_date' => '2026-12-16', 'to_date' => '2026-12-16']))
            ->assertStatus(200)
            ->assertSee('FROM DATE')
            ->assertSee('TO DATE')
            ->assertSee($sharedReceiptNo);

        $this->actingAs($this->instituteUser)
            ->get(route('imprests.received', ['from_date' => '2026-12-17', 'to_date' => '2026-12-20']))
            ->assertStatus(200)
            ->assertDontSee($sharedReceiptNo);
    }

    public function test_voucher_page_renders_for_issued_imprest(): void
    {
        // Sample 1 from seeder is issued
        $issued = InstitutionImprestRequest::where('status', InstitutionImprestRequest::STATUS_ISSUED)->first();
        if ($issued) {
            $response = $this->actingAs($this->treasuryAdmin)->get(route('imprests.voucher', $issued));
            $response->assertStatus(200);
            $response->assertSee('Official Treasury Imprest Payment Order');
            $response->assertSee($issued->reference_no);
        }
    }
}
