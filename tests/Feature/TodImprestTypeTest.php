<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\TodImprestType;
use App\Models\ImprestRequest;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;

class TodImprestTypeTest extends TestCase
{
    protected User $adminUser;
    protected array $createdTypeIds = [];
    protected array $createdRequestIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::where('email', 'admin@npc.gov.lk')->first() ?? User::factory()->create();
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdRequestIds)) {
            ImprestRequest::whereIn('id', $this->createdRequestIds)->delete();
        }

        if (!empty($this->createdTypeIds)) {
            TodImprestType::whereIn('id', $this->createdTypeIds)->delete();
        }

        parent::tearDown();
    }

    public function test_guest_is_redirected_from_tod_imprest_types(): void
    {
        $response = $this->get(route('tod-imprest-types.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_tod_imprest_types_index(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('tod-imprest-types.index'));
        $response->assertStatus(200);
        $response->assertSee('TOD Imprest Classification', false);
        $response->assertSee('Recurrent Imprest');
        $response->assertSee('Capital Imprest');
        $response->assertSee('Line Ministry Capital Imprest');
    }

    public function test_authenticated_user_can_view_create_form(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('tod-imprest-types.create'));
        $response->assertStatus(200);
        $response->assertSee('Create TOD Imprest Type / Sub-Type');
    }

    public function test_can_create_new_main_type(): void
    {
        $payload = [
            'name'        => 'Special Grant Imprest Test',
            'code'        => 'TEST-MAIN-GRT',
            'category'    => 'other',
            'description' => 'Special Grant for Provincial Pilot Projects',
            'sort_order'  => 50,
            'is_active'   => '1',
            'parent_id'   => '',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('tod-imprest-types.store'), $payload);
        $response->assertRedirect(route('tod-imprest-types.index'));
        $response->assertSessionHas('success');

        $type = TodImprestType::where('code', 'TEST-MAIN-GRT')->first();
        $this->assertNotNull($type);
        $this->createdTypeIds[] = $type->id;

        $this->assertEquals('Special Grant Imprest Test', $type->name);
        $this->assertNull($type->parent_id);
        $this->assertTrue($type->isMainType());
    }

    public function test_can_create_sub_type_under_existing_main_type(): void
    {
        $recurrent = TodImprestType::where('code', 'RECURRENT')->first();
        $this->assertNotNull($recurrent, 'Recurrent type should be seeded.');

        $payload = [
            'parent_id'   => $recurrent->id,
            'name'        => 'Emergency Disaster Relief Imprest',
            'code'        => 'TEST-REC-RELIEF',
            'category'    => 'recurrent',
            'description' => 'Immediate flood and disaster relief allowances',
            'sort_order'  => 99,
            'is_active'   => '1',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('tod-imprest-types.store'), $payload);
        $response->assertRedirect(route('tod-imprest-types.index'));

        $subType = TodImprestType::where('code', 'TEST-REC-RELIEF')->first();
        $this->assertNotNull($subType);
        $this->createdTypeIds[] = $subType->id;

        $this->assertEquals($recurrent->id, $subType->parent_id);
        $this->assertTrue($subType->isSubType());
    }

    public function test_can_update_existing_type(): void
    {
        $type = TodImprestType::create([
            'name'       => 'Temporary Test Type',
            'code'       => 'TEST-TMP-01',
            'category'   => 'capital',
            'is_active'  => true,
            'sort_order' => 10,
        ]);
        $this->createdTypeIds[] = $type->id;

        $payload = [
            'name'        => 'Updated Test Type Name',
            'code'        => 'TEST-TMP-01',
            'category'    => 'capital',
            'description' => 'Updated Description',
            'sort_order'  => 12,
            'is_active'   => '1',
        ];

        $response = $this->actingAs($this->adminUser)->put(route('tod-imprest-types.update', $type), $payload);
        $response->assertRedirect(route('tod-imprest-types.index'));

        $type->refresh();
        $this->assertEquals('Updated Test Type Name', $type->name);
        $this->assertEquals('Updated Description', $type->description);
    }

    public function test_api_sub_types_endpoint_returns_json_children(): void
    {
        $recurrent = TodImprestType::where('code', 'RECURRENT')->first();
        $this->assertNotNull($recurrent);

        $response = $this->actingAs($this->adminUser)
            ->getJson(route('tod-imprest-types.api.sub-types', $recurrent->id));

        $response->assertStatus(200);
        $json = $response->json();
        $this->assertIsArray($json);
        $this->assertNotEmpty($json);

        $names = array_column($json, 'name');
        $this->assertContains('Teachers Salary Imprest', $names);
    }

    public function test_tod_requisition_can_be_stored_with_type_and_sub_type(): void
    {
        $fy = FinancialYear::where('year', 2026)->first() ?? FinancialYear::first();
        $vote = Vote::first();
        $head = FinancialHead::first();

        $mainType = TodImprestType::where('code', 'RECURRENT')->first();
        $subType = TodImprestType::where('code', 'REC_TEACHER_SAL')->first();

        $payload = [
            'financial_year_id'   => $fy->id,
            'imprest_type_id'     => $mainType->id,
            'imprest_sub_type_id' => $subType->id,
            'vote_id'             => $vote->id,
            'financial_head_id'   => $head->id,
            'month'               => 4,
            'requested_amount'    => 75000000.00,
            'submitted_at'        => '2026-04-01',
            'description'         => 'Monthly recurrent grant for teachers salaries under Recurrent/Teachers Salary',
        ];

        $response = $this->actingAs($this->adminUser)->post(route('tod-imprests.store'), $payload);
        $response->assertSessionHas('success');

        $imprest = ImprestRequest::where('description', 'like', '%Monthly recurrent grant for teachers salaries%')->first();
        $this->assertNotNull($imprest);
        $this->createdRequestIds[] = $imprest->id;

        $this->assertEquals($mainType->id, $imprest->imprest_type_id);
        $this->assertEquals($subType->id, $imprest->imprest_sub_type_id);

        // Also check show view displays the types
        $showResponse = $this->actingAs($this->adminUser)->get(route('tod-imprests.show', $imprest));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Recurrent Imprest');
        $showResponse->assertSee('Teachers Salary Imprest');
    }
}
