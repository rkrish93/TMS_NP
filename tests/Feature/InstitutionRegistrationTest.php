<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Institution;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\DatabaseTransactions;

class InstitutionRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::first() ?? User::factory()->create();
    }

    protected function tearDown(): void
    {
        Institution::where('id', '>', 32)->where('head_no', '!=', '472')->delete();
        AuditLog::where('record_id', '>', 32)->where('table_name', 'institutions')->delete();
        parent::tearDown();
    }

    public function test_guest_is_redirected_from_institution_registration(): void
    {
        $response = $this->get(route('institutions.create'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_institution_registration_page(): void
    {
        $response = $this->actingAs($this->user)->get(route('institutions.create'));
        $response->assertStatus(200);
        $response->assertSee('New Institution Registration');
        $response->assertSee('Institution Full Name');
        $response->assertSee('Finance / Treasury Code');
        $response->assertSee('Physical / Postal Address');
        $response->assertSee('Official Email Address');
        $response->assertSee('Official Phone / Contact Number');
        $response->assertSee('Bank Name');
        $response->assertSee('Branch Name');
        $response->assertSee('Bank of Ceylon');
        $response->assertSee("People&#039;s Bank", false);
        $response->assertSee('Bank Account Name');
        $response->assertSee('Bank Account Number');
    }

    public function test_can_register_new_institution_with_all_required_fields(): void
    {
        $uniqueCode = 'TEST-INST-' . time();

        $payload = [
            'name'              => 'Provincial Department of Fishery - Northern Province',
            'head_no'           => $uniqueCode,
            'institution_type'  => 'provincial_department',
            'hod_designation'   => 'Provincial Director',
            'address'           => 'Beach Road, Gurunagar, Jaffna',
            'email'             => 'fishery.np@np.gov.lk',
            'phone_number'      => '+94 21 222 9988',
            'bank_name'         => 'Bank of Ceylon',
            'branch_name'       => 'Jaffna Main Branch',
            'bank_account_name' => 'Provincial Director - Fisheries NP',
            'account_number'    => '704987654321',
            'is_active'         => '1',
        ];

        $response = $this->actingAs($this->user)->post(route('institutions.store'), $payload);

        $institution = Institution::where('head_no', $uniqueCode)->first();
        $this->assertNotNull($institution);
        $this->assertEquals('Provincial Department of Fishery - Northern Province', $institution->name);
        $this->assertEquals($uniqueCode, $institution->head_no);
        $this->assertEquals($uniqueCode, $institution->vote_code);
        $this->assertEquals($uniqueCode, $institution->financial_head_no);
        $this->assertEquals('Provincial Director', $institution->hod_designation);
        $this->assertEquals('Beach Road, Gurunagar, Jaffna', $institution->address);
        $this->assertEquals('fishery.np@np.gov.lk', $institution->email);
        $this->assertEquals('+94 21 222 9988', $institution->phone_number);
        $this->assertEquals('Bank of Ceylon', $institution->bank_name);
        $this->assertEquals('Jaffna Main Branch', $institution->branch_name);
        $this->assertEquals('Provincial Director - Fisheries NP', $institution->bank_account_name);
        $this->assertEquals('704987654321', $institution->account_number);
        $this->assertTrue($institution->is_active);

        // Check redirect to show profile with success
        $response->assertRedirect(route('institutions.show', $institution));

        // Check AuditLog was generated
        $this->assertDatabaseHas('audit_logs', [
            'action'     => 'REGISTER_INSTITUTION',
            'table_name' => 'institutions',
            'record_id'  => $institution->id,
        ]);
    }

    public function test_institution_registration_validates_required_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('institutions.store'), []);

        $response->assertSessionHasErrors([
            'name',
            'vote_code',
            'address',
            'email',
            'phone_number',
            'bank_name',
            'bank_account_name',
            'account_number',
        ]);
    }

    public function test_institution_registration_rejects_duplicate_finance_code(): void
    {
        $existing = Institution::first();
        $this->assertNotNull($existing);

        $payload = [
            'name'              => 'Another Institution',
            'vote_code'         => $existing->vote_code,
            'address'           => 'Main Street, Jaffna',
            'email'             => 'duplicate@np.gov.lk',
            'phone_number'      => '+94 21 222 1111',
            'bank_name'         => 'Bank of Ceylon',
            'bank_account_name' => 'Director Account',
            'account_number'    => '704111222333',
        ];

        $response = $this->actingAs($this->user)->post(route('institutions.store'), $payload);
        $response->assertSessionHasErrors(['vote_code']);
    }

    public function test_institution_registration_validates_email_format(): void
    {
        $payload = [
            'name'              => 'Sample Office',
            'vote_code'         => 'SMPL-' . time(),
            'address'           => 'Main Street, Jaffna',
            'email'             => 'not-a-valid-email',
            'phone_number'      => '+94 21 222 1111',
            'bank_name'         => 'Bank of Ceylon',
            'bank_account_name' => 'Sample Account',
            'account_number'    => '704111222333',
        ];

        $response = $this->actingAs($this->user)->post(route('institutions.store'), $payload);
        $response->assertSessionHasErrors(['email']);
    }

    public function test_can_view_institution_index_and_search(): void
    {
        $institution = Institution::first();

        $response = $this->actingAs($this->user)->get(route('institutions.index'));
        $response->assertStatus(200);
        $response->assertSee('Provincial Institutions Directory');
        $response->assertSee($institution->name);

        // Search by Financial Head
        $searchResponse = $this->actingAs($this->user)->get(route('institutions.index', ['search' => $institution->vote_code]));
        $searchResponse->assertStatus(200);
        $searchResponse->assertSee($institution->name);
    }

    public function test_can_view_institution_profile(): void
    {
        $institution = Institution::first();

        $response = $this->actingAs($this->user)->get(route('institutions.show', $institution));
        $response->assertStatus(200);
        $response->assertSee($institution->name);
        $response->assertSee('Official Treasury Bank Account');
    }

    public function test_can_update_institution(): void
    {
        $institution = Institution::create([
            'name'              => 'Original Name',
            'head_no'           => 'ORIG-' . time(),
            'hod_designation'   => 'Assistant Director',
            'address'           => 'Original Address',
            'email'             => 'orig@np.gov.lk',
            'phone_number'      => '+94 21 222 0000',
            'bank_name'         => 'Bank of Ceylon',
            'bank_account_name' => 'Original Account',
            'account_number'    => '7040000001',
            'is_active'         => true,
        ]);

        $newHeadNo = 'UPD-' . time();
        $updatePayload = [
            'name'              => 'Updated Institution Name',
            'head_no'           => $newHeadNo,
            'hod_designation'   => 'Provincial Director',
            'address'           => 'Updated Address, Kilinochchi',
            'email'             => 'updated@np.gov.lk',
            'phone_number'      => '+94 21 228 1111',
            'bank_name'         => "People's Bank",
            'bank_account_name' => 'Updated Director Account',
            'account_number'    => '0869999999',
            'is_active'         => '1',
        ];

        $response = $this->actingAs($this->user)->put(route('institutions.update', $institution), $updatePayload);
        $response->assertRedirect(route('institutions.show', $institution));

        $institution->refresh();
        $this->assertEquals('Updated Institution Name', $institution->name);
        $this->assertEquals($newHeadNo, $institution->head_no);
        $this->assertEquals($newHeadNo, $institution->vote_code);
        $this->assertEquals('Provincial Director', $institution->hod_designation);
        $this->assertEquals("People's Bank", $institution->bank_name);
        $this->assertEquals('0869999999', $institution->account_number);
    }

    public function test_institution_index_displays_all_nine_required_fields(): void
    {
        $uniqueCode = 'TST-' . time();
        $institution = Institution::create([
            'name'              => 'Provincial Dept. of Test Fields Verification',
            'head_no'           => $uniqueCode,
            'hod_designation'   => 'Provincial Director',
            'institution_type'  => 'provincial_department',
            'address'           => '100 Temple Road, Nallur, Jaffna',
            'email'             => 'testfields.np@np.gov.lk',
            'phone_number'      => '+94 21 222 7777',
            'bank_name'         => 'Bank of Ceylon',
            'bank_account_name' => 'Provincial Director - Test Fields',
            'account_number'    => '704999888111',
            'is_active'         => true,
        ]);

        $response = $this->actingAs($this->user)->get(route('institutions.index', ['search' => 'Verification']));
        $response->assertStatus(200);

        // 1. Financial Head No
        $response->assertSee('Financial Head No');
        $response->assertSee($uniqueCode);

        // 2. Institution Name
        $response->assertSee('Institution Name');
        $response->assertSee('Provincial Dept. of Test Fields Verification');

        // 3. Institution Type
        $response->assertSee('Institution Type');
        $response->assertSee('Provincial Department');

        // 4. Postal Address
        $response->assertSee('Postal Address');
        $response->assertSee('100 Temple Road, Nallur, Jaffna');

        // 5. Email & Phone Number
        $response->assertSee('testfields.np@np.gov.lk');
        $response->assertSee('+94 21 222 7777');

        // 6. Bank Name
        $response->assertSee('Bank Name');
        $response->assertSee('Bank of Ceylon');

        // 7. Account Holder Name
        $response->assertSee('Account Holder Name');
        $response->assertSee('Provincial Director - Test Fields');

        // 8. Account Number
        $response->assertSee('Account Number');
        $response->assertSee('704999888111');
    }

    public function test_only_four_approved_institution_types_are_supported(): void
    {
        $types = Institution::institutionTypes();
        $this->assertCount(4, $types);
        $this->assertEquals([
            'provincial_ministry'   => 'Provincial Ministry',
            'provincial_department' => 'Provincial Department',
            'cs_cluster'            => 'CS Cluster',
            'governor_cluster'      => 'Governor cluster',
        ], $types);

        // Verify registration view displays exactly these 4 options
        $response = $this->actingAs($this->user)->get(route('institutions.create'));
        $response->assertStatus(200);
        $response->assertSee('Provincial Ministry');
        $response->assertSee('Provincial Department');
        $response->assertSee('CS Cluster');
        $response->assertSee('Governor cluster');

        // Test registering with cs_cluster
        $csPayload = [
            'name'              => 'CS Audit Division',
            'vote_code'         => 'CS-AUD-' . time(),
            'institution_type'  => 'cs_cluster',
            'address'           => 'Kaithady, Jaffna',
            'email'             => 'csaudit@np.gov.lk',
            'phone_number'      => '+94 21 222 8888',
            'bank_name'         => 'Bank of Ceylon',
            'branch_name'       => 'Kaithady Branch',
            'bank_account_name' => 'CS Audit Officer',
            'account_number'    => '704888999000',
        ];
        $postRes = $this->actingAs($this->user)->post(route('institutions.store'), $csPayload);
        $this->assertDatabaseHas('institutions', [
            'institution_type' => 'cs_cluster',
            'email'            => 'csaudit@np.gov.lk',
            'branch_name'      => 'Kaithady Branch',
        ]);
    }

    public function test_bank_name_only_allows_boc_and_peoples_bank(): void
    {
        $banks = Institution::bankList();
        $this->assertEquals(['Bank of Ceylon', "People's Bank"], $banks);

        // Submitting with unauthorized bank should fail validation
        $invalidPayload = [
            'name'              => 'Unauthorized Bank Office',
            'head_no'           => 'UBANK-' . time(),
            'institution_type'  => 'provincial_department',
            'address'           => 'Jaffna',
            'email'             => 'ubank@np.gov.lk',
            'phone_number'      => '+94 21 222 3333',
            'bank_name'         => 'Commercial Bank of Ceylon',
            'branch_name'       => 'Main Branch',
            'bank_account_name' => 'UBank Officer',
            'account_number'    => '1234567890',
        ];

        $response = $this->actingAs($this->user)->post(route('institutions.store'), $invalidPayload);
        $response->assertSessionHasErrors(['bank_name']);
    }

    public function test_institution_pagination_and_per_page_controls(): void
    {
        $response = $this->actingAs($this->user)->get(route('institutions.index'));
        $response->assertStatus(200);

        // Verify all institutions are paginated (default 10 per page => 4 pages)
        $paginator = $response->viewData('institutions');
        $this->assertGreaterThanOrEqual(32, $paginator->total());
        $this->assertEquals(10, $paginator->perPage());
        $this->assertEquals(4, $paginator->lastPage());
        $this->assertTrue($paginator->hasPages());

        // Verify pagination controls are visible
        $response->assertSee('Showing');
        $response->assertSee('of');
        $response->assertSee('institutions');

        // Verify page 2 navigation works
        $page2Res = $this->actingAs($this->user)->get(route('institutions.index', ['page' => 2]));
        $page2Res->assertStatus(200);
        $page2Paginator = $page2Res->viewData('institutions');
        $this->assertEquals(2, $page2Paginator->currentPage());
        $this->assertEquals(10, $page2Paginator->count());

        // Verify per_page parameter (e.g. 25 per page => 2 pages)
        $perPageRes = $this->actingAs($this->user)->get(route('institutions.index', ['per_page' => 25]));
        $perPageRes->assertStatus(200);
        $perPagePaginator = $perPageRes->viewData('institutions');
        $this->assertEquals(25, $perPagePaginator->count());
        $this->assertEquals(2, $perPagePaginator->lastPage());

        // Verify per_page=100 (All) shows all institutions on a single page
        $allRes = $this->actingAs($this->user)->get(route('institutions.index', ['per_page' => 100]));
        $allRes->assertStatus(200);
        $allPaginator = $allRes->viewData('institutions');
        $this->assertGreaterThanOrEqual(32, $allPaginator->count());
        $this->assertFalse($allPaginator->hasPages());
    }
}
