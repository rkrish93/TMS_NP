<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\SubProject;
use App\Models\FinancialHead;

class SubProjectAndFinancialHeadSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Sub-Projects (Codes 1, 2, 3, 8, 9, 10, 11, 12)
        $subProjects = [
            ['code' => '1', 'name' => 'General Administration & Establishment', 'description' => 'Administration, personnel, utilities, and general recurrent management.'],
            ['code' => '2', 'name' => 'Institutional Operations & Services', 'description' => 'Direct service delivery and institutional operations.'],
            ['code' => '3', 'name' => 'Development Activities & Maintenance', 'description' => 'Maintenance, field development activities, and support services.'],
            ['code' => '8', 'name' => 'Special Projects & Field Programmes', 'description' => 'Specialized field programmes and targeted initiatives.'],
            ['code' => '9', 'name' => 'Provincial Infrastructure Support', 'description' => 'Provincial infrastructure, engineering works, and physical assets.'],
            ['code' => '10', 'name' => 'Public Welfare & Community Support', 'description' => 'Social welfare, community assistance, and public support programmes.'],
            ['code' => '11', 'name' => 'Special Grants & Targeted Initiatives', 'description' => 'Targeted grants, special financial assistance, and priority schemes.'],
            ['code' => '12', 'name' => 'Contingency & Emergency Reserves', 'description' => 'Contingency allocations, disaster relief, and emergency response reserves.'],
        ];

        foreach ($subProjects as $sp) {
            SubProject::updateOrCreate(
                ['code' => $sp['code']],
                [
                    'name' => $sp['name'],
                    'description' => $sp['description'],
                    'is_active' => true,
                ]
            );
        }

        // 2. Seed Financial Heads (Economic Classification Objects)
        $objectHeads = [
            '1001' => 'Salaries and Wages',
            '1002' => 'Overtime and Holiday Payments',
            '1003' => 'Other Allowances',
            '1101' => 'Travelling Domestic',
            '1102' => 'Travelling Foreign',
            '1201' => 'Stationery and Office Requisites',
            '1202' => 'Fuel and Lubricants',
            '1203' => 'Diets and Uniforms',
            '1204' => 'Medical Supplies',
            '1205' => 'Other Supplies',
            '1301' => 'Vehicles Maintenance',
            '1302' => 'Plant, Machinery and Equipment',
            '1303' => 'Buildings and Structures Maintenance',
            '1304' => 'Software Maintenance',
            '1305' => 'Quality Input',
            '1401' => 'Transport Services',
            '1402' => 'Postal and Communication',
            '1403' => 'Electricity and Water',
            '1404' => 'Rents, Rates and Local Taxes',
            '1405' => 'Cleaning and Janitorial Services',
            '1407' => 'Security Services',
            '1409' => 'Other Contractual Services',
            '1501' => 'Welfare Programmes',
            '1503' => 'Public Institutions Transfers',
            '1504' => 'Development Subsidies',
            '1505' => 'Subscriptions and Contributions Fee',
            '1506' => 'Property Loan Interest',
            '1508' => 'Other Transfers',
            '1509' => 'Public Institutions (Other Operational Expenditure)',
            '1701' => 'Losses and Write-Off',
            '1702' => 'Contingency Services',
            '2001' => 'Rehabilitation of Buildings and Structures',
            '2002' => 'Rehabilitation of Plant, Machinery and Equipment',
            '2102' => 'Acquisition of Furniture and Office Equipment',
            '2103' => 'Acquisition of Plant, Machinery and Equipment',
            '2104' => 'Construction of Buildings and Structures',
            '2106' => 'Software Development',
            '2201' => 'Public Institutions Capital Transfers',
            '2202' => 'Development Assistance',
            '2401' => 'Training and Capacity Building',
            '2501' => 'Restructuring Investments',
            '2502' => 'Other Investments',
            '2506' => 'Infrastructure Development',
            '2509' => 'Other Capital Expenditure',
        ];

        foreach ($objectHeads as $code => $desc) {
            FinancialHead::updateOrCreate(
                ['code' => (string)$code],
                ['description' => $desc, 'is_active' => true]
            );
        }
    }
}
