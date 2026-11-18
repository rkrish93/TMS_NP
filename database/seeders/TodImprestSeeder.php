<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\FinancialYear;
use App\Models\Vote;
use App\Models\FinancialHead;
use App\Models\ImprestRequest;
use App\Models\ImprestReceipt;
use App\Models\User;

class TodImprestSeeder extends Seeder
{
    public function run(): void
    {
        $fy = FinancialYear::where('year', 2026)->first() ?? FinancialYear::first();
        $votes = Vote::all()->keyBy('number');
        $heads = FinancialHead::all()->keyBy('code');
        $user = User::where('email', 'admin@npc.gov.lk')->first() ?? User::first();
        $officer = User::where('email', 'officer@npc.gov.lk')->first() ?? User::first();

        if (!$fy || $votes->isEmpty() || $heads->isEmpty()) {
            return;
        }

        if (ImprestRequest::count() === 0) {
            $v301 = $votes->get('301') ?? $votes->first();
            $v302 = $votes->get('302') ?? $votes->first();
            $v303 = $votes->get('303') ?? $votes->first();

            $h1001 = $heads->get('1001') ?? $heads->first();
            $h1003 = $heads->get('1003') ?? $heads->first();

            // 1. Fully Received Requisition from TOD (January General Administration)
            $req1 = ImprestRequest::create([
                'financial_year_id'  => $fy->id,
                'vote_id'            => $v301->id,
                'financial_head_id'  => $h1001->id,
                'month'              => 1,
                'requested_amount'   => 50000000.00,
                'description'        => 'January Recurrent Emoluments & Staff Costs for Northern Provincial General Administration',
                'status'             => ImprestRequest::STATUS_COMPLETED,
                'reference_no'       => 'TOD-REQ/2026/301/0001',
                'submitted_at'       => '2026-01-02',
                'created_by_user_id' => $officer->id,
                'approved_by_user_id'=> $user->id,
                'approved_at'        => '2026-01-08 10:30:00',
                'remarks'            => 'General Treasury approved in full per circular FR 135.',
            ]);

            ImprestReceipt::create([
                'imprest_request_id' => $req1->id,
                'received_amount'    => 50000000.00,
                'reference_no'       => 'TOD-REC/2026/0001',
                'received_at'        => '2026-01-08',
                'receipt_method'     => 'CBSL RTGS Transfer',
                'bank_name'          => 'Bank of Ceylon - Provincial Treasury Account',
                'account_number'     => '7040001234',
                'received_by_user_id'=> $officer->id,
                'remarks'            => 'Central Bank RTGS advice no. CBSL/RTGS/2026/01/9921',
            ]);

            // 2. Partially Received Requisition from TOD (February Education Services)
            $req2 = ImprestRequest::create([
                'financial_year_id'  => $fy->id,
                'vote_id'            => $v302->id,
                'financial_head_id'  => $h1001->id,
                'month'              => 2,
                'requested_amount'   => 120000000.00,
                'description'        => 'February Zonal Teachers & Education Administrative Staff Salaries',
                'status'             => ImprestRequest::STATUS_PARTIAL,
                'reference_no'       => 'TOD-REQ/2026/302/0002',
                'submitted_at'       => '2026-02-01',
                'created_by_user_id' => $officer->id,
                'remarks'            => 'Installment 1 released by TOD; balance scheduled for next week.',
            ]);

            ImprestReceipt::create([
                'imprest_request_id' => $req2->id,
                'received_amount'    => 80000000.00,
                'reference_no'       => 'TOD-REC/2026/0002',
                'received_at'        => '2026-02-06',
                'receipt_method'     => 'CBSL RTGS Transfer',
                'bank_name'          => 'Bank of Ceylon - Provincial Treasury Account',
                'account_number'     => '7040001234',
                'received_by_user_id'=> $officer->id,
                'remarks'            => 'First tranche received: CBSL/RTGS/2026/02/10432. Balance LKR 40M due.',
            ]);

            // 3. Pending Requisition to TOD (March Hospital Medical Supplies)
            ImprestRequest::create([
                'financial_year_id'  => $fy->id,
                'vote_id'            => $v303->id,
                'financial_head_id'  => $h1003->id,
                'month'              => 3,
                'requested_amount'   => 45000000.00,
                'description'        => 'March Emergency Hospital Drugs, Surgical Consumables & Liquid Oxygen Imprest',
                'status'             => ImprestRequest::STATUS_PENDING,
                'reference_no'       => 'TOD-REQ/2026/303/0003',
                'submitted_at'       => now()->subDays(3)->toDateString(),
                'created_by_user_id' => $officer->id,
                'remarks'            => 'Submitted via Treasury electronic portal; awaiting Director General TOD release.',
            ]);
        }
    }
}
