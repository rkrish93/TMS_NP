<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TodImprestType;

class TodImprestTypeSeeder extends Seeder
{
    public function run(): void
    {
        // ─── 1. Recurrent Imprest ──────────────────────────────────────────
        $recurrent = TodImprestType::firstOrCreate(
            ['code' => 'RECURRENT'],
            [
                'parent_id'   => null,
                'name'        => 'Recurrent Imprest',
                'category'    => TodImprestType::CATEGORY_RECURRENT,
                'description' => 'Recurrent monthly operating, payroll, and maintenance imprests from General Treasury.',
                'is_active'   => true,
                'sort_order'  => 1,
            ]
        );

        $recurrentSubTypes = [
            ['code' => 'REC_TEACHER_SAL',  'name' => 'Teachers Salary Imprest',        'desc' => 'Monthly emoluments and allowances for Provincial teachers.'],
            ['code' => 'REC_STAFF_SAL',    'name' => 'Other Staff Salary Imprest',     'desc' => 'Salaries for provincial non-teaching, administrative, and field staff.'],
            ['code' => 'REC_SAL_ARREARS',  'name' => 'Salary Arrears Imprest',         'desc' => 'Backdated increments, promotion allowances, and arrears.'],
            ['code' => 'REC_ORE',          'name' => 'Other Recurrent Expenditure (ORE)', 'desc' => 'Stationery, utility bills, travelling, postal, and operational supplies.'],
            ['code' => 'REC_MAINTENANCE',  'name' => 'Maintenance Imprest',            'desc' => 'Routine vehicle maintenance, equipment servicing, and building repairs.'],
            ['code' => 'REC_NUTRITION',    'name' => 'Nutrition Imprest',              'desc' => 'Mid-day school meal programs, hospital patient diets, and nutritional supplies.'],
        ];

        foreach ($recurrentSubTypes as $idx => $st) {
            TodImprestType::firstOrCreate(
                ['code' => $st['code']],
                [
                    'parent_id'   => $recurrent->id,
                    'name'        => $st['name'],
                    'category'    => TodImprestType::CATEGORY_RECURRENT,
                    'description' => $st['desc'],
                    'is_active'   => true,
                    'sort_order'  => $idx + 1,
                ]
            );
        }

        // ─── 2. Capital Imprest ────────────────────────────────────────────
        $capital = TodImprestType::firstOrCreate(
            ['code' => 'CAPITAL'],
            [
                'parent_id'   => null,
                'name'        => 'Capital Imprest',
                'category'    => TodImprestType::CATEGORY_CAPITAL,
                'description' => 'Provincial capital development grants, infrastructure improvements, and asset acquisitions.',
                'is_active'   => true,
                'sort_order'  => 2,
            ]
        );

        $capitalSubTypes = [
            ['code' => 'CAP_PSDG',   'name' => 'Provincial Specific Development Grant (PSDG)', 'desc' => 'Provincial capital development works, rural bridges, and major school/hospital buildings.'],
            ['code' => 'CAP_CBG',    'name' => 'Criteria Based Grant (CBG)',                   'desc' => 'Grant allocations determined by provincial socio-economic and demographic criteria.'],
            ['code' => 'CAP_REHAB',  'name' => 'Rehabilitation & Improvement of Assets',      'desc' => 'Major renovation of provincial schools, hospitals, agrarian centers, and roads.'],
            ['code' => 'CAP_EQUIP',  'name' => 'Acquisition of Plant, Machinery & Vehicles',   'desc' => 'Procurement of medical equipment, IT systems, and heavy road machinery.'],
        ];

        foreach ($capitalSubTypes as $idx => $st) {
            TodImprestType::firstOrCreate(
                ['code' => $st['code']],
                [
                    'parent_id'   => $capital->id,
                    'name'        => $st['name'],
                    'category'    => TodImprestType::CATEGORY_CAPITAL,
                    'description' => $st['desc'],
                    'is_active'   => true,
                    'sort_order'  => $idx + 1,
                ]
            );
        }

        // ─── 3. Line Ministry Capital Imprest ──────────────────────────────
        $lineMinistry = TodImprestType::firstOrCreate(
            ['code' => 'LINE_MINISTRY_CAPITAL'],
            [
                'parent_id'   => null,
                'name'        => 'Line Ministry Capital Imprest',
                'category'    => TodImprestType::CATEGORY_LINE_MINISTRY_CAPITAL,
                'description' => 'Direct line ministry funded special development projects and matching grant interventions.',
                'is_active'   => true,
                'sort_order'  => 3,
            ]
        );

        $lineMinistrySubTypes = [
            ['code' => 'LM_CAP_EDU',    'name' => 'Line Ministry Education Special Projects',       'desc' => 'Smart classrooms, science laboratory modernization funded by Ministry of Education.'],
            ['code' => 'LM_CAP_HLTH',   'name' => 'Line Ministry Health & Hospital Infrastructure', 'desc' => 'Emergency care units, dialysis centers, and medical wards funded by Ministry of Health.'],
            ['code' => 'LM_CAP_AGRI',   'name' => 'Line Ministry Agriculture & Irrigation Projects','desc' => 'Minor tank rehabilitation, drip irrigation schemes, and agrarian service centers.'],
            ['code' => 'LM_CAP_ROAD',   'name' => 'Provincial Road Development Projects',          'desc' => 'Central government road network connectivity and rural access roads.'],
            ['code' => 'LM_CAP_MATCH',  'name' => 'Line Ministry Special Matching Grants',          'desc' => 'Co-funded development projects between line ministries and Northern Province.'],
        ];

        foreach ($lineMinistrySubTypes as $idx => $st) {
            TodImprestType::firstOrCreate(
                ['code' => $st['code']],
                [
                    'parent_id'   => $lineMinistry->id,
                    'name'        => $st['name'],
                    'category'    => TodImprestType::CATEGORY_LINE_MINISTRY_CAPITAL,
                    'description' => $st['desc'],
                    'is_active'   => true,
                    'sort_order'  => $idx + 1,
                ]
            );
        }
    }
}
