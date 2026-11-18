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
        Institution::where('id', '>', 32)->delete();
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
        $response->assertSee('Bank Account Name');
        $response->assertSee('Bank Account Number');
    }

    public function test_can_register_new_institution_with_all_required_fields(): void
    {
        $uniqueCode = 'TEST-INST-' . time();

        $payload = [
            'name'              => 'Provincial Department of Fishery - Northern Province',
            'finance_code'      => $uniqueCode,
            'address'           => 'Beach Road, Gurunagar, Jaffna',
            'email'             => 'fishery.np@np.gov.lk',
            'phone_number'      => '+94 21 222 9988',
            'bank_name'         => 'Bank of Ceylon',
            'bank_account_name' => 'Provincial Director - Fisheries NP',
            'account_number'    => '704987654321',
            'is_active'         => '1',
        ];

        $response = $this->actingAs($this->user)->post(route('institutions.store'), $payload);

        $institution = Institution::where('finance_code', $uniqueCode)->first();
        $this->assertNotNull($institution);
        $this->assertEquals('Provincial Department of Fishery - Northern Province', $institution->name);
        $this->assertEquals($uniqueCode, $institution->code);
        $this->assertEquals('Beach Road, Gurunagar, Jaffna', $institution->address);
        $this->assertEquals('fishery.np@np.gov.lk', $institution->email);
        $this->assertEquals('+94 21 222 9988', $institution->phone_number);
        $this->assertEquals('Bank of Ceylon', $institution->bank_name);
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
            'finance_code',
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
            'finance_code'      => $existing->finance_code ?: $existing->code,
            'address'           => 'Main Street, Jaffna',
            'email'             => 'duplicate@np.gov.lk',
            'phone_number'      => '+94 21 222 1111',
            'bank_name'         => 'Bank of Ceylon',
            'bank_account_name' => 'Director Account',
            'account_number'    => '704111222333',
        ];

        $response = $this->actingAs($this->user)->post(route('institutions.store'), $payload);
        $response->assertSessionHasErrors(['finance_code']);
    }

    public function test_institution_registration_validates_email_format(): void
    {
        $payload = [
            'name'              => 'Sample Office',
            'finance_code'      => 'SMPL-' . time(),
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
        $searchResponse = $this->actingAs($this->user)->get(route('institutions.index', ['search' => $institution->code]));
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
            'code'              => 'ORIG-' . time(),
            'finance_code'      => 'ORIG-' . time(),
            'address'           => 'Original Address',
            'email'             => 'orig@np.gov.lk',
            'phone_number'      => '+94 21 222 0000',
            'bank_name'         => 'Bank of Ceylon',
            'bank_account_name' => 'Original Account',
            'account_number'    => '7040000001',
            'is_active'         => true,
        ]);

        $newFinanceCode = 'UPD-' . time();
        $updatePayload = [
            'name'              => 'Updated Institution Name',
            'finance_code'      => $newFinanceCode,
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
        $this->assertEquals($newFinanceCode, $institution->finance_code);
        $this->assertEquals("People's Bank", $institution->bank_name);
        $this->assertEquals('0869999999', $institution->account_number);
    }
}
