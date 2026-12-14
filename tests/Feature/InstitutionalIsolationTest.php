<?php

namespace Tests\Feature;

use App\Models\AllocationDistribution;
use App\Models\FinancialHead;
use App\Models\FinancialYear;
use App\Models\Institution;
use App\Models\InstitutionImprestRequest;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InstitutionalIsolationTest extends TestCase
{
    use DatabaseTransactions;
    protected User $superAdmin;
    protected User $healthUser;
    protected User $healthAdmin;
    protected User $doeUser;
    protected Institution $healthInst;
    protected Institution $doeInst;
    protected FinancialYear $activeYear;
    protected Vote $vote;
    protected FinancialHead $head;
    protected InstitutionImprestRequest $doeImprest;
    protected AllocationDistribution $doeDistribution;

    protected function setUp(): void
    {
        parent::setUp();

        // Institutions
        $this->healthInst = Institution::where('head_no', '450')
            ->orWhere('name', 'like', '%Health%')
            ->first() ?? Institution::first();

        $this->doeInst = Institution::where('head_no', '460')
            ->orWhere('name', 'like', '%Education%')
            ->first() ?? Institution::skip(1)->first();

        // Financial context
        $this->activeYear = FinancialYear::where('is_active', true)->first() ?? FinancialYear::first();
        $this->vote = Vote::where('is_active', true)->first() ?? Vote::first();
        $this->head = FinancialHead::where('is_active', true)->first() ?? FinancialHead::first();

        // Super Admin (Central Treasury)
        $this->superAdmin = User::firstOrCreate(
            ['email' => 'admin@npc.gov.lk'],
            [
                'name'          => 'Super Administrator',
                'nic'           => '198011112222',
                'mobile_number' => '+94 77 111 2222',
                'user_level'    => 'npc_treasury',
                'password'      => Hash::make('password123'),
                'is_active'     => true,
            ]
        );
        $this->superAdmin->syncRoles(['Super Admin']);

        // Health Institution User (Restricted to healthInst)
        $this->healthUser = User::firstOrCreate(
            ['email' => 'health.officer@test.npc.gov.lk'],
            [
                'name'           => 'Health Officer',
                'nic'            => '199011112233',
                'mobile_number'  => '+94 77 999 1111',
                'user_level'     => 'provincial_institution',
                'institution_id' => $this->healthInst->id,
                'password'       => Hash::make('password123'),
                'is_active'      => true,
            ]
        );
        $this->healthUser->syncRoles(['Institution User']);

        // Health Institution Admin (Restricted to healthInst)
        $this->healthAdmin = User::firstOrCreate(
            ['email' => 'health.admin@test.npc.gov.lk'],
            [
                'name'           => 'Health Admin',
                'nic'            => '199011112244',
                'mobile_number'  => '+94 77 999 2222',
                'user_level'     => 'provincial_institution',
                'institution_id' => $this->healthInst->id,
                'password'       => Hash::make('password123'),
                'is_active'      => true,
            ]
        );
        $this->healthAdmin->syncRoles(['Institution Admin']);

        // DOE User (Belongs to doeInst)
        $this->doeUser = User::firstOrCreate(
            ['email' => 'doe.officer@test.npc.gov.lk'],
            [
                'name'           => 'DOE Officer',
                'nic'            => '199011112255',
                'mobile_number'  => '+94 77 999 3333',
                'user_level'     => 'provincial_institution',
                'institution_id' => $this->doeInst->id,
                'password'       => Hash::make('password123'),
                'is_active'      => true,
            ]
        );
        $this->doeUser->syncRoles(['Institution User']);

        // A record belonging to DOE
        $this->doeImprest = InstitutionImprestRequest::firstOrCreate(
            [
                'reference_no' => 'IMP-TEST-DOE-' . $this->doeInst->id,
            ],
            [
                'institution_id'     => $this->doeInst->id,
                'financial_year_id'  => $this->activeYear->id,
                'vote_id'            => $this->vote->id,
                'financial_head_id'  => $this->head->id,
                'month'              => (int) now()->format('m'),
                'requested_amount'   => 500000,
                'status'             => 'submitted',
                'applicant_name'     => 'DOE Applicant',
                'applicant_designation' => 'Accountant',
                'purpose'            => 'DOE monthly operations',
                'requested_at'       => now(),
                'submitted_at'       => now(),
                'created_by'         => $this->doeUser->id,
            ]
        );

        $this->doeDistribution = AllocationDistribution::firstOrCreate(
            [
                'reference_no' => 'DIST-TEST-DOE-' . $this->doeInst->id,
            ],
            [
                'institution_id'       => $this->doeInst->id,
                'financial_year_id'    => $this->activeYear->id,
                'vote_id'              => $this->vote->id,
                'financial_head_id'    => $this->head->id,
                'source_type'          => 'budget',
                'source_allocation_id' => 1,
                'amount'               => 1000000,
                'status'               => 'approved',
                'distributed_at'       => now(),
                'created_by_user_id'   => $this->superAdmin->id,
            ]
        );
    }

    /**
     * Test an institution user cannot view another institution's imprest request.
     */
    public function test_institution_user_cannot_view_another_institutions_imprest(): void
    {
        $response = $this->actingAs($this->healthUser)->get(route('imprests.show', $this->doeImprest));
        $response->assertStatus(403);
    }

    /**
     * Test an institution user cannot create imprest request for another institution.
     */
    public function test_institution_user_cannot_create_imprest_for_another_institution(): void
    {
        $payload = [
            'institution_id'    => $this->doeInst->id,
            'financial_year_id' => $this->activeYear->id,
            'vote_id'           => $this->vote->id,
            'financial_head_id' => $this->head->id,
            'month'             => 3,
            'requested_amount'  => 300000,
            'applicant_name'    => 'Forged Applicant',
            'applicant_designation' => 'Subject Officer',
            'purpose'           => 'Unauthorized attempt',
            'requested_at'      => now()->format('Y-m-d'),
        ];

        $response = $this->actingAs($this->healthUser)->post(route('imprests.store'), $payload);
        $response->assertStatus(403);
    }

    /**
     * Test an institution admin cannot certify another institution's imprest request.
     */
    public function test_institution_admin_cannot_certify_another_institutions_imprest(): void
    {
        $response = $this->actingAs($this->healthAdmin)->post(
            route('imprests.certify', $this->doeImprest),
            ['certifier_remarks' => 'Unauthorized certification attempt']
        );
        $response->assertStatus(403);
    }

    /**
     * Test an institution user cannot verify fund availability.
     */
    public function test_institution_user_cannot_verify_availability(): void
    {
        $this->doeImprest->update(['status' => 'certified']);

        $response = $this->actingAs($this->healthUser)->post(
            route('imprests.verify', $this->doeImprest),
            [
                'recommended_amount' => 450000,
                'verifier_remarks'   => 'Unauthorized verification attempt',
            ]
        );
        $response->assertStatus(403);
    }

    /**
     * Test an institution user cannot issue imprest disbursement.
     */
    public function test_institution_user_cannot_issue_imprest(): void
    {
        $this->doeImprest->update(['status' => 'verified']);

        $response = $this->actingAs($this->healthUser)->post(
            route('imprests.issue', $this->doeImprest),
            [
                'released_amount'   => 450000,
                'payment_method'    => 'Cheque',
                'bank_name'         => 'Bank of Ceylon',
                'account_number'    => '1234567890',
                'released_at'       => now()->format('Y-m-d'),
            ]
        );
        $response->assertStatus(403);
    }

    /**
     * Test an institution user cannot reject another institution's imprest.
     */
    public function test_institution_user_cannot_reject_another_institutions_imprest(): void
    {
        $this->doeImprest->update(['status' => 'submitted']);

        $response = $this->actingAs($this->healthUser)->post(
            route('imprests.reject', $this->doeImprest),
            ['rejection_reason' => 'Unauthorized cross-institution rejection attempt']
        );
        $response->assertStatus(403);
    }

    /**
     * Test an institution user cannot view another institution's official voucher.
     */
    public function test_institution_user_cannot_view_another_institutions_voucher(): void
    {
        $this->doeImprest->update(['status' => 'issued']);

        $response = $this->actingAs($this->healthUser)->get(route('imprests.voucher', $this->doeImprest));
        $response->assertStatus(403);
    }

    /**
     * Test an institution user cannot view another institution's profile.
     */
    public function test_institution_user_cannot_view_another_institutions_profile(): void
    {
        $response = $this->actingAs($this->healthUser)->get(route('institutions.show', $this->doeInst));
        $response->assertStatus(403);
    }

    /**
     * Test an institution user cannot edit another institution's profile.
     */
    public function test_institution_user_cannot_edit_another_institutions_profile(): void
    {
        $response = $this->actingAs($this->healthUser)->get(route('institutions.edit', $this->doeInst));
        $response->assertStatus(403);

        $responseUpdate = $this->actingAs($this->healthUser)->put(
            route('institutions.update', $this->doeInst),
            [
                'name'              => 'Tampered Name',
                'head_no'           => '999',
                'institution_type'  => 'provincial_department',
                'address'           => 'Tampered Address',
                'email'             => 'tampered@npc.gov.lk',
                'phone_number'      => '+94 21 000 0000',
                'bank_name'         => 'Bank of Ceylon',
                'bank_account_name' => 'Tampered Account',
                'account_number'    => '1111222233',
            ]
        );
        $responseUpdate->assertStatus(403);
    }

    /**
     * Test an institution user cannot register new institutions.
     */
    public function test_institution_user_cannot_register_institutions(): void
    {
        $response = $this->actingAs($this->healthUser)->get(route('institutions.create'));
        $response->assertStatus(403);

        $responseStore = $this->actingAs($this->healthUser)->post(
            route('institutions.store'),
            [
                'name'              => 'Fake Dept',
                'head_no'           => '888',
                'institution_type'  => 'provincial_department',
                'address'           => 'Fake Road',
                'email'             => 'fake@npc.gov.lk',
                'phone_number'      => '+94 21 111 2222',
                'bank_name'         => 'Bank of Ceylon',
                'bank_account_name' => 'Fake Account',
                'account_number'    => '9999888877',
            ]
        );
        $responseStore->assertStatus(403);
    }

    /**
     * Test an institution user cannot view another institution's allocation distribution.
     */
    public function test_institution_user_cannot_view_another_institutions_distribution(): void
    {
        $response = $this->actingAs($this->healthUser)->get(
            route('allocation-distributions.show', $this->doeDistribution)
        );
        $response->assertStatus(403);
    }

    /**
     * Test an institution user cannot create, edit, approve, or delete allocation distributions.
     */
    public function test_institution_user_cannot_manage_allocation_distributions(): void
    {
        $responseCreate = $this->actingAs($this->healthUser)->get(route('allocation-distributions.create'));
        $responseCreate->assertStatus(403);

        $responseEdit = $this->actingAs($this->healthUser)->get(
            route('allocation-distributions.edit', $this->doeDistribution)
        );
        $responseEdit->assertStatus(403);

        $responseApprove = $this->actingAs($this->healthUser)->post(
            route('allocation-distributions.approve', $this->doeDistribution)
        );
        $responseApprove->assertStatus(403);
    }

    /**
     * Test an institution user cannot manage Central TOD Imprests.
     */
    public function test_institution_user_cannot_manage_tod_imprests(): void
    {
        $responseCreate = $this->actingAs($this->healthUser)->get(route('tod-imprests.create'));
        $responseCreate->assertStatus(403);

        $responseStore = $this->actingAs($this->healthUser)->post(route('tod-imprests.store'), [
            'financial_year_id' => $this->activeYear->id,
            'vote_id'           => $this->vote->id,
            'financial_head_id' => $this->head->id,
            'requested_amount'  => 1000000,
            'month'             => 1,
            'purpose'           => 'Fake TOD',
        ]);
        $responseStore->assertStatus(403);
    }

    /**
     * Test Central Treasury user has full authorized access to view all records.
     */
    public function test_central_treasury_user_can_view_all_records(): void
    {
        $resImprest = $this->actingAs($this->superAdmin)->get(route('imprests.show', $this->doeImprest));
        $resImprest->assertStatus(200);

        $resInst = $this->actingAs($this->superAdmin)->get(route('institutions.show', $this->doeInst));
        $resInst->assertStatus(200);

        $resDist = $this->actingAs($this->superAdmin)->get(
            route('allocation-distributions.show', $this->doeDistribution)
        );
        $resDist->assertStatus(200);
    }
}
