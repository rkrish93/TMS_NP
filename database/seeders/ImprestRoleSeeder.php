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
use App\Models\AllocationDistribution;
use App\Models\InstitutionImprestRequest;
use App\Models\InstitutionImprestDistribution;

class ImprestRoleSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Imprest Permissions
        $permissions = [
            'view-imprest',
            'request-imprest',
            'certify-imprest',
            'check-imprest-availability',
            'issue-imprest',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // 2. Roles
        $treasuryAdminRole = Role::firstOrCreate(['name' => 'Provincial Treasury Admin', 'guard_name' => 'web']);
        $treasuryAdminRole->givePermissionTo(Permission::all());

        $treasuryUserRole = Role::firstOrCreate(['name' => 'Budget Officer', 'guard_name' => 'web']);
        $treasuryUserRole->givePermissionTo(['view-imprest', 'check-imprest-availability']);

        $altTreasuryUserRole = Role::firstOrCreate(['name' => 'Treasury User', 'guard_name' => 'web']);
        $altTreasuryUserRole->givePermissionTo(['view-imprest', 'check-imprest-availability']);

        $instituteAdminRole = Role::firstOrCreate(['name' => 'Institution Admin', 'guard_name' => 'web']);
        $instituteAdminRole->givePermissionTo(['view-imprest', 'request-imprest', 'certify-imprest', 'view-institution-data']);

        $instituteUserRole = Role::firstOrCreate(['name' => 'Institution User', 'guard_name' => 'web']);
        $instituteUserRole->givePermissionTo(['view-imprest', 'request-imprest', 'view-institution-data']);

        // 3. Find RDHS Jaffna institution (or first available)
        $rdhs = Institution::where('code', 'RDHS-JAF')
            ->orWhere('vote_code', '450')
            ->orWhere('name', 'like', '%Health%')
            ->first() ?? Institution::first();

        // 4. Ensure demo users exist
        // Institute User (Requester)
        $instUser = User::firstOrCreate(
            ['email' => 'rdhs.jaffna@npc.gov.lk'],
            [
                'name' => 'Dr. A. Ketheswaran (RDHS Jaffna Finance Officer)',
                'password' => Hash::make('password123'),
                'institution_id' => $rdhs ? $rdhs->id : null,
            ]
        );
        $instUser->syncRoles(['Institution User']);

        // Institute Admin (Certifier)
        $instAdmin = User::firstOrCreate(
            ['email' => 'rdhs.admin@npc.gov.lk'],
            [
                'name' => 'Dr. N. Sivasambu (RDHS Jaffna Administrative Head)',
                'password' => Hash::make('password123'),
                'institution_id' => $rdhs ? $rdhs->id : null,
            ]
        );
        $instAdmin->syncRoles(['Institution Admin']);

        // Treasury User (Checker)
        $treasuryUser = User::where('email', 'officer@npc.gov.lk')->first();
        if ($treasuryUser) {
            $treasuryUser->syncRoles(['Budget Officer']);
        }

        // Treasury Admin (Issuer)
        $treasuryAdmin = User::where('email', 'admin@npc.gov.lk')->first();
        if ($treasuryAdmin) {
            $treasuryAdmin->syncRoles(['Provincial Treasury Admin']);
        }

        // 5. Seed sample imprest workflow chain if not present
        if (InstitutionImprestRequest::count() === 0 && $rdhs) {
            $fy = FinancialYear::where('year', 2026)->first() ?? FinancialYear::first();
            $vote = Vote::first();
            $head = FinancialHead::first();

            if ($fy && $vote && $head) {
                // Ensure a distribution exists so availability is positive
                $dist = AllocationDistribution::firstOrCreate(
                    [
                        'institution_id'    => $rdhs->id,
                        'financial_year_id' => $fy->id,
                        'vote_id'           => $vote->id,
                        'financial_head_id' => $head->id,
                    ],
                    [
                        'source_type'          => 'budget',
                        'amount'               => 25000000.00,
                        'reference_no'         => 'DIST/2026/' . ($rdhs->code ?? 'RDHS') . '/001',
                        'description'          => 'Initial Q1 Imprest Fund Allocation for RDHS Jaffna',
                        'status'               => 'approved',
                        'created_by_user_id'   => $treasuryUser ? $treasuryUser->id : 1,
                        'approved_by_user_id'  => $treasuryAdmin ? $treasuryAdmin->id : 1,
                        'approved_at'          => now(),
                        'distributed_at'       => now()->subDays(10),
                    ]
                );

                // Sample 1: Completed Full Cycle (Issued)
                $req1 = InstitutionImprestRequest::create([
                    'institution_id'                    => $rdhs->id,
                    'financial_year_id'                 => $fy->id,
                    'vote_id'                           => $vote->id,
                    'financial_head_id'                 => $head->id,
                    'month'                             => 1,
                    'requested_amount'                  => 5000000.00,
                    'description'                       => 'January Recurrent Operating & Utility Expenses for RDHS Field Units',
                    'status'                            => InstitutionImprestRequest::STATUS_ISSUED,
                    'reference_no'                      => 'IMP-REQ/2026/RDHS/0001',
                    'submitted_at'                      => now()->subDays(20),
                    'created_by_user_id'                => $instUser->id,
                    'certified_by_user_id'              => $instAdmin->id,
                    'certified_at'                      => now()->subDays(18),
                    'certifier_remarks'                 => 'Verified against approved work plan and certified for Treasury dispatch.',
                    'verified_by_user_id'               => $treasuryUser ? $treasuryUser->id : 1,
                    'verified_at'                       => now()->subDays(16),
                    'available_balance_at_verification' => 25000000.00,
                    'recommended_amount'                => 5000000.00,
                    'verifier_remarks'                  => 'Allocation verified under Vote ' . $vote->number . '. Sufficient balance available. Recommended in full.',
                    'approved_by_user_id'               => $treasuryAdmin ? $treasuryAdmin->id : 1,
                    'approved_at'                       => now()->subDays(15),
                    'admin_remarks'                     => 'Approved for issuance via Treasury Electronic Fund Transfer.',
                ]);

                InstitutionImprestDistribution::create([
                    'institution_imprest_request_id' => $req1->id,
                    'released_amount'                => 5000000.00,
                    'payment_reference'              => 'IMP-PAY/2026/0001',
                    'payment_method'                 => 'Electronic Fund Transfer (EFT)',
                    'bank_name'                      => $rdhs->bank_name ?: "People's Bank",
                    'account_number'                 => $rdhs->account_number ?: '70400012345',
                    'released_at'                    => now()->subDays(15),
                    'issued_by_user_id'              => $treasuryAdmin ? $treasuryAdmin->id : 1,
                    'remarks'                        => 'Payment processed via Treasury settlement account to official institution account.',
                ]);

                // Sample 2: Stage 3 -> Ready for Treasury Admin Issue
                InstitutionImprestRequest::create([
                    'institution_id'                    => $rdhs->id,
                    'financial_year_id'                 => $fy->id,
                    'vote_id'                           => $vote->id,
                    'financial_head_id'                 => $head->id,
                    'month'                             => 2,
                    'requested_amount'                  => 4500000.00,
                    'description'                       => 'February Medical Consumables & Emergency Transport Fuel Imprest',
                    'status'                            => InstitutionImprestRequest::STATUS_VERIFIED,
                    'reference_no'                      => 'IMP-REQ/2026/RDHS/0002',
                    'submitted_at'                      => now()->subDays(5),
                    'created_by_user_id'                => $instUser->id,
                    'certified_by_user_id'              => $instAdmin->id,
                    'certified_at'                      => now()->subDays(4),
                    'certifier_remarks'                 => 'Certified and forwarded. High priority for clinic supply logistics.',
                    'verified_by_user_id'               => $treasuryUser ? $treasuryUser->id : 1,
                    'verified_at'                       => now()->subDays(2),
                    'available_balance_at_verification' => 20000000.00,
                    'recommended_amount'                => 4500000.00,
                    'verifier_remarks'                  => 'Available balance of LKR 20,000,000 confirms adequate provision. Recommended for Treasury Admin release.',
                ]);

                // Sample 3: Stage 2 -> Certified at Treasury awaiting Treasury User Availability Check
                InstitutionImprestRequest::create([
                    'institution_id'       => $rdhs->id,
                    'financial_year_id'    => $fy->id,
                    'vote_id'              => $vote->id,
                    'financial_head_id'    => $head->id,
                    'month'                => 3,
                    'requested_amount'     => 6000000.00,
                    'description'          => 'March Hospital Maintenance & Routine Repair Imprest Advance',
                    'status'               => InstitutionImprestRequest::STATUS_CERTIFIED,
                    'reference_no'         => 'IMP-REQ/2026/RDHS/0003',
                    'submitted_at'         => now()->subDays(2),
                    'created_by_user_id'   => $instUser->id,
                    'certified_by_user_id' => $instAdmin->id,
                    'certified_at'         => now()->subDay(),
                    'certifier_remarks'    => 'Duly reviewed and endorsed by Regional Director for Treasury fund release.',
                ]);

                // Sample 4: Stage 1 -> Newly Requested by Institute User, awaiting Institute Admin Certification
                InstitutionImprestRequest::create([
                    'institution_id'     => $rdhs->id,
                    'financial_year_id'  => $fy->id,
                    'vote_id'            => $vote->id,
                    'financial_head_id'  => $head->id,
                    'month'              => 4,
                    'requested_amount'   => 3500000.00,
                    'description'        => 'April Special Vaccination Campaign Field Expenses & Allowance Imprest',
                    'status'             => InstitutionImprestRequest::STATUS_SUBMITTED,
                    'reference_no'       => 'IMP-REQ/2026/RDHS/0004',
                    'submitted_at'       => now(),
                    'created_by_user_id' => $instUser->id,
                ]);
            }
        }
    }
}
