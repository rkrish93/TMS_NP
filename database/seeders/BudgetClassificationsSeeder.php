<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Programme;
use App\Models\Project;
use App\Models\SubProject;
use App\Models\FinancialYear;

class BudgetClassificationsSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Programmes (26 Official Classification Heads)
        $programmes = [
            ['code' => '3', 'name' => 'General Governance & Provincial Administration', 'description' => 'Provincial executive administration, constitutional offices, and governance management.'],
            ['code' => '8', 'name' => 'Finance, Planning & Resource Allocation', 'description' => 'Treasury operations, provincial budgeting, expenditure control, and macro financial planning.'],
            ['code' => '9', 'name' => 'Education, Cultural Affairs & Sports Ministry Administration', 'description' => 'Ministerial policy formulation, oversight, and inter-departmental co-ordination.'],
            ['code' => '10', 'name' => 'Revenue & Provincial Taxation Services', 'description' => 'Collection of stamp duties, business turnover taxes, and provincial revenue streams.'],
            ['code' => '15', 'name' => 'Provincial Engineering Services & Public Infrastructure', 'description' => 'Engineering advisory, structural assessments, and technical construction supervision.'],
            ['code' => '40', 'name' => 'Land Administration & Spatial Management', 'description' => 'State land alienation, dispute resolution, land registries, and spatial planning.'],
            ['code' => '43', 'name' => 'Agriculture & Agrarian Development', 'description' => 'Crop production, seed certification, pest control, extension services, and farm mechanisation.'],
            ['code' => '44', 'name' => 'Animal Production, Veterinary & Livestock Health', 'description' => 'Livestock breeding, artificial insemination, disease prevention, and veterinary hospital services.'],
            ['code' => '45', 'name' => 'Fisheries & Marine Resources Development', 'description' => 'Inland fisheries development, coastal community support, and aquaculture initiatives.'],
            ['code' => '50', 'name' => 'Provincial Road Infrastructure & Highways', 'description' => 'C and D grade provincial road networks, bridge repairs, maintenance, and civil transport works.'],
            ['code' => '51', 'name' => 'Local Government Oversight & Municipal Administration', 'description' => 'Supervision, auditing, and capacity strengthening of local councils and Pradeshiya Sabhas.'],
            ['code' => '52', 'name' => 'Rural Development, Housing & Settlement Promotion', 'description' => 'Village level development, housing assistance, and community centre rehabilitation.'],
            ['code' => '53', 'name' => 'Social Protection, Probation & Child Care Services', 'description' => 'Child protection institutions, elder care homes, social welfare assistance, and probation.'],
            ['code' => '56', 'name' => 'Industrial Promotion, Textile & Micro Enterprise Support', 'description' => 'Small and medium industry clusters, handloom centres, and entrepreneurship encouragement.'],
            ['code' => '60', 'name' => 'Provincial Health Services & Primary Health Care', 'description' => 'Provincial base hospitals, divisional hospitals, primary medical care units, and clinics.'],
            ['code' => '70', 'name' => 'Indigenous Medicine & Ayurvedic Health Services', 'description' => 'Ayurvedic hospitals, herbal medicine research centres, and traditional wellness clinics.'],
            ['code' => '71', 'name' => 'Environmental Protection & Natural Resource Conservation', 'description' => 'Ecosystem preservation, mangrove restoration, coastal green belts, and environmental audits.'],
            ['code' => '72', 'name' => 'Irrigation Systems & Rural Water Infrastructure', 'description' => 'Minor and medium irrigation tanks, flood protection bunds, channels, and water structures.'],
            ['code' => '73', 'name' => 'Co-operative Development, Audit & Supervisory Services', 'description' => 'Registration, statutory financial audit, and governance oversight of co-operative societies.'],
            ['code' => '80', 'name' => 'General Primary & Secondary School Education', 'description' => 'Provincial schools, teaching personnel, learning facilities, and classroom management.'],
            ['code' => '81', 'name' => 'Educational Quality Assurance & Teacher Professional Development', 'description' => 'Teacher training centres, curriculum delivery support, educational research, and appraisals.'],
            ['code' => '87', 'name' => 'Cultural Affairs, Antiquities & Heritage Preservation', 'description' => 'Promotion of local art, historical monuments, traditional festivals, and cultural centres.'],
            ['code' => '88', 'name' => 'Tourism Promotion & Provincial Hospitality Development', 'description' => 'Tourist attraction signposting, eco-tourism projects, and provincial visitor facilities.'],
            ['code' => '90', 'name' => 'Sports Development, Athletics & Youth Physical Recreation', 'description' => 'Provincial athletic meets, sports grounds maintenance, coaching academies, and gear supplies.'],
            ['code' => '93', 'name' => 'Youth Leadership, Vocational Skills & Empowerment', 'description' => 'Youth empowerment centres, technical apprentice programs, and community volunteer schemes.'],
            ['code' => '95', 'name' => 'Provincial Council Secretariat & Legislative Affairs', 'description' => 'Council sessions, committee proceedings, Hansard publication, and parliamentary services.'],
        ];

        foreach ($programmes as $prog) {
            Programme::updateOrCreate(
                ['code' => $prog['code']],
                [
                    'name' => $prog['name'],
                    'description' => $prog['description'],
                    'is_active' => true,
                ]
            );
        }

        // 2. Seed Projects (Codes 1 - 8)
        $projects = [
            ['code' => '1', 'name' => 'General Administration & Institutional Establishment', 'description' => 'Recurrent operations, overheads, institutional secretarial services, and personnel costs.'],
            ['code' => '2', 'name' => 'Direct Public Service Delivery & Operations', 'description' => 'Frontline public services, divisional offices, field operations, and community outreach.'],
            ['code' => '3', 'name' => 'Facility Maintenance, Repairs & Rehabilitation', 'description' => 'Routine and periodic upkeep of public buildings, vehicle fleets, plant machinery, and structures.'],
            ['code' => '4', 'name' => 'Targeted Sectoral Programmes & Field Extension', 'description' => 'Subject-specific fieldwork, training sessions, demonstration plots, and mobile clinical services.'],
            ['code' => '5', 'name' => 'Capital Development, Civil Works & Asset Acquisition', 'description' => 'Construction of new infrastructure, major expansions, equipment acquisition, and physical capital works.'],
            ['code' => '6', 'name' => 'Financial Grants, Subsidies & Community Assistance', 'description' => 'Allocations disbursed to individuals, community groups, beneficiary packages, and statutory transfers.'],
            ['code' => '7', 'name' => 'Capacity Strengthening, Research & Digital Innovations', 'description' => 'Human resource upskilling, institutional digitisation, software rollouts, and research studies.'],
            ['code' => '8', 'name' => 'Special Strategic Initiatives & Emergency Contingency Reserves', 'description' => 'Disaster recovery, emergency preparedness, provincial priorities, and unallocated provisions.'],
        ];

        foreach ($projects as $proj) {
            Project::updateOrCreate(
                ['code' => $proj['code']],
                [
                    'name' => $proj['name'],
                    'description' => $proj['description'],
                    'is_active' => true,
                ]
            );
        }

        // 3. Ensure Financial Year 2025 is removed and upcoming years (2026, 2027, 2028) exist
        FinancialYear::where('year', 2025)->delete();

        FinancialYear::updateOrCreate(
            ['year' => 2026],
            ['start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_active' => true]
        );
        FinancialYear::updateOrCreate(
            ['year' => 2027],
            ['start_date' => '2027-01-01', 'end_date' => '2027-12-31', 'is_active' => false]
        );
        FinancialYear::updateOrCreate(
            ['year' => 2028],
            ['start_date' => '2028-01-01', 'end_date' => '2028-12-31', 'is_active' => false]
        );
    }
}
