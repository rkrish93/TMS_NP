<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Institution;
use Illuminate\Support\Facades\DB;

class NpcInstitutionSeeder extends Seeder
{
    /**
     * Seed the official Northern Provincial Council institutions
     * based on the official budget vote/sub-vote structure.
     *
     * Structure:
     *   400  Governor's Secretariat
     *   401  Provincial Public Service Commission
     *   402  Provincial Council Secretariat
     *   410  Chief Minister's Ministry
     *       470  Provincial Dept. of Local Government
     *       481  Provincial Dept. of Land Administration
     *       471  Provincial Dept. of Rural Development
     *       432  Provincial Dept. of Road Development
     *       426  Provincial Dept. of Motor Traffic
     *   420  Chief Secretary's Secretariat
     *       421  Office of the DCS - Finance
     *       421B Budgetary Support Services & Contingent Liabilities
     *       422  Office of the DCS - Planning
     *       423  Office of the DCS - Engineering
     *       424  Office of the DCS - Personnel Training
     *       425  Provincial Dept. of Revenue & Taxes
     *       430  Provincial Dept. of Buildings
     *   411  Provincial Ministry of Agriculture
     *       480  Provincial Dept. of Agriculture
     *       482  Provincial Dept. of Animal Production & Health
     *       431  Provincial Dept. of Irrigation
     *   412  Provincial Ministry of Education, Cultural Affairs & Sports
     *       460  Provincial Department of Education
     *       461  Provincial Dept. of Sports
     *   413  Provincial Ministry of Health
     *       450  Provincial Dept. of Health
     *       451  Provincial Dept. of Indigenous Medicine
     *       441  Provincial Dept. of Probation & Child Care
     *   414  Provincial Ministry of Women's Affairs
     *       490  Provincial Dept. of Industries
     *       440  Provincial Dept. of Social Service
     *       472  Provincial Dept. of Co-operative Development
     *   403  Provincial Co-operative Employees Commission
     */
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        Institution::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // ─────────────────────────────────────────────────────────────────────
        // PASS 1: Create all TOP-LEVEL institutions (no parent_id)
        // ─────────────────────────────────────────────────────────────────────

        // 400 — Governor's Secretariat
        $gov = Institution::create([
            'head_no'        => '400',
            'name'             => "Governor's Secretariat",
            'institution_type' => 'governor_cluster',
            'address'          => 'Governor\'s Secretariat, Jaffna, Northern Province',
            'email'            => 'governor@np.gov.lk',
            'phone_number'     => '+94 21 222 2300',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> "Governor's Secretariat - Northern Province",
            'account_number'   => '7040000400',
            'hod_designation'       => 'Secretary to the Governor',
            'is_active'        => true,
        ]);

        // 401 — Provincial Public Service Commission
        $psc = Institution::create([
            'head_no'        => '401',
            'name'             => 'Provincial Public Service Commission',
            'institution_type' => 'governor_cluster',
            'address'          => 'Provincial Public Service Commission, Kaithady, Jaffna',
            'email'            => 'psc@np.gov.lk',
            'phone_number'     => '+94 21 222 2401',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Public Service Commission',
            'account_number'   => '7040000401',
            'hod_designation'       => 'Chairman',
            'is_active'        => true,
        ]);

        // 402 — Provincial Council Secretariat
        $pcs = Institution::create([
            'head_no'        => '402',
            'name'             => 'Provincial Council Secretariat',
            'institution_type' => 'governor_cluster',
            'address'          => 'Provincial Council Secretariat, Kaithady, Jaffna',
            'email'            => 'council.sec@np.gov.lk',
            'phone_number'     => '+94 21 222 2402',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Council Secretariat',
            'account_number'   => '7040000402',
            'hod_designation'       => 'Secretary to the Provincial Council',
            'is_active'        => true,
        ]);

        // 403 — Provincial Co-operative Employees Commission
        $coopComm = Institution::create([
            'head_no'        => '403',
            'name'             => 'Provincial Co-operative Employees Commission',
            'institution_type' => 'provincial_department',
            'address'          => 'Co-operative Employees Commission, Jaffna',
            'email'            => 'coopcommission@np.gov.lk',
            'phone_number'     => '+94 21 222 2403',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Provincial Co-operative Employees Commission',
            'account_number'   => '0860000403',
            'hod_designation'       => 'Chairman',
            'is_active'        => true,
        ]);

        // 410 — Chief Minister's Ministry
        $cm = Institution::create([
            'head_no'        => '410',
            'name'             => "Chief Minister's Ministry",
            'institution_type' => 'provincial_ministry',
            'address'          => "Chief Minister's Office, Kaithady, Jaffna",
            'email'            => 'chiefminister@np.gov.lk',
            'phone_number'     => '+94 21 222 2410',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> "Chief Minister's Ministry",
            'account_number'   => '7040000410',
            'hod_designation'       => 'Secretary',
            'is_active'        => true,
        ]);

        // 420 — Chief Secretary's Secretariat
        $cs = Institution::create([
            'head_no'        => '420',
            'name'             => "Chief Secretary's Secretariat",
            'institution_type' => 'cs_cluster',
            'address'          => 'A9 Road, Kaithady, Jaffna',
            'email'            => 'chiefsec@np.gov.lk',
            'phone_number'     => '+94 21 222 2420',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Chief Secretary - Northern Province',
            'account_number'   => '7040000420',
            'hod_designation'       => 'Chief Secretary',
            'is_active'        => true,
        ]);

        // 411 — Provincial Ministry of Agriculture
        $magr = Institution::create([
            'head_no'        => '411',
            'name'             => 'Provincial Ministry of Agriculture',
            'institution_type' => 'provincial_ministry',
            'address'          => 'Kopay, Jaffna, Northern Province',
            'email'            => 'secretary.agri@np.gov.lk',
            'phone_number'     => '+94 21 223 1200',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Secretary - Ministry of Agriculture NP',
            'account_number'   => '7040000411',
            'hod_designation'       => 'Secretary',
            'is_active'        => true,
        ]);

        // 412 — Provincial Ministry of Education, Cultural Affairs & Sports
        $medu = Institution::create([
            'head_no'        => '412',
            'name'             => 'Provincial Ministry of Education, Cultural Affairs & Sports',
            'institution_type' => 'provincial_ministry',
            'address'          => 'Maruthanarmadam, Jaffna',
            'email'            => 'secretary.edu@np.gov.lk',
            'phone_number'     => '+94 21 224 1500',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Secretary - Ministry of Education NP',
            'account_number'   => '0860000412',
            'hod_designation'       => 'Secretary',
            'is_active'        => true,
        ]);

        // 413 — Provincial Ministry of Health
        $mhlth = Institution::create([
            'head_no'        => '413',
            'name'             => 'Provincial Ministry of Health',
            'institution_type' => 'provincial_ministry',
            'address'          => 'Pannai, Jaffna',
            'email'            => 'secretary.health@np.gov.lk',
            'phone_number'     => '+94 21 222 3344',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Secretary - Ministry of Health NP',
            'account_number'   => '7040000413',
            'hod_designation'       => 'Secretary',
            'is_active'        => true,
        ]);

        // 414 — Provincial Ministry of Women's Affairs
        $mwom = Institution::create([
            'head_no'        => '414',
            'name'             => "Provincial Ministry of Women's Affairs",
            'institution_type' => 'provincial_ministry',
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'secretary.women@np.gov.lk',
            'phone_number'     => '+94 21 222 2414',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> "Secretary - Ministry of Women's Affairs NP",
            'account_number'   => '0860000414',
            'hod_designation'       => 'Secretary',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 2: Departments under Chief Minister's Ministry (410)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'head_no'        => '470',
            'name'             => 'Provincial Dept. of Local Government',
            'institution_type' => 'provincial_department',
            'parent_id'        => $cm->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'clg@np.gov.lk',
            'phone_number'     => '+94 21 222 2470',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Local Government - NP',
            'account_number'   => '7040000470',
            'hod_designation'       => 'Commissioner',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '481',
            'name'             => 'Provincial Dept. of Land Administration',
            'institution_type' => 'provincial_department',
            'parent_id'        => $cm->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'land@np.gov.lk',
            'phone_number'     => '+94 21 222 2481',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Land Administration - NP',
            'account_number'   => '7040000481',
            'hod_designation'       => 'Commissioner',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '471',
            'name'             => 'Provincial Dept. of Rural Development',
            'institution_type' => 'provincial_department',
            'parent_id'        => $cm->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'ruraldev@np.gov.lk',
            'phone_number'     => '+94 21 222 2471',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Rural Development - NP',
            'account_number'   => '7040000471',
            'hod_designation'       => 'Commissioner',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '432',
            'name'             => 'Provincial Dept. of Road Development',
            'institution_type' => 'provincial_department',
            'parent_id'        => $cm->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'roaddev@np.gov.lk',
            'phone_number'     => '+94 21 222 2432',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Director - Road Development NP',
            'account_number'   => '7040000432',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '426',
            'name'             => 'Provincial Dept. of Motor Traffic',
            'institution_type' => 'provincial_department',
            'parent_id'        => $cm->id,
            'address'          => 'Jaffna, Northern Province',
            'email'            => 'motortraffic@np.gov.lk',
            'phone_number'     => '+94 21 222 2426',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Commissioner of Motor Traffic - NP',
            'account_number'   => '0860000426',
            'hod_designation'       => 'Commissioner',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 3: Departments under Chief Secretary's Secretariat (420)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'head_no'        => '421',
            'name'             => 'Office of the Deputy Chief Secretary - Finance',
            'institution_type' => 'cs_cluster',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'treasury@np.gov.lk',
            'phone_number'     => '+94 21 222 2421',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Deputy Chief Secretary - Finance',
            'account_number'   => '7040000421',
            'hod_designation'       => 'Deputy Chief Secretary',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '421B',
            'name'             => 'Budgetary Support Services & Contingent Liabilities',
            'institution_type' => 'cs_cluster',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'budgetsupport@np.gov.lk',
            'phone_number'     => '+94 21 222 2421',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Budgetary Support Services - NPC',
            'account_number'   => '7040000421',
            'hod_designation'       => 'Deputy Chief Secretary',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '422',
            'name'             => 'Office of the Deputy Chief Secretary - Planning',
            'institution_type' => 'cs_cluster',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'planning@np.gov.lk',
            'phone_number'     => '+94 21 222 2422',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Deputy Chief Secretary - Planning NP',
            'account_number'   => '7040000422',
            'hod_designation'       => 'Deputy Chief Secretary',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '423',
            'name'             => 'Office of the Deputy Chief Secretary - Engineering',
            'institution_type' => 'cs_cluster',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'engineering@np.gov.lk',
            'phone_number'     => '+94 21 222 2423',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Deputy Chief Secretary - Engineering NP',
            'account_number'   => '7040000423',
            'hod_designation'       => 'Deputy Chief Secretary',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '424',
            'name'             => 'Office of the Deputy Chief Secretary - Personnel Training',
            'institution_type' => 'cs_cluster',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'personnel@np.gov.lk',
            'phone_number'     => '+94 21 222 2424',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Deputy Chief Secretary - Personnel NP',
            'account_number'   => '7040000424',
            'hod_designation'       => 'Deputy Chief Secretary',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '425',
            'name'             => 'Provincial Dept. of Revenue & Taxes',
            'institution_type' => 'provincial_department',
            'parent_id'        => $cs->id,
            'address'          => 'Beach Road, Jaffna',
            'email'            => 'revenue@np.gov.lk',
            'phone_number'     => '+94 21 222 4200',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Provincial Revenue',
            'account_number'   => '7040000425',
            'hod_designation'       => 'Commissioner',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '430',
            'name'             => 'Provincial Dept. of Buildings',
            'institution_type' => 'provincial_department',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'buildings@np.gov.lk',
            'phone_number'     => '+94 21 222 2430',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Director - Dept. of Buildings NP',
            'account_number'   => '7040000430',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 4: Departments under Ministry of Agriculture (411)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'head_no'        => '480',
            'name'             => 'Provincial Dept. of Agriculture',
            'institution_type' => 'provincial_department',
            'parent_id'        => $magr->id,
            'address'          => 'Thirunelvely, Jaffna',
            'email'            => 'director.agri@np.gov.lk',
            'phone_number'     => '+94 21 222 2500',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Director of Agriculture - NP',
            'account_number'   => '7040000480',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '482',
            'name'             => 'Provincial Dept. of Animal Production & Health',
            'institution_type' => 'provincial_department',
            'parent_id'        => $magr->id,
            'address'          => 'Thirunelvely, Jaffna',
            'email'            => 'daph@np.gov.lk',
            'phone_number'     => '+94 21 222 2800',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Director - Animal Production & Health',
            'account_number'   => '0860000482',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '431',
            'name'             => 'Provincial Dept. of Irrigation',
            'institution_type' => 'provincial_department',
            'parent_id'        => $magr->id,
            'address'          => 'Vavuniya',
            'email'            => 'irrigation@np.gov.lk',
            'phone_number'     => '+94 24 222 2800',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Director of Irrigation - NP',
            'account_number'   => '7040000431',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 5: Departments under Ministry of Education (412)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'head_no'        => '460',
            'name'             => 'Provincial Department of Education',
            'institution_type' => 'provincial_department',
            'parent_id'        => $medu->id,
            'address'          => 'Chundikuli, Jaffna',
            'email'            => 'education@np.gov.lk',
            'phone_number'     => '+94 21 222 3456',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Director of Education - NP',
            'account_number'   => '7040000460',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '461',
            'name'             => 'Provincial Dept. of Sports',
            'institution_type' => 'provincial_department',
            'parent_id'        => $medu->id,
            'address'          => 'Jaffna, Northern Province',
            'email'            => 'sports@np.gov.lk',
            'phone_number'     => '+94 21 222 2461',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Director - Dept. of Sports NP',
            'account_number'   => '0860000461',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 6: Departments under Ministry of Health (413)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'head_no'        => '450',
            'name'             => 'Provincial Dept. of Health',
            'institution_type' => 'provincial_department',
            'parent_id'        => $mhlth->id,
            'address'          => 'Hospital Road, Jaffna',
            'email'            => 'rdhs.jaffna@np.gov.lk',
            'phone_number'     => '+94 21 222 2255',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Regional Director of Health Services - NP',
            'account_number'   => '7040000450',
            'hod_designation'       => 'Regional Director of Health Services',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '451',
            'name'             => 'Provincial Dept. of Indigenous Medicine',
            'institution_type' => 'provincial_department',
            'parent_id'        => $mhlth->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'indigenous@np.gov.lk',
            'phone_number'     => '+94 21 222 4100',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Department of Indigenous Medicine NP',
            'account_number'   => '0860000451',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '441',
            'name'             => 'Provincial Dept. of Probation & Child Care',
            'institution_type' => 'provincial_department',
            'parent_id'        => $mhlth->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'probation@np.gov.lk',
            'phone_number'     => '+94 21 222 2441',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Probation & Child Care - NP',
            'account_number'   => '7040000441',
            'hod_designation'       => 'Commissioner',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 7: Departments under Ministry of Women's Affairs (414)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'head_no'        => '490',
            'name'             => 'Provincial Dept. of Industries',
            'institution_type' => 'provincial_department',
            'parent_id'        => $mwom->id,
            'address'          => 'Jaffna, Northern Province',
            'email'            => 'industries@np.gov.lk',
            'phone_number'     => '+94 21 222 2490',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Director - Dept. of Industries NP',
            'account_number'   => '0860000490',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '440',
            'name'             => 'Provincial Dept. of Social Service',
            'institution_type' => 'provincial_department',
            'parent_id'        => $mwom->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'socialservices@np.gov.lk',
            'phone_number'     => '+94 21 222 3900',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Director - Department of Social Services',
            'account_number'   => '7040000440',
            'hod_designation'       => 'Director',
            'is_active'        => true,
        ]);

        Institution::create([
            'head_no'        => '472',
            'name'             => 'Provincial Dept. of Co-operative Development',
            'institution_type' => 'provincial_department',
            'parent_id'        => $mwom->id,
            'address'          => 'Kopay, Jaffna',
            'email'            => 'coop@np.gov.lk',
            'phone_number'     => '+94 21 223 3100',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Commissioner of Cooperative Development',
            'account_number'   => '0860000472',
            'hod_designation'       => 'Commissioner',
            'is_active'        => true,
        ]);

        $this->command->info('✅ NPC Institutions seeded: ' . Institution::count() . ' records.');
        $this->command->info('   Top-level: ' . Institution::whereNull('parent_id')->count());
        $this->command->info('   Sub-departments: ' . Institution::whereNotNull('parent_id')->count());
    }
}
