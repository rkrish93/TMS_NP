<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FinancialYear;
use App\Models\ProvincialGrantAllocation;
use App\Models\User;

class ProvincialGrantAllocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $fy2026 = FinancialYear::firstOrCreate(
            ['year' => 2026],
            ['start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_active' => true]
        );

        $adminUser = User::where('email', 'admin@npc.gov.lk')->first() ?? User::first();
        $approverUser = User::where('email', 'approver@npc.gov.lk')->first() ?? $adminUser;

        $grants = [
            [
                'grant_type'         => ProvincialGrantAllocation::GRANT_BLOCK,
                'grant_name'         => 'Block Grant',
                'amount'             => 40000000000.00,
                'statute_reference'  => 'NP/APPR/2026/01',
                'circular_reference' => 'FC/NPC/2026/01',
                'allocation_date'    => '2026-01-01',
                'description'        => 'Central Government Block Grant for provincial recurrent expenditure, teachers & healthcare staff salaries, ORE, routine maintenance, and public services.',
                'remarks'            => 'Approved under Northern Province Annual Budget Appropriation Statute 2026.',
                'status'             => 'approved',
                'created_by_user_id' => $adminUser->id,
                'approved_by_user_id'=> $approverUser->id,
                'approved_at'        => '2026-01-02 09:00:00',
            ],
            [
                'grant_type'         => ProvincialGrantAllocation::GRANT_PSDG,
                'grant_name'         => 'Province Specific Development Grant (PSDG)',
                'amount'             => 5000000000.00,
                'statute_reference'  => 'NP/APPR/2026/01',
                'circular_reference' => 'FC/NPC/2026/01',
                'allocation_date'    => '2026-01-01',
                'description'        => 'Provincial Specific Development Grant for provincial capital development, school infrastructure upgrades, base hospital facilities, and rural irrigation restoration.',
                'remarks'            => 'Allocated per Finance Commission capital investment recommendations.',
                'status'             => 'approved',
                'created_by_user_id' => $adminUser->id,
                'approved_by_user_id'=> $approverUser->id,
                'approved_at'        => '2026-01-02 09:00:00',
            ],
            [
                'grant_type'         => ProvincialGrantAllocation::GRANT_CBG,
                'grant_name'         => 'Criteria Based Grant (CBG)',
                'amount'             => 2000000000.00,
                'statute_reference'  => 'NP/APPR/2026/01',
                'circular_reference' => 'FC/NPC/2026/01',
                'allocation_date'    => '2026-01-01',
                'description'        => 'Criteria Based Grant allocated across Northern Province districts (Jaffna, Kilinochchi, Mullaitivu, Vavuniya, Mannar) targeting regional deprivation reduction.',
                'remarks'            => 'Formula-based allocation per Finance Commission criteria.',
                'status'             => 'approved',
                'created_by_user_id' => $adminUser->id,
                'approved_by_user_id'=> $approverUser->id,
                'approved_at'        => '2026-01-02 09:00:00',
            ],
            [
                'grant_type'         => ProvincialGrantAllocation::GRANT_OTHER,
                'grant_name'         => 'Other Approved Grants',
                'amount'             => 1000000000.00,
                'statute_reference'  => 'NP/APPR/2026/01',
                'circular_reference' => 'FC/NPC/2026/01',
                'allocation_date'    => '2026-01-01',
                'description'        => 'Other approved Central Government, Line Ministry special capital allocations, and matching grant interventions.',
                'remarks'            => 'Subject to project implementation guidelines by line ministries.',
                'status'             => 'approved',
                'created_by_user_id' => $adminUser->id,
                'approved_by_user_id'=> $approverUser->id,
                'approved_at'        => '2026-01-02 09:00:00',
            ],
        ];

        foreach ($grants as $grant) {
            ProvincialGrantAllocation::updateOrCreate(
                [
                    'financial_year_id' => $fy2026->id,
                    'grant_type'        => $grant['grant_type'],
                ],
                $grant
            );
        }
    }
}
