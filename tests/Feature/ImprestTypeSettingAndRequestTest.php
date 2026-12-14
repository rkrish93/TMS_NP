<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Institution;
use App\Models\FinancialYear;
use App\Models\SubProject;
use App\Models\ImprestTypeSetting;
use App\Models\InstitutionImprestRequest;
use App\Models\InstitutionImprestRequestItem;

class ImprestTypeSettingAndRequestTest extends TestCase
{
    protected User $adminUser;
    protected User $instUser;
    protected Institution $institution;
    protected FinancialYear $fy;

    protected array $createdSettingIds = [];
    protected array $createdRequestIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::role('Super Admin')->first()
            ?? User::where('user_level', 'npc_treasury')->first()
            ?? User::first();
        $this->instUser = User::role('Institution User')->whereNotNull('institution_id')->first()
            ?? User::where('user_level', 'provincial_institution')->whereNotNull('institution_id')->first()
            ?? $this->adminUser;
        $this->institution = Institution::find($this->instUser->institution_id) ?? Institution::whereNotNull('head_no')->first();
        $this->fy = FinancialYear::where('year', 2026)->first() ?? FinancialYear::first();
    }

    protected function tearDown(): void
    {
        if (!empty($this->createdRequestIds)) {
            InstitutionImprestRequestItem::whereIn('institution_imprest_request_id', $this->createdRequestIds)->delete();
            InstitutionImprestRequest::whereIn('id', $this->createdRequestIds)->delete();
        }
        if (!empty($this->createdSettingIds)) {
            ImprestTypeSetting::whereIn('id', $this->createdSettingIds)->delete();
        }
        parent::tearDown();
    }

    public function test_sidebar_has_tod_management_imprest_management_and_settings(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('imprests.index'));
        $response->assertStatus(200);
        $response->assertSee('TOD Management');
        $response->assertSee('Received Imprest from TOD');
        $response->assertSee('TOD Imprest Types');
        $response->assertSee('Imprest Management');
        $response->assertSee('Institution Imprests');
        $response->assertSee('Request Imprest');
        $response->assertSee('Settings');
        $response->assertSee('Imprest Types');
    }

    public function test_can_configure_recurrent_capital_and_line_ministry_imprest_types_in_settings(): void
    {
        $subProj1 = SubProject::where('code', '1')->orWhere('code', '001')->first() ?? SubProject::first();
        $subProj2 = SubProject::where('id', '!=', $subProj1->id)->first() ?? $subProj1;

        // 1. Store Recurrent with Sub-Project + Multiple Object Codes (1001, 1002, 1003) + Common Name
        $peName = 'PE - Personal Emoluments ' . uniqid();
        $recResp = $this->actingAs($this->adminUser)->post(route('settings.imprest-types.store'), [
            'category'       => 'recurrent',
            'sub_project_id' => $subProj1->id,
            'object_codes'   => ['1001', '1002', '1003'],
            'name'           => $peName,
        ]);
        $recResp->assertRedirect(route('settings.imprest-types.index', ['category' => 'recurrent']));
        $recSetting = ImprestTypeSetting::where('category', 'recurrent')->where('name', $peName)->first();
        $this->assertNotNull($recSetting);
        $this->assertEquals(['1001', '1002', '1003'], $recSetting->object_codes_list);
        $this->assertEquals($peName, $recSetting->dropdown_label);
        $this->createdSettingIds[] = $recSetting->id;

        // 2. Store Capital with Sub-Project
        $capName = 'Test Capital SubProj ' . uniqid();
        $existingCap = ImprestTypeSetting::where('category', 'capital')->where('sub_project_id', $subProj2->id)->first();
        if (!$existingCap) {
            $capResp = $this->actingAs($this->adminUser)->post(route('settings.imprest-types.store'), [
                'category'       => 'capital',
                'sub_project_id' => $subProj2->id,
                'name'           => $capName,
            ]);
            $capResp->assertRedirect(route('settings.imprest-types.index', ['category' => 'capital']));
            $capSetting = ImprestTypeSetting::where('name', $capName)->first();
            $this->assertNotNull($capSetting);
            $this->assertNull($capSetting->object_code);
            $this->createdSettingIds[] = $capSetting->id;
        }

        // 3. Store Line Ministry with Sub-Project (just like Capital)
        $subProj3 = SubProject::whereNotIn('id', [$subProj1->id, $subProj2->id])->first() ?? $subProj2;
        $lmName = 'Line Ministry SubProj ' . uniqid();
        $existingLm = ImprestTypeSetting::where('category', 'line_ministry')->where('sub_project_id', $subProj3->id)->first();
        if (!$existingLm) {
            $lmResp = $this->actingAs($this->adminUser)->post(route('settings.imprest-types.store'), [
                'category'       => 'line_ministry',
                'sub_project_id' => $subProj3->id,
                'name'           => $lmName,
            ]);
            $lmResp->assertRedirect(route('settings.imprest-types.index', ['category' => 'line_ministry']));
            $lmSetting = ImprestTypeSetting::where('name', $lmName)->first();
            $this->assertNotNull($lmSetting);
            $this->assertEquals($subProj3->id, $lmSetting->sub_project_id);
            $this->assertNull($lmSetting->object_code);
            $this->createdSettingIds[] = $lmSetting->id;
        }
    }

    public function test_request_imprest_page_renders_three_types_plus_button_and_summary_modal(): void
    {
        $response = $this->actingAs($this->instUser)->get(route('imprests.create'));
        $response->assertStatus(200);
        $response->assertSee('Imprest Request Type');
        $response->assertSee('Recurrent');
        $response->assertSee('Capital');
        // Institution without Line Ministry allocation must NOT see Line Ministry in Request Type dropdown
        $response->assertDontSee('value="line_ministry"', false);
        $response->assertSee('Add Another Item');
        $response->assertSee('Submit for Certification');
        $response->assertSee('imprestSummaryModal');
        $response->assertSee('Confirm &amp; Submit for Certification', false);
    }

    public function test_item_availability_api_and_multi_item_submission_with_remarks(): void
    {
        $subProj = SubProject::where('code', '1')->orWhere('code', '001')->first() ?? SubProject::first();

        $s1 = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1001, 1002, 1003',
            'object_codes'   => ['1001', '1002', '1003'],
            'name'           => 'PE - Personal Emoluments ' . uniqid(),
            'is_active'      => true,
        ]);
        $sSingle1001 = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1001',
            'object_codes'   => ['1001'],
            'name'           => 'Single 1001 ' . uniqid(),
            'is_active'      => true,
        ]);
        $s2 = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1101, 1201',
            'object_codes'   => ['1101', '1201'],
            'name'           => 'ORE - Other Recurrent ' . uniqid(),
            'is_active'      => true,
        ]);
        $this->createdSettingIds[] = $s1->id;
        $this->createdSettingIds[] = $sSingle1001->id;
        $this->createdSettingIds[] = $s2->id;

        // 1. Check live AJAX item availability endpoint sums ALL selected object codes (1001+1002+1003 >= 1001 alone)
        $apiResp = $this->actingAs($this->instUser)->getJson(route('imprests.api.item-availability', [
            'institution_id'          => $this->institution->id,
            'financial_year_id'       => $this->fy->id,
            'imprest_type_setting_id' => $s1->id,
        ]));
        $apiResp->assertStatus(200);
        $apiResp->assertJsonStructure(['total_allocated', 'total_used', 'available_balance', 'formatted_available']);

        $apiSingleResp = $this->actingAs($this->instUser)->getJson(route('imprests.api.item-availability', [
            'institution_id'          => $this->institution->id,
            'financial_year_id'       => $this->fy->id,
            'imprest_type_setting_id' => $sSingle1001->id,
        ]));
        $apiSingleResp->assertStatus(200);
        $this->assertGreaterThanOrEqual(
            (float) $apiSingleResp->json('available_balance'),
            (float) $apiResp->json('available_balance')
        );

        // 2. Submit multi-item Recurrent Imprest Request
        $storeResp = $this->actingAs($this->instUser)->post(route('imprests.store'), [
            'institution_id'    => $this->institution->id,
            'financial_year_id' => $this->fy->id,
            'month'             => 10,
            'request_type'      => 'recurrent',
            'items'             => [
                [
                    'imprest_type_setting_id' => $s1->id,
                    'requested_amount'        => 1200000.00,
                    'remarks'                 => 'October staff salaries',
                ],
                [
                    'imprest_type_setting_id' => $s2->id,
                    'requested_amount'        => 300000.00,
                    'remarks'                 => 'October overtime allowances',
                ],
            ],
        ]);

        $storeResp->assertSessionHas('success');

        $created = InstitutionImprestRequest::with('items')
            ->where('institution_id', $this->institution->id)
            ->where('request_type', 'recurrent')
            ->orderBy('id', 'desc')
            ->first();

        $this->assertNotNull($created);
        $this->createdRequestIds[] = $created->id;

        $this->assertEquals(1500000.00, (float) $created->requested_amount);
        $this->assertCount(2, $created->items);
        $this->assertEquals('October staff salaries', $created->items[0]->remarks);
        $this->assertEquals('October overtime allowances', $created->items[1]->remarks);

        // 3. Verify show view renders items cleanly
        $showResp = $this->actingAs($this->instUser)->get(route('imprests.show', $created));
        $showResp->assertStatus(200);
        $showResp->assertSee('Requested Imprest Items (Recurrent)');
        $showResp->assertSee('October staff salaries');
        $showResp->assertSee('1,500,000.00');
    }

    public function test_line_ministry_request_stores_and_displays_without_vote(): void
    {
        $lm = ImprestTypeSetting::create([
            'category'  => 'line_ministry',
            'name'      => 'National Hospital Equipment Grant ' . uniqid(),
            'is_active' => true,
        ]);
        $this->createdSettingIds[] = $lm->id;

        $storeResp = $this->actingAs($this->instUser)->post(route('imprests.store'), [
            'institution_id'    => $this->institution->id,
            'financial_year_id' => $this->fy->id,
            'month'             => 11,
            'request_type'      => 'line_ministry',
            'items'             => [
                [
                    'imprest_type_setting_id' => $lm->id,
                    'requested_amount'        => 850000.00,
                    'remarks'                 => 'Direct Line Ministry release',
                ],
            ],
        ]);

        $storeResp->assertSessionHas('success');

        $created = InstitutionImprestRequest::with('items')
            ->where('institution_id', $this->institution->id)
            ->where('request_type', 'line_ministry')
            ->orderBy('id', 'desc')
            ->first();

        $this->assertNotNull($created);
        $this->createdRequestIds[] = $created->id;
        $this->assertEquals(850000.00, (float) $created->requested_amount);

        $showResp = $this->actingAs($this->instUser)->get(route('imprests.show', $created));
        $showResp->assertStatus(200);
        $showResp->assertSee('Line Ministry');
        $showResp->assertSee('Direct Line Ministry release');
    }

    public function test_financial_year_is_locked_to_active_year_on_request_imprest(): void
    {
        $activeFy = FinancialYear::where('is_active', true)->first();
        $otherFy  = FinancialYear::where('id', '!=', $activeFy->id)->first();
        $this->assertNotNull($activeFy);

        // Create view locks financial year (no editable select for financial_year_id)
        $resp = $this->actingAs($this->instUser)->get(route('imprests.create'));
        $resp->assertStatus(200);
        $resp->assertSee('FY ' . $activeFy->year . ' (Active)');
        $resp->assertDontSee('<select name="financial_year_id"', false);

        // Even if a user tampers with financial_year_id in POST payload, server enforces Active FY
        if ($otherFy) {
            $lm = ImprestTypeSetting::create([
                'category'  => 'line_ministry',
                'name'      => 'Locked FY Check ' . uniqid(),
                'is_active' => true,
            ]);
            $this->createdSettingIds[] = $lm->id;

            $this->actingAs($this->instUser)->post(route('imprests.store'), [
                'institution_id'    => $this->institution->id,
                'financial_year_id' => $otherFy->id, // tampered
                'month'             => 12,
                'request_type'      => 'line_ministry',
                'items'             => [
                    [
                        'imprest_type_setting_id' => $lm->id,
                        'requested_amount'        => 100000.00,
                        'remarks'                 => 'Testing active FY lock',
                    ],
                ],
            ]);

            $created = InstitutionImprestRequest::where('institution_id', $this->institution->id)
                ->orderBy('id', 'desc')
                ->first();
            $this->assertNotNull($created);
            $this->createdRequestIds[] = $created->id;
            $this->assertEquals($activeFy->id, $created->financial_year_id);
        }
    }

    public function test_sidebar_menus_are_strictly_controlled_by_permissions(): void
    {
        // Institution Officer should NOT see TOD Management or Settings -> Imprest Types
        $instResp = $this->actingAs($this->instUser)->get(route('imprests.index'));
        $instResp->assertStatus(200);
        $instResp->assertSee('Institution Imprests');
        $instResp->assertSee('Request Imprest');
        $instResp->assertDontSee('TOD Management');
        $instResp->assertDontSee('Received Imprest from TOD');
        $instResp->assertDontSee('TOD Imprest Types');

        // Direct access to Settings -> Imprest Types is 403 for Institution Officer
        $this->actingAs($this->instUser)
            ->get(route('settings.imprest-types.index'))
            ->assertStatus(403);

        // Super Admin sees all menu permissions in Roles & Permissions matrix
        $matrixResp = $this->actingAs($this->adminUser)->get(route('roles-permissions.index'));
        $matrixResp->assertStatus(200);
        $matrixResp->assertSee('view-tod-imprests');
        $matrixResp->assertSee('manage-tod-imprest-types');
        $matrixResp->assertSee('manage-imprest-type-settings');
        $matrixResp->assertSee('view-budget-votes');
        $matrixResp->assertSee('view-institutions');
    }

    public function test_imprests_index_filters_by_sub_project_category_and_date_range(): void
    {
        $subProjects = SubProject::where('is_active', true)->orderBy('id')->take(2)->get();
        $sp1 = $subProjects->get(0);
        $sp2 = $subProjects->get(1) ?? $sp1;

        $setting1 = ImprestTypeSetting::create([
            'category'        => 'capital',
            'sub_project_id'  => $sp1->id,
            'name'            => 'Filter Test SubProj 1 ' . time(),
            'is_active'       => true,
        ]);
        $this->createdSettingIds[] = $setting1->id;

        $req1 = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'capital',
            'month'              => 5,
            'requested_amount'   => 125000,
            'description'        => 'SubProj Filter Match Req',
            'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-FILT-' . time() . '-1',
            'submitted_at'       => '2026-05-15',
        ]);
        $this->createdRequestIds[] = $req1->id;

        InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $req1->id,
            'imprest_type_setting_id'        => $setting1->id,
            'request_type'                   => 'capital',
            'sub_project_id'                 => $sp1->id,
            'item_name'                      => $setting1->name,
            'requested_amount'               => 125000,
        ]);

        // Index renders Sub-Project category and From/To Date filters
        $indexRes = $this->actingAs($this->instUser)->get(route('imprests.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('IMPREST CATEGORY (SUB-PROJECT)');
        $indexRes->assertSee('FROM DATE');
        $indexRes->assertSee('TO DATE');

        // Matching sub-project & date range shows req1
        $matchRes = $this->actingAs($this->instUser)->get(route('imprests.index', [
            'sub_project_id' => $sp1->id,
            'from_date'      => '2026-05-01',
            'to_date'        => '2026-05-31',
        ]));
        $matchRes->assertStatus(200);
        $matchRes->assertSee($req1->reference_no);

        // Non-matching date range excludes req1
        $missDateRes = $this->actingAs($this->instUser)->get(route('imprests.index', [
            'sub_project_id' => $sp1->id,
            'from_date'      => '2026-06-01',
            'to_date'        => '2026-06-30',
        ]));
        $missDateRes->assertStatus(200);
        $missDateRes->assertDontSee($req1->reference_no);

        // Non-matching sub-project excludes req1
        if ($sp2->id !== $sp1->id) {
            $missSpRes = $this->actingAs($this->instUser)->get(route('imprests.index', [
                'sub_project_id' => $sp2->id,
            ]));
            $missSpRes->assertStatus(200);
            $missSpRes->assertDontSee($req1->reference_no);
        }
    }
}
