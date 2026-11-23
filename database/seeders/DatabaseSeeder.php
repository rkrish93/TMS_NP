<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use App\Models\Institution;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\Ministry;
use App\Models\BudgetAllocation;
use App\Models\SupplementaryAllocation;
use App\Models\AllocationDistribution;
use App\Models\AllocationRevision;
use App\Models\ApprovalHistory;
use App\Models\AuditLog;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Roles and Permissions (Spatie)
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view-dashboard',
            'view-budget-allocations',
            'manage-budget-allocations',
            'approve-budget-allocations',
            'view-supplementary-allocations',
            'manage-supplementary-allocations',
            'approve-supplementary-allocations',
            'view-allocation-distributions',
            'manage-allocation-distributions',
            'approve-allocation-distributions',
            'manage-allocation-revisions',
            'view-institution-data',
            'view-audit-logs',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $adminRole = Role::firstOrCreate(['name' => 'Provincial Treasury Admin', 'guard_name' => 'web']);
        $adminRole->givePermissionTo(Permission::all());

        $approverRole = Role::firstOrCreate(['name' => 'Approver', 'guard_name' => 'web']);
        $approverRole->givePermissionTo([
            'view-dashboard',
            'view-budget-allocations',
            'approve-budget-allocations',
            'view-supplementary-allocations',
            'approve-supplementary-allocations',
            'view-allocation-distributions',
            'approve-allocation-distributions',
            'view-institution-data',
        ]);

        $officerRole = Role::firstOrCreate(['name' => 'Budget Officer', 'guard_name' => 'web']);
        $officerRole->givePermissionTo([
            'view-dashboard',
            'view-budget-allocations',
            'manage-budget-allocations',
            'view-supplementary-allocations',
            'manage-supplementary-allocations',
            'view-allocation-distributions',
            'manage-allocation-distributions',
            'manage-allocation-revisions',
            'view-institution-data',
        ]);

        $institutionRole = Role::firstOrCreate(['name' => 'Institution User', 'guard_name' => 'web']);
        $institutionRole->givePermissionTo([
            'view-dashboard',
            'view-allocation-distributions',
            'view-institution-data',
        ]);

        // 2. Financial Years
        $fy2026 = FinancialYear::firstOrCreate(
            ['year' => 2026],
            ['start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_active' => true]
        );
        $fy2025 = FinancialYear::firstOrCreate(
            ['year' => 2025],
            ['start_date' => '2025-01-01', 'end_date' => '2025-12-31', 'is_active' => false]
        );

        // 3. 32 Northern Provincial Council Institutions
        $institutionsData = [
            ['code' => 'CS-NP', 'name' => 'Chief Secretariat - Northern Province', 'address' => 'A9 Road, Kaithady, Jaffna'],
            ['code' => 'FD-NP', 'name' => 'Provincial Treasury & Finance Department', 'address' => 'Kaithady, Jaffna'],
            ['code' => 'MEDU-NP', 'name' => 'Ministry of Education, Cultural Affairs & Sports', 'address' => 'Maruthanarmadam, Jaffna'],
            ['code' => 'DOE-JAF', 'name' => 'Department of Education - Jaffna Zone', 'address' => 'Chundikuli, Jaffna'],
            ['code' => 'DOE-KIL', 'name' => 'Department of Education - Kilinochchi Zone', 'address' => 'A9 Road, Kilinochchi'],
            ['code' => 'DOE-MAN', 'name' => 'Department of Education - Mannar Zone', 'address' => 'Station Road, Mannar'],
            ['code' => 'DOE-VAV', 'name' => 'Department of Education - Vavuniya South', 'address' => 'Kandy Road, Vavuniya'],
            ['code' => 'DOE-MUL', 'name' => 'Department of Education - Mullaitivu Zone', 'address' => 'Puthukkudiyiruppu, Mullaitivu'],
            ['code' => 'MHLTH-NP', 'name' => 'Ministry of Health & Indigenous Medicine', 'address' => 'Pannai, Jaffna'],
            ['code' => 'RDHS-JAF', 'name' => 'Regional Directorate of Health Services - Jaffna', 'address' => 'Hospital Road, Jaffna'],
            ['code' => 'RDHS-KIL', 'name' => 'Regional Directorate of Health Services - Kilinochchi', 'address' => 'Kilinochchi Town'],
            ['code' => 'RDHS-MAN', 'name' => 'Regional Directorate of Health Services - Mannar', 'address' => 'Thalvupadu Road, Mannar'],
            ['code' => 'RDHS-VAV', 'name' => 'Regional Directorate of Health Services - Vavuniya', 'address' => 'Rambaikulam, Vavuniya'],
            ['code' => 'RDHS-MUL', 'name' => 'Regional Directorate of Health Services - Mullaitivu', 'address' => 'Mulliyawalai, Mullaitivu'],
            ['code' => 'PGH-NP', 'name' => 'Provincial General Hospital - Vavuniya', 'address' => 'Hospital Road, Vavuniya'],
            ['code' => 'DIM-NP', 'name' => 'Department of Indigenous Medicine', 'address' => 'Kaithady, Jaffna'],
            ['code' => 'MAGR-NP', 'name' => 'Ministry of Agriculture, Livestock & Irrigation', 'address' => 'Kopay, Jaffna'],
            ['code' => 'DOA-NP', 'name' => 'Department of Agriculture - NP', 'address' => 'Thirunelvely, Jaffna'],
            ['code' => 'DAPH-NP', 'name' => 'Department of Animal Production & Health', 'address' => 'Thirunelvely, Jaffna'],
            ['code' => 'DAD-NP', 'name' => 'Department of Agrarian Development', 'address' => 'Kopay, Jaffna'],
            ['code' => 'DOI-NP', 'name' => 'Department of Irrigation - Northern Province', 'address' => 'Vavuniya'],
            ['code' => 'MINF-NP', 'name' => 'Ministry of Infrastructure & Local Government', 'address' => 'Kaithady, Jaffna'],
            ['code' => 'DLG-NP', 'name' => 'Department of Local Government - NP', 'address' => 'Kaithady, Jaffna'],
            ['code' => 'JMC', 'name' => 'Jaffna Municipal Council', 'address' => 'Navalar Road, Jaffna'],
            ['code' => 'UCC', 'name' => 'Urban Council Chavakachcheri', 'address' => 'Kandy Road, Chavakachcheri'],
            ['code' => 'UCPP', 'name' => 'Urban Council Point Pedro', 'address' => 'Main Street, Point Pedro'],
            ['code' => 'UCV', 'name' => 'Urban Council Valvettithurai', 'address' => 'Valvettithurai, Jaffna'],
            ['code' => 'UCVAV', 'name' => 'Urban Council Vavuniya', 'address' => 'Bazaar Street, Vavuniya'],
            ['code' => 'UCMAN', 'name' => 'Urban Council Mannar', 'address' => 'Main Street, Mannar'],
            ['code' => 'DSS-NP', 'name' => 'Department of Social Services - NP', 'address' => 'Kaithady, Jaffna'],
            ['code' => 'DPR-NP', 'name' => 'Department of Provincial Revenue', 'address' => 'Beach Road, Jaffna'],
            ['code' => 'DCD-NP', 'name' => 'Department of Cooperative Development', 'address' => 'Kopay, Jaffna'],
        ];

        $institutions = [];
        foreach ($institutionsData as $idx => $item) {
            $slug = strtolower(str_replace(['-', ' '], ['', ''], $item['code']));
            $institutions[$item['code']] = Institution::firstOrCreate(
                ['head_no' => $item['code']],
                [
                    'name'              => $item['name'],
                    'address'           => $item['address'],
                    'email'             => $slug . '@np.gov.lk',
                    'phone_number'      => '+94 21 222 ' . str_pad(($idx + 1) * 37 % 10000, 4, '0', STR_PAD_LEFT),
                    'bank_name'         => ($idx % 3 === 0) ? "People's Bank" : 'Bank of Ceylon',
                    'bank_account_name' => $item['name'] . ' Official Account',
                    'account_number'    => '704' . str_pad(($idx + 1) * 234567 % 10000000, 7, '0', STR_PAD_LEFT),
                    'is_active'         => true,
                ]
            );
        }

        // 4. Ministries
        $ministriesData = [
            'Chief Ministry & Provincial Public Administration',
            'Ministry of Education, Cultural Affairs & Sports',
            'Ministry of Health & Indigenous Medicine',
            'Ministry of Agriculture, Livestock & Fisheries',
            'Ministry of Local Government, Infrastructure & Housing',
        ];

        $ministries = [];
        foreach ($ministriesData as $mName) {
            $ministries[$mName] = Ministry::firstOrCreate(
                ['name' => $mName],
                ['is_active' => true]
            );
        }

        // 5. Votes
        $votesData = [
            ['number' => '301', 'description' => 'Northern Provincial Council General Administration'],
            ['number' => '302', 'description' => 'Provincial Education Services & Culture'],
            ['number' => '303', 'description' => 'Provincial Health & Medical Services'],
            ['number' => '304', 'description' => 'Agriculture, Animal Production & Irrigation'],
            ['number' => '305', 'description' => 'Local Government & Infrastructure Development'],
        ];

        $votes = [];
        foreach ($votesData as $v) {
            $votes[$v['number']] = Vote::firstOrCreate(
                ['number' => $v['number']],
                ['description' => $v['description'], 'is_active' => true]
            );
        }

        // 6. Financial Heads
        $headsData = [
            ['code' => '1001', 'description' => 'Recurrent - Personal Emoluments & Salaries'],
            ['code' => '1002', 'description' => 'Recurrent - Travelling & Operational Expenses'],
            ['code' => '1003', 'description' => 'Recurrent - Supplies, Maintenance & Utilities'],
            ['code' => '2001', 'description' => 'Capital - Rehabilitation & Improvement of Assets'],
            ['code' => '2002', 'description' => 'Capital - Acquisition of Plant, Machinery & Vehicles'],
            ['code' => '2003', 'description' => 'Capital - Provincial Development Project Grants (PSDG)'],
        ];

        $heads = [];
        foreach ($headsData as $h) {
            $heads[$h['code']] = FinancialHead::firstOrCreate(
                ['code' => $h['code']],
                ['description' => $h['description'], 'is_active' => true]
            );
        }

        // 7. Users with Government Identities
        $adminUser = User::firstOrCreate(
            ['email' => 'admin@npc.gov.lk'],
            [
                'name' => 'K. Sivalingam (Treasury Secretary)',
                'password' => Hash::make('password123'),
                'institution_id' => $institutions['FD-NP']->id,
            ]
        );
        $adminUser->syncRoles(['Provincial Treasury Admin']);

        $approverUser = User::firstOrCreate(
            ['email' => 'approver@npc.gov.lk'],
            [
                'name' => 'S. Thirukumaran (Chief Accounting Officer)',
                'password' => Hash::make('password123'),
                'institution_id' => $institutions['CS-NP']->id,
            ]
        );
        $approverUser->syncRoles(['Approver']);

        $officerUser = User::firstOrCreate(
            ['email' => 'officer@npc.gov.lk'],
            [
                'name' => 'V. Ramanathan (Senior Budget Officer)',
                'password' => Hash::make('password123'),
                'institution_id' => $institutions['FD-NP']->id,
            ]
        );
        $officerUser->syncRoles(['Budget Officer']);

        $instUser1 = User::firstOrCreate(
            ['email' => 'rdhs.jaffna@npc.gov.lk'],
            [
                'name' => 'Dr. A. Ketheswaran (RDHS Jaffna Officer)',
                'password' => Hash::make('password123'),
                'institution_id' => $institutions['RDHS-JAF']->id,
            ]
        );
        $instUser1->syncRoles(['Institution User']);

        $instUser2 = User::firstOrCreate(
            ['email' => 'doe.jaffna@npc.gov.lk'],
            [
                'name' => 'T. John (Zonal Director - Jaffna)',
                'password' => Hash::make('password123'),
                'institution_id' => $institutions['DOE-JAF']->id,
            ]
        );
        $instUser2->syncRoles(['Institution User']);

        // 8. Financial Records for 2026
        // Annual Budget Allocations (Approved)
        $allocationsData = [
            ['vote' => '301', 'head' => '1001', 'ref' => 'BA/2026/301/01', 'amount' => 650000000.00, 'desc' => 'General Administration Personal Emoluments for 2026'],
            ['vote' => '301', 'head' => '1002', 'ref' => 'BA/2026/301/02', 'amount' => 120000000.00, 'desc' => 'Administration Travelling & Operational Costs'],
            ['vote' => '302', 'head' => '1001', 'ref' => 'BA/2026/302/01', 'amount' => 1850000000.00, 'desc' => 'Zonal Education Teachers & Staff Salaries'],
            ['vote' => '302', 'head' => '2001', 'ref' => 'BA/2026/302/02', 'amount' => 450000000.00, 'desc' => 'School Infrastructure Rehabilitation Projects'],
            ['vote' => '303', 'head' => '1001', 'ref' => 'BA/2026/303/01', 'amount' => 1400000000.00, 'desc' => 'Hospital & Medical Officers Emoluments'],
            ['vote' => '303', 'head' => '1003', 'ref' => 'BA/2026/303/02', 'amount' => 380000000.00, 'desc' => 'Drugs, Medical Supplies & Hospital Utilities'],
            ['vote' => '304', 'head' => '2003', 'ref' => 'BA/2026/304/01', 'amount' => 520000000.00, 'desc' => 'Provincial Agrarian & Irrigation Restoration Grants'],
            ['vote' => '305', 'head' => '2003', 'ref' => 'BA/2026/305/01', 'amount' => 680000000.00, 'desc' => 'Local Government Urban Council Works & Road Grants'],
        ];

        $approvedBudgets = [];
        foreach ($allocationsData as $ba) {
            $approvedBudgets[$ba['ref']] = BudgetAllocation::firstOrCreate(
                ['reference_no' => $ba['ref']],
                [
                    'financial_year_id' => $fy2026->id,
                    'vote_id' => $votes[$ba['vote']]->id,
                    'financial_head_id' => $heads[$ba['head']]->id,
                    'amount' => $ba['amount'],
                    'description' => $ba['desc'],
                    'status' => 'approved',
                    'created_by_user_id' => $officerUser->id,
                    'approved_by_user_id' => $approverUser->id,
                    'approved_at' => '2026-01-05 09:30:00',
                    'recorded_at' => '2026-01-02',
                ]
            );
        }

        // Pending / Draft Budget Allocations
        BudgetAllocation::firstOrCreate(
            ['reference_no' => 'BA/2026/301/PEND-01'],
            [
                'financial_year_id' => $fy2026->id,
                'vote_id' => $votes['301']->id,
                'financial_head_id' => $heads['2002']->id,
                'amount' => 85000000.00,
                'description' => 'IT Infrastructure Hardware Upgrade - Pending Review',
                'status' => 'submitted',
                'created_by_user_id' => $officerUser->id,
                'recorded_at' => '2026-02-10',
            ]
        );

        // Supplementary Allocations (Approved: State Treasury & Line Ministries)
        $eduMinistry = $ministries['Ministry of Education, Cultural Affairs & Sports'];
        $agrMinistry = $ministries['Ministry of Agriculture, Livestock & Fisheries'];
        $lgMinistry  = $ministries['Ministry of Local Government, Infrastructure & Housing'];

        $suppData = [
            ['vote' => '303', 'head' => '1003', 'source' => 'treasury', 'ministry_id' => null, 'ref' => 'SA/2026/TR-01', 'amount' => 450000000.00, 'desc' => 'State Treasury Emergency Medical Supplies Supplementary Grant'],
            ['vote' => '302', 'head' => '2001', 'source' => 'ministry', 'ministry_id' => $eduMinistry->id, 'ref' => 'SA/2026/MOE-01', 'amount' => 180000000.00, 'desc' => 'Line Ministry Special Education Laboratory Provision'],
            ['vote' => '304', 'head' => '2003', 'source' => 'ministry', 'ministry_id' => $agrMinistry->id, 'ref' => 'SA/2026/MAG-01', 'amount' => 125000000.00, 'desc' => 'Agricultural Emergency Flood Mitigation Supplementary Support'],
            ['vote' => '305', 'head' => '2003', 'source' => 'treasury', 'ministry_id' => null, 'ref' => 'SA/2026/TR-02', 'amount' => 200000000.00, 'desc' => 'State Treasury Provincial Road Network Special Grant'],
        ];

        $approvedSupp = [];
        foreach ($suppData as $sa) {
            $approvedSupp[$sa['ref']] = SupplementaryAllocation::firstOrCreate(
                ['reference_no' => $sa['ref']],
                [
                    'financial_year_id' => $fy2026->id,
                    'vote_id' => $votes[$sa['vote']]->id,
                    'financial_head_id' => $heads[$sa['head']]->id,
                    'source' => $sa['source'],
                    'ministry_id' => $sa['ministry_id'],
                    'amount' => $sa['amount'],
                    'description' => $sa['desc'],
                    'status' => 'approved',
                    'created_by_user_id' => $officerUser->id,
                    'approved_by_user_id' => $approverUser->id,
                    'approved_at' => '2026-01-20 11:15:00',
                    'received_at' => '2026-01-18',
                ]
            );
        }

        // Pending Supplementary Allocation
        SupplementaryAllocation::firstOrCreate(
            ['reference_no' => 'SA/2026/PEND-02'],
            [
                'financial_year_id' => $fy2026->id,
                'vote_id' => $votes['305']->id,
                'financial_head_id' => $heads['2003']->id,
                'source' => 'ministry',
                'ministry_id' => $lgMinistry->id,
                'amount' => 95000000.00,
                'description' => 'Solid Waste Management Heavy Machinery Supplementary Grant',
                'status' => 'submitted',
                'created_by_user_id' => $officerUser->id,
                'received_at' => '2026-02-14',
            ]
        );

        // Allocation Revisions
        AllocationRevision::firstOrCreate(
            ['budget_allocation_id' => $approvedBudgets['BA/2026/301/02']->id],
            [
                'revised_amount' => 140000000.00,
                'reason' => 'Fuel tariff and travel allowance adjustments per Treasury circular',
                'description' => 'Upward revision of operational costs by LKR 20M',
                'created_by_user_id' => $officerUser->id,
                'revised_at' => '2026-01-25',
            ]
        );

        // Allocation Distributions to the 32 Institutions
        $distributionDist = [
            'CS-NP' => 180000000.00,
            'FD-NP' => 120000000.00,
            'MEDU-NP' => 95000000.00,
            'DOE-JAF' => 450000000.00,
            'DOE-KIL' => 280000000.00,
            'DOE-MAN' => 240000000.00,
            'DOE-VAV' => 290000000.00,
            'DOE-MUL' => 220000000.00,
            'MHLTH-NP' => 110000000.00,
            'RDHS-JAF' => 520000000.00,
            'RDHS-KIL' => 260000000.00,
            'RDHS-MAN' => 210000000.00,
            'RDHS-VAV' => 230000000.00,
            'RDHS-MUL' => 195000000.00,
            'PGH-NP' => 310000000.00,
            'DIM-NP' => 65000000.00,
            'MAGR-NP' => 75000000.00,
            'DOA-NP' => 160000000.00,
            'DAPH-NP' => 115000000.00,
            'DAD-NP' => 90000000.00,
            'DOI-NP' => 140000000.00,
            'MINF-NP' => 70000000.00,
            'DLG-NP' => 85000000.00,
            'JMC' => 240000000.00,
            'UCC' => 95000000.00,
            'UCPP' => 85000000.00,
            'UCV' => 70000000.00,
            'UCVAV' => 135000000.00,
            'UCMAN' => 110000000.00,
            'DSS-NP' => 60000000.00,
            'DPR-NP' => 45000000.00,
            'DCD-NP' => 55000000.00,
        ];

        $sourceBudgetId = $approvedBudgets['BA/2026/301/01']->id;
        $counter = 1;
        foreach ($distributionDist as $instCode => $distAmount) {
            $inst = $institutions[$instCode];
            $ref = sprintf('DIST/2026/%s/%03d', $instCode, $counter++);
            AllocationDistribution::firstOrCreate(
                ['reference_no' => $ref],
                [
                    'institution_id' => $inst->id,
                    'financial_year_id' => $fy2026->id,
                    'vote_id' => $votes['301']->id,
                    'financial_head_id' => $heads['1001']->id,
                    'source_type' => 'budget',
                    'source_allocation_id' => $sourceBudgetId,
                    'amount' => $distAmount,
                    'description' => "Approved Allocation distribution to {$inst->name}",
                    'status' => 'approved',
                    'created_by_user_id' => $officerUser->id,
                    'approved_by_user_id' => $approverUser->id,
                    'approved_at' => '2026-01-28 14:00:00',
                    'distributed_at' => '2026-01-26',
                ]
            );
        }

        // Pending Distribution
        AllocationDistribution::firstOrCreate(
            ['reference_no' => 'DIST/2026/PEND-01'],
            [
                'institution_id' => $institutions['RDHS-JAF']->id,
                'financial_year_id' => $fy2026->id,
                'vote_id' => $votes['303']->id,
                'financial_head_id' => $heads['1003']->id,
                'source_type' => 'budget',
                'source_allocation_id' => $approvedBudgets['BA/2026/303/02']->id,
                'amount' => 45000000.00,
                'description' => 'Supplementary Q1 Drug Consumables Distribution - Awaiting CAO Approval',
                'status' => 'submitted',
                'created_by_user_id' => $officerUser->id,
                'distributed_at' => '2026-02-12',
            ]
        );

        // Approval History Records
        ApprovalHistory::firstOrCreate(
            ['transaction_id' => $approvedBudgets['BA/2026/301/01']->id],
            [
                'approver_user_id' => $approverUser->id,
                'action' => 'approve',
                'comment' => 'Annual budget allocation reviewed and approved according to Provincial Council Statute.',
                'acted_at' => '2026-01-05 09:30:00',
            ]
        );

        ApprovalHistory::firstOrCreate(
            ['transaction_id' => $approvedSupp['SA/2026/TR-01']->id],
            [
                'approver_user_id' => $approverUser->id,
                'action' => 'approve',
                'comment' => 'State Treasury special health allocation sanctioned.',
                'acted_at' => '2026-01-20 11:15:00',
            ]
        );

        // Audit Logs
        AuditLog::firstOrCreate(
            ['action' => 'approve', 'table_name' => 'budget_allocations', 'record_id' => $approvedBudgets['BA/2026/301/01']->id],
            [
                'user_id' => $approverUser->id,
                'new_values' => ['status' => 'approved', 'amount' => 650000000.00],
                'performed_at' => '2026-01-05 09:30:00',
            ]
        );
        AuditLog::firstOrCreate(
            ['action' => 'approve', 'table_name' => 'supplementary_allocations', 'record_id' => $approvedSupp['SA/2026/TR-01']->id],
            [
                'user_id' => $approverUser->id,
                'new_values' => ['status' => 'approved', 'source' => 'treasury', 'amount' => 450000000.00],
                'performed_at' => '2026-01-20 11:15:00',
            ]
        );

        // 9. Imprest Roles & Workflow Seeder
        $this->call(ImprestRoleSeeder::class);

        // 10. Imprest from TOD Seeder (National Treasury Inflows)
        $this->call(TodImprestTypeSeeder::class);
        $this->call(TodImprestSeeder::class);

        // 11. Provincial Grant Allocations (NPC Annual Budget Envelope by Grant Type)
        $this->call(ProvincialGrantAllocationSeeder::class);
    }
}
