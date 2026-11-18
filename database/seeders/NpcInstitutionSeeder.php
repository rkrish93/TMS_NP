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
            'vote_code'        => '400',
            'code'             => 'GOV-NP',
            'finance_code'     => 'GOV-NP',
            'name'             => "Governor's Secretariat",
            'institution_type' => 'secretariat',
            'address'          => 'Governor\'s Secretariat, Jaffna, Northern Province',
            'email'            => 'governor@np.gov.lk',
            'phone_number'     => '+94 21 222 2300',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> "Governor's Secretariat - Northern Province",
            'account_number'   => '7040000400',
            'head_title'       => 'Secretary to the Governor',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 401 — Provincial Public Service Commission
        $psc = Institution::create([
            'vote_code'        => '401',
            'code'             => 'PSC-NP',
            'finance_code'     => 'PSC-NP',
            'name'             => 'Provincial Public Service Commission',
            'institution_type' => 'commission',
            'address'          => 'Provincial Public Service Commission, Kaithady, Jaffna',
            'email'            => 'psc@np.gov.lk',
            'phone_number'     => '+94 21 222 2401',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Public Service Commission',
            'account_number'   => '7040000401',
            'head_title'       => 'Chairman',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 402 — Provincial Council Secretariat
        $pcs = Institution::create([
            'vote_code'        => '402',
            'code'             => 'PCS-NP',
            'finance_code'     => 'PCS-NP',
            'name'             => 'Provincial Council Secretariat',
            'institution_type' => 'secretariat',
            'address'          => 'Provincial Council Secretariat, Kaithady, Jaffna',
            'email'            => 'council.sec@np.gov.lk',
            'phone_number'     => '+94 21 222 2402',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Council Secretariat',
            'account_number'   => '7040000402',
            'head_title'       => 'Secretary to the Provincial Council',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 403 — Provincial Co-operative Employees Commission
        $coopComm = Institution::create([
            'vote_code'        => '403',
            'code'             => 'CEC-NP',
            'finance_code'     => 'CEC-NP',
            'name'             => 'Provincial Co-operative Employees Commission',
            'institution_type' => 'commission',
            'address'          => 'Co-operative Employees Commission, Jaffna',
            'email'            => 'coopcommission@np.gov.lk',
            'phone_number'     => '+94 21 222 2403',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Provincial Co-operative Employees Commission',
            'account_number'   => '0860000403',
            'head_title'       => 'Chairman',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 410 — Chief Minister's Ministry
        $cm = Institution::create([
            'vote_code'        => '410',
            'code'             => 'CMM-NP',
            'finance_code'     => 'CMM-NP',
            'name'             => "Chief Minister's Ministry",
            'institution_type' => 'ministry',
            'address'          => "Chief Minister's Office, Kaithady, Jaffna",
            'email'            => 'chiefminister@np.gov.lk',
            'phone_number'     => '+94 21 222 2410',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> "Chief Minister's Ministry",
            'account_number'   => '7040000410',
            'head_title'       => 'Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 420 — Chief Secretary's Secretariat
        $cs = Institution::create([
            'vote_code'        => '420',
            'code'             => 'CS-NP',
            'finance_code'     => 'CS-NP',
            'name'             => "Chief Secretary's Secretariat",
            'institution_type' => 'secretariat',
            'address'          => 'A9 Road, Kaithady, Jaffna',
            'email'            => 'chiefsec@np.gov.lk',
            'phone_number'     => '+94 21 222 2420',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Chief Secretary - Northern Province',
            'account_number'   => '7040000420',
            'head_title'       => 'Chief Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 411 — Provincial Ministry of Agriculture
        $magr = Institution::create([
            'vote_code'        => '411',
            'code'             => 'MAGR-NP',
            'finance_code'     => 'MAGR-NP',
            'name'             => 'Provincial Ministry of Agriculture',
            'institution_type' => 'ministry',
            'address'          => 'Kopay, Jaffna, Northern Province',
            'email'            => 'secretary.agri@np.gov.lk',
            'phone_number'     => '+94 21 223 1200',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Secretary - Ministry of Agriculture NP',
            'account_number'   => '7040000411',
            'head_title'       => 'Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 412 — Provincial Ministry of Education, Cultural Affairs & Sports
        $medu = Institution::create([
            'vote_code'        => '412',
            'code'             => 'MEDU-NP',
            'finance_code'     => 'MEDU-NP',
            'name'             => 'Provincial Ministry of Education, Cultural Affairs & Sports',
            'institution_type' => 'ministry',
            'address'          => 'Maruthanarmadam, Jaffna',
            'email'            => 'secretary.edu@np.gov.lk',
            'phone_number'     => '+94 21 224 1500',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Secretary - Ministry of Education NP',
            'account_number'   => '0860000412',
            'head_title'       => 'Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 413 — Provincial Ministry of Health
        $mhlth = Institution::create([
            'vote_code'        => '413',
            'code'             => 'MHLTH-NP',
            'finance_code'     => 'MHLTH-NP',
            'name'             => 'Provincial Ministry of Health',
            'institution_type' => 'ministry',
            'address'          => 'Pannai, Jaffna',
            'email'            => 'secretary.health@np.gov.lk',
            'phone_number'     => '+94 21 222 3344',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Secretary - Ministry of Health NP',
            'account_number'   => '7040000413',
            'head_title'       => 'Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // 414 — Provincial Ministry of Women's Affairs
        $mwom = Institution::create([
            'vote_code'        => '414',
            'code'             => 'MWOM-NP',
            'finance_code'     => 'MWOM-NP',
            'name'             => "Provincial Ministry of Women's Affairs",
            'institution_type' => 'ministry',
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'secretary.women@np.gov.lk',
            'phone_number'     => '+94 21 222 2414',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> "Secretary - Ministry of Women's Affairs NP",
            'account_number'   => '0860000414',
            'head_title'       => 'Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 2: Departments under Chief Minister's Ministry (410)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'vote_code'        => '470',
            'code'             => 'DLG-NP',
            'finance_code'     => 'DLG-NP',
            'name'             => 'Provincial Dept. of Local Government',
            'institution_type' => 'department',
            'parent_id'        => $cm->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'clg@np.gov.lk',
            'phone_number'     => '+94 21 222 2470',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Local Government - NP',
            'account_number'   => '7040000470',
            'head_title'       => 'Commissioner',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '481',
            'code'             => 'DLA-NP',
            'finance_code'     => 'DLA-NP',
            'name'             => 'Provincial Dept. of Land Administration',
            'institution_type' => 'department',
            'parent_id'        => $cm->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'land@np.gov.lk',
            'phone_number'     => '+94 21 222 2481',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Land Administration - NP',
            'account_number'   => '7040000481',
            'head_title'       => 'Commissioner',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '471',
            'code'             => 'DRD-NP',
            'finance_code'     => 'DRD-NP',
            'name'             => 'Provincial Dept. of Rural Development',
            'institution_type' => 'department',
            'parent_id'        => $cm->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'ruraldev@np.gov.lk',
            'phone_number'     => '+94 21 222 2471',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Rural Development - NP',
            'account_number'   => '7040000471',
            'head_title'       => 'Commissioner',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '432',
            'code'             => 'DRoD-NP',
            'finance_code'     => 'DROD-NP',
            'name'             => 'Provincial Dept. of Road Development',
            'institution_type' => 'department',
            'parent_id'        => $cm->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'roaddev@np.gov.lk',
            'phone_number'     => '+94 21 222 2432',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Director - Road Development NP',
            'account_number'   => '7040000432',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '426',
            'code'             => 'DMT-NP',
            'finance_code'     => 'DMT-NP',
            'name'             => 'Provincial Dept. of Motor Traffic',
            'institution_type' => 'department',
            'parent_id'        => $cm->id,
            'address'          => 'Jaffna, Northern Province',
            'email'            => 'motortraffic@np.gov.lk',
            'phone_number'     => '+94 21 222 2426',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Commissioner of Motor Traffic - NP',
            'account_number'   => '0860000426',
            'head_title'       => 'Commissioner',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 3: Departments under Chief Secretary's Secretariat (420)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'vote_code'        => '421',
            'code'             => 'DCSF-NP',
            'finance_code'     => 'DCSF-NP',
            'name'             => 'Office of the Deputy Chief Secretary - Finance',
            'institution_type' => 'office',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'treasury@np.gov.lk',
            'phone_number'     => '+94 21 222 2421',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Deputy Chief Secretary - Finance',
            'account_number'   => '7040000421',
            'head_title'       => 'Deputy Chief Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '421B',
            'code'             => 'BSC-NP',
            'finance_code'     => 'BSC-NP',
            'name'             => 'Budgetary Support Services & Contingent Liabilities',
            'institution_type' => 'office',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'budgetsupport@np.gov.lk',
            'phone_number'     => '+94 21 222 2421',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Budgetary Support Services - NPC',
            'account_number'   => '7040000421',
            'head_title'       => 'Deputy Chief Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '422',
            'code'             => 'DCSP-NP',
            'finance_code'     => 'DCSP-NP',
            'name'             => 'Office of the Deputy Chief Secretary - Planning',
            'institution_type' => 'office',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'planning@np.gov.lk',
            'phone_number'     => '+94 21 222 2422',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Deputy Chief Secretary - Planning NP',
            'account_number'   => '7040000422',
            'head_title'       => 'Deputy Chief Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '423',
            'code'             => 'DCSE-NP',
            'finance_code'     => 'DCSE-NP',
            'name'             => 'Office of the Deputy Chief Secretary - Engineering',
            'institution_type' => 'office',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'engineering@np.gov.lk',
            'phone_number'     => '+94 21 222 2423',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Deputy Chief Secretary - Engineering NP',
            'account_number'   => '7040000423',
            'head_title'       => 'Deputy Chief Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '424',
            'code'             => 'DCSPT-NP',
            'finance_code'     => 'DCSPT-NP',
            'name'             => 'Office of the Deputy Chief Secretary - Personnel Training',
            'institution_type' => 'office',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'personnel@np.gov.lk',
            'phone_number'     => '+94 21 222 2424',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Deputy Chief Secretary - Personnel NP',
            'account_number'   => '7040000424',
            'head_title'       => 'Deputy Chief Secretary',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '425',
            'code'             => 'DPR-NP',
            'finance_code'     => 'DPR-NP',
            'name'             => 'Provincial Dept. of Revenue & Taxes',
            'institution_type' => 'department',
            'parent_id'        => $cs->id,
            'address'          => 'Beach Road, Jaffna',
            'email'            => 'revenue@np.gov.lk',
            'phone_number'     => '+94 21 222 4200',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Provincial Revenue',
            'account_number'   => '7040000425',
            'head_title'       => 'Commissioner',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '430',
            'code'             => 'DB-NP',
            'finance_code'     => 'DB-NP',
            'name'             => 'Provincial Dept. of Buildings',
            'institution_type' => 'department',
            'parent_id'        => $cs->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'buildings@np.gov.lk',
            'phone_number'     => '+94 21 222 2430',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Director - Dept. of Buildings NP',
            'account_number'   => '7040000430',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 4: Departments under Ministry of Agriculture (411)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'vote_code'        => '480',
            'code'             => 'DOA-NP',
            'finance_code'     => 'DOA-NP',
            'name'             => 'Provincial Dept. of Agriculture',
            'institution_type' => 'department',
            'parent_id'        => $magr->id,
            'address'          => 'Thirunelvely, Jaffna',
            'email'            => 'director.agri@np.gov.lk',
            'phone_number'     => '+94 21 222 2500',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Director of Agriculture - NP',
            'account_number'   => '7040000480',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '482',
            'code'             => 'DAPH-NP',
            'finance_code'     => 'DAPH-NP',
            'name'             => 'Provincial Dept. of Animal Production & Health',
            'institution_type' => 'department',
            'parent_id'        => $magr->id,
            'address'          => 'Thirunelvely, Jaffna',
            'email'            => 'daph@np.gov.lk',
            'phone_number'     => '+94 21 222 2800',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Director - Animal Production & Health',
            'account_number'   => '0860000482',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '431',
            'code'             => 'DOI-NP',
            'finance_code'     => 'DOI-NP',
            'name'             => 'Provincial Dept. of Irrigation',
            'institution_type' => 'department',
            'parent_id'        => $magr->id,
            'address'          => 'Vavuniya',
            'email'            => 'irrigation@np.gov.lk',
            'phone_number'     => '+94 24 222 2800',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Director of Irrigation - NP',
            'account_number'   => '7040000431',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 5: Departments under Ministry of Education (412)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'vote_code'        => '460',
            'code'             => 'DOE-NP',
            'finance_code'     => 'DOE-NP',
            'name'             => 'Provincial Department of Education',
            'institution_type' => 'department',
            'parent_id'        => $medu->id,
            'address'          => 'Chundikuli, Jaffna',
            'email'            => 'education@np.gov.lk',
            'phone_number'     => '+94 21 222 3456',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Provincial Director of Education - NP',
            'account_number'   => '7040000460',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '461',
            'code'             => 'DSP-NP',
            'finance_code'     => 'DSP-NP',
            'name'             => 'Provincial Dept. of Sports',
            'institution_type' => 'department',
            'parent_id'        => $medu->id,
            'address'          => 'Jaffna, Northern Province',
            'email'            => 'sports@np.gov.lk',
            'phone_number'     => '+94 21 222 2461',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Director - Dept. of Sports NP',
            'account_number'   => '0860000461',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 6: Departments under Ministry of Health (413)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'vote_code'        => '450',
            'code'             => 'DOH-NP',
            'finance_code'     => 'DOH-NP',
            'name'             => 'Provincial Dept. of Health',
            'institution_type' => 'department',
            'parent_id'        => $mhlth->id,
            'address'          => 'Hospital Road, Jaffna',
            'email'            => 'rdhs.jaffna@np.gov.lk',
            'phone_number'     => '+94 21 222 2255',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Regional Director of Health Services - NP',
            'account_number'   => '7040000450',
            'head_title'       => 'Regional Director of Health Services',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '451',
            'code'             => 'DIM-NP',
            'finance_code'     => 'DIM-NP',
            'name'             => 'Provincial Dept. of Indigenous Medicine',
            'institution_type' => 'department',
            'parent_id'        => $mhlth->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'indigenous@np.gov.lk',
            'phone_number'     => '+94 21 222 4100',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Department of Indigenous Medicine NP',
            'account_number'   => '0860000451',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '441',
            'code'             => 'DPCC-NP',
            'finance_code'     => 'DPCC-NP',
            'name'             => 'Provincial Dept. of Probation & Child Care',
            'institution_type' => 'department',
            'parent_id'        => $mhlth->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'probation@np.gov.lk',
            'phone_number'     => '+94 21 222 2441',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Commissioner of Probation & Child Care - NP',
            'account_number'   => '7040000441',
            'head_title'       => 'Commissioner',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        // ─────────────────────────────────────────────────────────────────────
        // PASS 7: Departments under Ministry of Women's Affairs (414)
        // ─────────────────────────────────────────────────────────────────────

        Institution::create([
            'vote_code'        => '490',
            'code'             => 'DIN-NP',
            'finance_code'     => 'DIN-NP',
            'name'             => 'Provincial Dept. of Industries',
            'institution_type' => 'department',
            'parent_id'        => $mwom->id,
            'address'          => 'Jaffna, Northern Province',
            'email'            => 'industries@np.gov.lk',
            'phone_number'     => '+94 21 222 2490',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Director - Dept. of Industries NP',
            'account_number'   => '0860000490',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '440',
            'code'             => 'DSS-NP',
            'finance_code'     => 'DSS-NP',
            'name'             => 'Provincial Dept. of Social Service',
            'institution_type' => 'department',
            'parent_id'        => $mwom->id,
            'address'          => 'Kaithady, Jaffna',
            'email'            => 'socialservices@np.gov.lk',
            'phone_number'     => '+94 21 222 3900',
            'bank_name'        => 'Bank of Ceylon',
            'bank_account_name'=> 'Director - Department of Social Services',
            'account_number'   => '7040000440',
            'head_title'       => 'Director',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        Institution::create([
            'vote_code'        => '472',
            'code'             => 'DCD-NP',
            'finance_code'     => 'DCD-NP',
            'name'             => 'Provincial Dept. of Co-operative Development',
            'institution_type' => 'department',
            'parent_id'        => $mwom->id,
            'address'          => 'Kopay, Jaffna',
            'email'            => 'coop@np.gov.lk',
            'phone_number'     => '+94 21 223 3100',
            'bank_name'        => "People's Bank",
            'bank_account_name'=> 'Commissioner of Cooperative Development',
            'account_number'   => '0860000472',
            'head_title'       => 'Commissioner',
            'head_name'        => '',
            'is_active'        => true,
        ]);

        $this->command->info('✅ NPC Institutions seeded: ' . Institution::count() . ' records.');
        $this->command->info('   Top-level: ' . Institution::whereNull('parent_id')->count());
        $this->command->info('   Sub-departments: ' . Institution::whereNotNull('parent_id')->count());
    }
}
