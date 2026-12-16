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
            \App\Models\InstitutionImprestDistribution::whereIn('institution_imprest_request_id', $this->createdRequestIds)->delete();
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
        $response->assertDontSee('Request Imprest');
        $response->assertDontSee('New Imprest Request');
        $response->assertSee('Settings');
        $response->assertSee('Imprest Types');

        // Institution User sees Request Imprest in sidebar & index
        $instResponse = $this->actingAs($this->instUser)->get(route('imprests.index'));
        $instResponse->assertStatus(200);
        $instResponse->assertSee('Request Imprest');
        $instResponse->assertSee('New Imprest Request');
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

        // 3. Verify show view renders items cleanly and shows Institution Financial Head (not Object Code)
        $showResp = $this->actingAs($this->instUser)->get(route('imprests.show', $created));
        $showResp->assertStatus(200);
        $showResp->assertSee('Requested Imprest Items (Recurrent)');
        $showResp->assertSee('October staff salaries');
        $showResp->assertSee('1,500,000.00');
        $instHeadNo = $this->institution->head_no ?? $this->institution->vote_code;
        if ($instHeadNo) {
            $showResp->assertSee('Head ' . $instHeadNo);
        }
        $showResp->assertDontSee('Head 1001');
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

    public function test_item_availability_includes_total_received_imprest_for_issued_requests(): void
    {
        $subProj = SubProject::where('code', '1')->orWhere('code', '001')->first() ?? SubProject::first();

        $setting = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1001',
            'object_codes'   => ['1001'],
            'name'           => 'Received Imprest Test ' . uniqid(),
            'is_active'      => true,
        ]);
        $this->createdSettingIds[] = $setting->id;

        // Submitted (not yet issued) must NOT be counted in total_received_imprest
        $submittedReq = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'recurrent',
            'month'              => 8,
            'requested_amount'   => 200000,
            'description'        => 'Submitted not issued',
            'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-REC-SUB-' . uniqid(),
            'submitted_at'       => '2026-08-10',
        ]);
        $this->createdRequestIds[] = $submittedReq->id;

        InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $submittedReq->id,
            'imprest_type_setting_id'        => $setting->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $setting->name,
            'requested_amount'               => 200000,
        ]);

        // Issued MUST be counted in total_received_imprest
        $issuedReq = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'recurrent',
            'month'              => 9,
            'requested_amount'   => 350000,
            'description'        => 'Issued imprest',
            'status'             => InstitutionImprestRequest::STATUS_ISSUED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-REC-ISS-' . uniqid(),
            'submitted_at'       => '2026-09-10',
        ]);
        $this->createdRequestIds[] = $issuedReq->id;

        InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $issuedReq->id,
            'imprest_type_setting_id'        => $setting->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $setting->name,
            'requested_amount'               => 350000,
        ]);

        $resp = $this->actingAs($this->instUser)->getJson(route('imprests.api.item-availability', [
            'institution_id'          => $this->institution->id,
            'financial_year_id'       => $this->fy->id,
            'imprest_type_setting_id' => $setting->id,
            'month'                   => 9,
        ]));

        $resp->assertStatus(200);
        $resp->assertJsonStructure([
            'total_allocated',
            'formatted_allocated',
            'total_used',
            'pending_requested',
            'formatted_pending_requested',
            'total_received_imprest',
            'formatted_received_imprest',
            'released_for_month',
            'formatted_released_for_month',
            'available_balance',
            'formatted_available',
        ]);
        $this->assertEquals(200000.00, (float) $resp->json('pending_requested'));
        $this->assertEquals('200,000.00', $resp->json('formatted_pending_requested'));
        $this->assertEquals(350000.00, (float) $resp->json('total_received_imprest'));
        $this->assertEquals('350,000.00', $resp->json('formatted_received_imprest'));
        $this->assertEquals(350000.00, (float) $resp->json('released_for_month'));
        $this->assertEquals('350,000.00', $resp->json('formatted_released_for_month'));

        // Different month (October) keeps cumulative total_received_imprest but has 0.00 for October
        $octResp = $this->actingAs($this->instUser)->getJson(route('imprests.api.item-availability', [
            'institution_id'          => $this->institution->id,
            'financial_year_id'       => $this->fy->id,
            'imprest_type_setting_id' => $setting->id,
            'month'                   => 10,
        ]));
        $octResp->assertStatus(200);
        $this->assertEquals(200000.00, (float) $octResp->json('pending_requested'));
        $this->assertEquals(350000.00, (float) $octResp->json('total_received_imprest'));
        $this->assertEquals(0.00, (float) $octResp->json('released_for_month'));
        $this->assertEquals('0.00', $octResp->json('formatted_released_for_month'));

        $createResp = $this->actingAs($this->instUser)->get(route('imprests.create'));
        $createResp->assertStatus(200);
        $createResp->assertSee('Net Allocation:');
        $createResp->assertSee('Already Requested (Not Paid):');
        $createResp->assertSee('Balance Allocation:');
        $createResp->assertSee('Imprest Received up to now:');
        $createResp->assertSee('Imprest Received for this Month');
    }

    public function test_institute_user_and_admin_can_print_imprest_request_only_after_certification(): void
    {
        $subProj = SubProject::where('code', '1')->orWhere('code', '001')->first() ?? SubProject::first();

        $setting = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1001',
            'object_codes'   => ['1001'],
            'name'           => 'Printable Cert Test ' . uniqid(),
            'is_active'      => true,
        ]);
        $this->createdSettingIds[] = $setting->id;

        $instAdmin = User::role('Institution Admin')
            ->where('institution_id', $this->institution->id)
            ->first() ?? $this->adminUser;

        $req = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'recurrent',
            'month'              => 10,
            'requested_amount'   => 625000,
            'description'        => 'Certified printable request test',
            'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-PRT-' . uniqid(),
            'submitted_at'       => '2026-10-05',
        ]);
        $this->createdRequestIds[] = $req->id;

        InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $req->id,
            'imprest_type_setting_id'        => $setting->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $setting->name,
            'available_balance'              => 1000000,
            'requested_amount'               => 625000,
            'remarks'                        => 'October payroll allocation',
        ]);

        // 1. Before certification: Print / PDF is NOT available
        $showBefore = $this->actingAs($this->instUser)->get(route('imprests.show', $req));
        $showBefore->assertStatus(200);
        $showBefore->assertDontSee('Print / PDF Request');

        $printBefore = $this->actingAs($this->instUser)->get(route('imprests.print', $req));
        $printBefore->assertRedirect(route('imprests.show', $req));
        $printBefore->assertSessionHas('error');

        // 2. Certify the request
        $req->update([
            'status'               => InstitutionImprestRequest::STATUS_CERTIFIED,
            'certified_by_user_id' => $instAdmin->id,
            'certified_at'         => now(),
            'certifier_remarks'    => 'Verified and certified for Treasury submission.',
        ]);

        // 3. After certification: Institute User can see button and open Print / PDF view
        $showAfterUser = $this->actingAs($this->instUser)->get(route('imprests.show', $req));
        $showAfterUser->assertStatus(200);
        $showAfterUser->assertSee('Print / PDF Request');

        $printUser = $this->actingAs($this->instUser)->get(route('imprests.print', $req));
        $printUser->assertStatus(200);
        $printUser->assertSee('Certified Institution Imprest Request');
        $printUser->assertSee($req->reference_no);
        $printUser->assertSee($setting->name);
        $printUser->assertSee('625,000.00');
        $printUser->assertSee('October payroll allocation');
        $printUser->assertSee('Verified and certified for Treasury submission.');
        $printUser->assertSee('Print / Save as PDF');

        // 4. Institute Admin can also see button and open Print / PDF view
        $showAfterAdmin = $this->actingAs($instAdmin)->get(route('imprests.show', $req));
        $showAfterAdmin->assertStatus(200);
        $showAfterAdmin->assertSee('Print / PDF Request');

        $printAdmin = $this->actingAs($instAdmin)->get(route('imprests.print', $req));
        $printAdmin->assertStatus(200);
        $printAdmin->assertSee($req->reference_no);

        // 5. Treasury Admin must NOT see Print / PDF view button or access imprests.print
        $treasuryAdmin = User::role('Treasury Admin')->first() ?? $this->adminUser;
        $showTreasuryAdmin = $this->actingAs($treasuryAdmin)->get(route('imprests.show', $req));
        $showTreasuryAdmin->assertStatus(200);
        $showTreasuryAdmin->assertDontSee('Print / PDF Request');
        $showTreasuryAdmin->assertDontSee(route('imprests.print', $req), false);

        $indexTreasuryAdmin = $this->actingAs($treasuryAdmin)->get(route('imprests.index', ['search' => $req->reference_no]));
        $indexTreasuryAdmin->assertStatus(200);
        $indexTreasuryAdmin->assertDontSee(route('imprests.print', $req), false);

        $this->actingAs($treasuryAdmin)
            ->get(route('imprests.print', $req))
            ->assertStatus(403);

        // 6. Strict institutional isolation: user from another institution gets 403
        $otherInstUser = User::where('user_level', 'provincial_institution')
            ->whereNotNull('institution_id')
            ->where('institution_id', '!=', $this->institution->id)
            ->first();
        if ($otherInstUser) {
            $this->actingAs($otherInstUser)
                ->get(route('imprests.print', $req))
                ->assertStatus(403);
        }
    }

    public function test_recurrent_imprests_index_shows_pe_ore_maint_labels(): void
    {
        $sp1 = SubProject::where('code', '1')->orWhere('code', '001')->first() ?? SubProject::first();

        $req = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'recurrent',
            'month'              => 12,
            'requested_amount'   => 900000,
            'description'        => 'Recurrent PE ORE Maint Test',
            'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-POM-' . uniqid(),
            'submitted_at'       => '2026-12-14',
        ]);
        $this->createdRequestIds[] = $req->id;

        foreach (['PE - Personal Emoluments', 'ORE-Other Recurrent Expenditure', 'Maintenance Expenditure'] as $itemName) {
            InstitutionImprestRequestItem::create([
                'institution_imprest_request_id' => $req->id,
                'request_type'                   => 'recurrent',
                'sub_project_id'                 => $sp1->id,
                'item_name'                      => $itemName,
                'requested_amount'               => 300000,
            ]);
        }

        $res = $this->actingAs($this->instUser)->get(route('imprests.index', ['search' => $req->reference_no]));
        $res->assertStatus(200);
        $res->assertSee('PE / ORE / Maint');
        $html = $res->getContent();
        $tbodyStart = strpos($html, '<tbody>');
        $tbodyEnd = strpos($html, '</tbody>');
        $tbody = ($tbodyStart !== false && $tbodyEnd !== false)
            ? substr($html, $tbodyStart, $tbodyEnd - $tbodyStart)
            : $html;
        $this->assertStringContainsString('PE / ORE / Maint', $tbody);
        $this->assertStringNotContainsString('001 - BG-Block Grants', $tbody);
    }

    public function test_treasury_fund_availability_audit_shows_per_item_metrics_and_monthly_limit(): void
    {
        $subProj = SubProject::where('code', '1')->orWhere('code', '001')->first() ?? SubProject::first();

        $setting = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1001',
            'object_codes'   => ['1001'],
            'name'           => 'Audit Monthly Limit Item ' . uniqid(),
            'is_active'      => true,
        ]);
        $this->createdSettingIds[] = $setting->id;

        // 1. Prior issued request in September (200,000)
        $sepIssued = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'recurrent',
            'month'              => 9,
            'requested_amount'   => 200000,
            'description'        => 'September issued imprest',
            'status'             => InstitutionImprestRequest::STATUS_ISSUED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-AUD-SEP-' . uniqid(),
            'submitted_at'       => '2026-09-10',
        ]);
        $this->createdRequestIds[] = $sepIssued->id;

        InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $sepIssued->id,
            'imprest_type_setting_id'        => $setting->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $setting->name,
            'requested_amount'               => 200000,
        ]);

        // 2. Prior issued request in October (100,000)
        $octIssued = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'recurrent',
            'month'              => 10,
            'requested_amount'   => 100000,
            'description'        => 'October prior issued imprest',
            'status'             => InstitutionImprestRequest::STATUS_ISSUED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-AUD-OCT1-' . uniqid(),
            'submitted_at'       => '2026-10-05',
        ]);
        $this->createdRequestIds[] = $octIssued->id;

        InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $octIssued->id,
            'imprest_type_setting_id'        => $setting->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $setting->name,
            'requested_amount'               => 100000,
        ]);

        // 3. Current certified request in October (month 10 -> 13 - 10 = 3 remaining months)
        $currentReq = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'recurrent',
            'month'              => 10,
            'requested_amount'   => 150000,
            'description'        => 'October current request for audit',
            'status'             => InstitutionImprestRequest::STATUS_CERTIFIED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-AUD-OCT2-' . uniqid(),
            'submitted_at'       => '2026-10-15',
        ]);
        $this->createdRequestIds[] = $currentReq->id;

        InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $currentReq->id,
            'imprest_type_setting_id'        => $setting->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $setting->name,
            'requested_amount'               => 150000,
        ]);

        $service = app(\App\Services\ImprestManagementService::class);
        $eval = $service->evaluateRequest($currentReq);

        $this->assertCount(1, $eval['item_audits']);
        $audit = $eval['item_audits'][0];
        $this->assertEquals(3, $audit['remaining_months']);
        $this->assertEquals(300000.00, $audit['released_up_to_now']);
        $this->assertEquals(100000.00, $audit['released_this_month']);
        $expectedBalance = max(0.0, $audit['net_allocation'] - 300000.00);
        $this->assertEquals($expectedBalance, $audit['balance_allocation']);
        $expectedMonthlyLimit = round($expectedBalance / 3, 2);
        $this->assertEquals($expectedMonthlyLimit, $audit['imprest_limit_per_month']);
        $this->assertEquals(250000.00, $audit['month_total_with_request']);
        $this->assertEquals(round($expectedMonthlyLimit - 250000.00, 2), $audit['monthly_limit_variance']);

        $showRes = $this->actingAs($this->adminUser)->get(route('imprests.show', $currentReq));
        $showRes->assertStatus(200);
        $showRes->assertDontSee('Balance available before this imprest release');
        $showRes->assertSee($setting->name);
        $showRes->assertSee('Net Allocation');
        $showRes->assertSee('Imprest Released up to now');
        $showRes->assertSee('Balance Allocation');
        $showRes->assertSee('Imprest Limit per Month');
        $showRes->assertSee('Imprest Released for this Month (October)');
        $showRes->assertSee('Monthly Limit Check');
        $showRes->assertSee('300,000.00');
        $showRes->assertSee('100,000.00');

        // 4. Verify exceeding monthly limit flags Exceeds Monthly Limit clearly
        $excessAmount = $expectedMonthlyLimit + 500000;
        $currentReq->update(['requested_amount' => $excessAmount]);
        $currentReq->items()->update(['requested_amount' => $excessAmount]);

        $excessEval = $service->evaluateRequest($currentReq->fresh());
        $this->assertFalse($excessEval['is_within_monthly_limit']);
        $this->assertFalse($excessEval['item_audits'][0]['is_within_monthly_limit']);
        $this->assertLessThan(0, $excessEval['item_audits'][0]['monthly_limit_variance']);

        $excessRes = $this->actingAs($this->adminUser)->get(route('imprests.show', $currentReq->fresh()));
        $excessRes->assertStatus(200);
        $excessRes->assertSee('Exceeds Monthly Limit');
    }

    public function test_only_treasury_views_monthly_limit_and_can_adjust_individual_item_amounts(): void
    {
        $subProj = SubProject::where('code', '1')->orWhere('code', '001')->first() ?? SubProject::first();

        $s1 = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1001',
            'object_codes'   => ['1001'],
            'name'           => 'Adj Test Item 1 ' . uniqid(),
            'is_active'      => true,
        ]);
        $s2 = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1101',
            'object_codes'   => ['1101'],
            'name'           => 'Adj Test Item 2 ' . uniqid(),
            'is_active'      => true,
        ]);
        $this->createdSettingIds[] = $s1->id;
        $this->createdSettingIds[] = $s2->id;

        $req = InstitutionImprestRequest::create([
            'institution_id'     => $this->institution->id,
            'financial_year_id'  => $this->fy->id,
            'request_type'       => 'recurrent',
            'month'              => 11,
            'requested_amount'   => 700000,
            'description'        => 'Certified request for Treasury item adjustment',
            'status'             => InstitutionImprestRequest::STATUS_CERTIFIED,
            'created_by_user_id' => $this->instUser->id,
            'reference_no'       => 'IMP-ADJ-' . uniqid(),
            'submitted_at'       => '2026-11-05',
            'certified_at'       => now(),
        ]);
        $this->createdRequestIds[] = $req->id;

        $item1 = InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $req->id,
            'imprest_type_setting_id'        => $s1->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $s1->name,
            'available_balance'              => 5000000,
            'requested_amount'               => 200000,
        ]);
        $item2 = InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $req->id,
            'imprest_type_setting_id'        => $s2->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $s2->name,
            'available_balance'              => 5000000,
            'requested_amount'               => 500000,
        ]);

        // 1. Institution User must NOT see monthly limit info or adjustment inputs
        $instRes = $this->actingAs($this->instUser)->get(route('imprests.show', $req));
        $instRes->assertStatus(200);
        $instRes->assertSee('Accounting Schedule');
        $instRes->assertSee('Net Allocation');
        $instRes->assertSee('Balance Allocation');
        $instRes->assertDontSee('Imprest Limit per Month');
        $instRes->assertDontSee('Monthly Limit Check');
        $instRes->assertDontSee('Within Monthly Limit');
        $instRes->assertDontSee('Exceeds Monthly Limit');
        $instRes->assertDontSee('Adjusted / Rec. (LKR)');
        $instRes->assertDontSee('item_recommended_amounts', false);

        // 2. Treasury User SEES monthly limit info AND individual item adjustment inputs
        $treasuryUser = User::role('Treasury User')->first() ?? $this->adminUser;
        $treasuryRes = $this->actingAs($treasuryUser)->get(route('imprests.show', $req));
        $treasuryRes->assertStatus(200);
        $treasuryRes->assertSee('Imprest Limit per Month');
        $treasuryRes->assertSee('Monthly Limit Check');
        $treasuryRes->assertSee('Adjusted / Rec. (LKR)');
        $treasuryRes->assertSee('item_recommended_amounts', false);

        // 3. Treasury User adjusts individual item amounts and verifies request
        $verifyRes = $this->actingAs($treasuryUser)->post(route('imprests.verify', $req), [
            'recommended_amount'       => 525000.00,
            'verifier_remarks'         => 'Adjusted individual items per monthly cashflow availability.',
            'item_recommended_amounts' => [
                $item1->id => 125000.00,
                $item2->id => 400000.00,
            ],
        ]);
        $verifyRes->assertRedirect(route('imprests.show', $req));
        $verifyRes->assertSessionHas('success');

        $req->refresh();
        $item1->refresh();
        $item2->refresh();

        $this->assertEquals(InstitutionImprestRequest::STATUS_VERIFIED, $req->status);
        $this->assertEquals(700000.00, (float) $req->requested_amount);
        $this->assertEquals(525000.00, (float) $req->recommended_amount);
        $this->assertEquals(200000.00, (float) $item1->requested_amount);
        $this->assertEquals(125000.00, (float) $item1->recommended_amount);
        $this->assertEquals(500000.00, (float) $item2->requested_amount);
        $this->assertEquals(400000.00, (float) $item2->recommended_amount);
    }

    public function test_full_release_workflow_approve_ready_list_cheque_submit_and_credit_institute_received_imprest(): void
    {
        $subProj = SubProject::where('code', '1')->orWhere('code', '001')->first() ?? SubProject::first();
        $setting = ImprestTypeSetting::create([
            'category'       => 'recurrent',
            'sub_project_id' => $subProj->id,
            'object_code'    => '1001',
            'object_codes'   => ['1001'],
            'name'           => 'Release Workflow Test Item ' . uniqid(),
            'is_active'      => true,
        ]);
        $this->createdSettingIds[] = $setting->id;

        $treasuryUser = User::role('Treasury User')->first();
        $treasuryAdmin = User::role('Treasury Admin')->first() ?? $this->adminUser;
        $instAdmin = User::role('Institution Admin')
            ->where('institution_id', $this->institution->id)
            ->first();

        $this->assertNotNull($treasuryUser);
        $this->assertNotNull($treasuryAdmin);

        // Start from a Verified request (after Stages 1, 2, 3)
        $req = InstitutionImprestRequest::create([
            'institution_id'                    => $this->institution->id,
            'financial_year_id'                 => $this->fy->id,
            'request_type'                      => 'recurrent',
            'month'                             => 12,
            'requested_amount'                  => 1000000.00,
            'recommended_amount'                => 900000.00,
            'available_balance_at_verification' => 5000000.00,
            'verifier_remarks'                  => 'Verified against December cashflow.',
            'description'                       => 'December full release workflow test',
            'status'                            => InstitutionImprestRequest::STATUS_VERIFIED,
            'created_by_user_id'                => $this->instUser->id,
            'verified_by_user_id'               => $treasuryUser->id,
            'verified_at'                       => now(),
            'reference_no'                      => 'IMP-REL-' . uniqid(),
            'submitted_at'                      => '2026-12-10',
        ]);
        $this->createdRequestIds[] = $req->id;

        $item = InstitutionImprestRequestItem::create([
            'institution_imprest_request_id' => $req->id,
            'imprest_type_setting_id'        => $setting->id,
            'request_type'                   => 'recurrent',
            'sub_project_id'                 => $subProj->id,
            'item_name'                      => $setting->name,
            'available_balance'              => 5000000.00,
            'requested_amount'               => 1000000.00,
            'recommended_amount'             => 900000.00,
        ]);

        // Stage 4: Treasury User cannot approve for release (403); Treasury Admin approves with adjustment -> ready_to_release
        $this->actingAs($treasuryUser)->post(route('imprests.approve-for-release', $req), [
            'approved_amount'       => '850,000.00',
            'item_approved_amounts' => [$item->id => '850,000.00'],
        ])->assertStatus(403);

        $approveRes = $this->actingAs($treasuryAdmin)->post(route('imprests.approve-for-release', $req), [
            'approved_amount'       => '850,000.00',
            'admin_remarks'         => 'Approved with adjustment for December release.',
            'item_approved_amounts' => [$item->id => '850,000.00'],
        ]);
        $approveRes->assertRedirect(route('imprests.ready-to-release'));

        $req->refresh();
        $item->refresh();
        $this->assertEquals(InstitutionImprestRequest::STATUS_READY_TO_RELEASE, $req->status);
        $this->assertEquals(850000.00, (float) $req->approved_amount);
        $this->assertEquals(850000.00, (float) $item->approved_amount);

        // Ready to Release List shows the request ordered by Institute & Type; Institution user gets 403
        $this->actingAs($this->instUser)->get(route('imprests.ready-to-release'))->assertStatus(403);
        $readyPage = $this->actingAs($treasuryUser)->get(route('imprests.ready-to-release', ['tab' => 'ready']));
        $readyPage->assertStatus(200);
        $readyPage->assertSee($req->reference_no);
        $readyPage->assertSee('850,000.00');

        // Before release approval, amount is still in pending_requested (NOT in total_received_imprest!)
        $beforeAvail = $this->actingAs($this->instUser)->getJson(route('imprests.api.item-availability', [
            'institution_id'          => $this->institution->id,
            'financial_year_id'       => $this->fy->id,
            'imprest_type_setting_id' => $setting->id,
            'month'                   => 12,
        ]));
        $beforeAvail->assertStatus(200);
        $this->assertEquals(0.00, (float) $beforeAvail->json('total_received_imprest'));
        $this->assertEquals(850000.00, (float) $beforeAvail->json('pending_requested'));

        // Stage 5: Treasury Admin cannot submit cheque (403); Treasury User selects & enters Cheque No & Date -> pending_release_approval
        $chequeNo = 'CHQ-2026-' . rand(1000, 9999);
        $chequeDate = '2026-12-16';
        $chequePayload = [
            'selected_ids'   => [$req->id],
            'cheque_numbers' => [$req->id => $chequeNo],
            'cheque_dates'   => [$req->id => $chequeDate],
            'release_remarks'=> 'Cheque prepared and forwarded for release approval.',
        ];
        $this->actingAs($treasuryAdmin)->post(route('imprests.release.submit'), $chequePayload)->assertStatus(403);

        $submitRelRes = $this->actingAs($treasuryUser)->post(route('imprests.release.submit'), $chequePayload);
        $submitRelRes->assertRedirect(route('imprests.ready-to-release', ['tab' => 'pending_approval']));

        $req->refresh();
        $this->assertEquals(InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL, $req->status);
        $this->assertEquals($chequeNo, $req->release_cheque_number);
        $this->assertEquals($chequeDate, $req->release_cheque_date->toDateString());

        // Stage 6: Treasury User cannot approve release (403); Treasury Admin approves release -> released (Pending Institute User Receipt!)
        $this->actingAs($treasuryUser)->post(route('imprests.approve-release', $req))->assertStatus(403);

        $finalRes = $this->actingAs($treasuryAdmin)->post(route('imprests.release.approve-batch'), [
            'selected_ids' => [$req->id],
        ]);
        $finalRes->assertRedirect(route('imprests.ready-to-release', ['tab' => 'released']));

        $req->refresh();
        $this->assertEquals(InstitutionImprestRequest::STATUS_RELEASED, $req->status);
        $this->assertNotNull($req->release_approved_at);

        $dist = $req->distributions()->latest('id')->first();
        $this->assertNotNull($dist);
        $this->assertEquals(850000.00, (float) $dist->released_amount);
        $expectedHead = $this->institution->head_no ?: ($this->institution->vote_code ?: ($this->institution->code ?: 'INST'));
        $this->assertStringStartsWith("IMP-PAY/{$this->fy->year}/{$expectedHead}/", $dist->payment_reference);
        $payRef = $dist->payment_reference;

        // Released tab shows the same IMP-PAY reference & Cheque No
        $releasedTabRes = $this->actingAs($treasuryAdmin)->get(route('imprests.ready-to-release', ['tab' => 'released']));
        $releasedTabRes->assertStatus(200);
        $releasedTabRes->assertSee($payRef);
        $releasedTabRes->assertSee($chequeNo);

        // Second request sharing the EXACT SAME Cheque Number must succeed with its own unique IMP-PAY reference
        $req2 = InstitutionImprestRequest::create([
            'institution_id'               => $this->institution->id,
            'financial_year_id'            => $this->fy->id,
            'request_type'                 => 'capital',
            'month'                        => 12,
            'requested_amount'             => 250000.00,
            'approved_amount'              => 250000.00,
            'description'                  => 'Second request on same cheque',
            'status'                       => InstitutionImprestRequest::STATUS_PENDING_RELEASE_APPROVAL,
            'created_by_user_id'           => $this->instUser->id,
            'release_cheque_number'        => $chequeNo,
            'release_cheque_date'          => $chequeDate,
            'release_submitted_by_user_id' => $treasuryUser->id,
            'release_submitted_at'         => now(),
            'reference_no'                 => 'IMP-REL2-' . uniqid(),
            'submitted_at'                 => '2026-12-10',
        ]);
        $this->createdRequestIds[] = $req2->id;

        $this->actingAs($treasuryAdmin)
            ->post(route('imprests.approve-release', $req2))
            ->assertRedirect(route('imprests.show', $req2));
        $dist2 = $req2->distributions()->latest('id')->first();
        $this->assertNotNull($dist2);
        $this->assertNotEquals($payRef, $dist2->payment_reference);
        $this->assertStringStartsWith("IMP-PAY/{$this->fy->year}/{$expectedHead}/", $dist2->payment_reference);

        // Before Institute User enters Receipt No & Received Date, it MUST NOT yet be credited to total_received_imprest!
        $beforeReceiptAvail = $this->actingAs($this->instUser)->getJson(route('imprests.api.item-availability', [
            'institution_id'          => $this->institution->id,
            'financial_year_id'       => $this->fy->id,
            'imprest_type_setting_id' => $setting->id,
            'month'                   => 12,
        ]));
        $beforeReceiptAvail->assertStatus(200);
        $this->assertEquals(0.00, (float) $beforeReceiptAvail->json('total_received_imprest'));
        $this->assertEquals(850000.00, (float) $beforeReceiptAvail->json('pending_requested'));

        // Pending Receipt Acknowledgement appears on Received Imprests page for Institute User
        $pendingRecPage = $this->actingAs($this->instUser)->get(route('imprests.received'));
        $pendingRecPage->assertStatus(200);
        $pendingRecPage->assertSee('Pending Receipt Acknowledgement');
        $pendingRecPage->assertSee($req->reference_no);

        // Stage 7: ONLY Institute User can acknowledge receipt (Institution Admin, Treasury User, Treasury Admin get 403)
        $receiptNo = 'RCPT-2026-' . rand(1000, 9999);
        $receivedDate = '2026-12-16';
        $receiptPayload = [
            'receipt_number'  => $receiptNo,
            'received_date'   => $receivedDate,
            'receipt_remarks' => 'Received cheque at institution cash book.',
        ];
        foreach (array_filter([$instAdmin, $treasuryUser, $treasuryAdmin]) as $nonInstUser) {
            $this->actingAs($nonInstUser)
                ->post(route('imprests.acknowledge-receipt', $req), $receiptPayload)
                ->assertStatus(403);
        }

        // Institute User enters Receipt Number & Received Date -> NOW credited (STATUS_ISSUED) to Institute Received Imprests!
        $ackRes = $this->actingAs($this->instUser)
            ->post(route('imprests.acknowledge-receipt', $req), $receiptPayload);
        $ackRes->assertRedirect(route('imprests.received'));

        $req->refresh();
        $this->assertEquals(InstitutionImprestRequest::STATUS_ISSUED, $req->status);
        $this->assertEquals($receiptNo, $req->receipt_number);
        $this->assertEquals($receivedDate, $req->received_date->toDateString());
        $this->assertEquals($this->instUser->id, $req->received_by_user_id);

        // NOW immediately credited to Institute User & Institute Admin Received Imprests and live availability!
        $afterAvail = $this->actingAs($this->instUser)->getJson(route('imprests.api.item-availability', [
            'institution_id'          => $this->institution->id,
            'financial_year_id'       => $this->fy->id,
            'imprest_type_setting_id' => $setting->id,
            'month'                   => 12,
        ]));
        $afterAvail->assertStatus(200);
        $this->assertEquals(850000.00, (float) $afterAvail->json('total_received_imprest'));
        $this->assertEquals(850000.00, (float) $afterAvail->json('released_for_month'));
        $this->assertEquals(0.00, (float) $afterAvail->json('pending_requested'));

        $instUserRecPage = $this->actingAs($this->instUser)->get(route('imprests.received'));
        $instUserRecPage->assertStatus(200);
        $instUserRecPage->assertSee($payRef);
        $instUserRecPage->assertSee($req->reference_no);
        $instUserRecPage->assertSee($chequeNo);
        $instUserRecPage->assertSee($receiptNo);
        $instUserRecPage->assertSee('850,000.00');

        if ($instAdmin) {
            $instAdminRecPage = $this->actingAs($instAdmin)->get(route('imprests.received'));
            $instAdminRecPage->assertStatus(200);
            $instAdminRecPage->assertSee($payRef);
            $instAdminRecPage->assertSee($req->reference_no);
            $instAdminRecPage->assertSee($chequeNo);
            $instAdminRecPage->assertSee($receiptNo);
            $instAdminRecPage->assertSee('850,000.00');
        }
    }
}
