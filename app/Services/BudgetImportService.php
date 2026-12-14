<?php

namespace App\Services;

use App\Models\Vote;
use App\Models\Institution;
use App\Models\SubProject;
use App\Models\FinancialHead;
use App\Models\FinancialYear;
use App\Models\BudgetAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use ZipArchive;
use SimpleXMLElement;
use Exception;

class BudgetImportService
{
    /**
     * Preview or parse rows from Sheet6 of the budget Excel file.
     */
    public function parseSheet6(string $filePath, int $limit = 0): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("Budget Excel file not found at: {$filePath}");
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Unable to open Excel archive at: {$filePath}");
        }

        // 1. Read shared strings
        $sharedStrings = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $xml = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
            foreach ($xml->si as $si) {
                $text = '';
                if (isset($si->t)) {
                    $text = (string)$si->t;
                } elseif (isset($si->r)) {
                    foreach ($si->r as $r) {
                        $text .= (string)$r->t;
                    }
                }
                $sharedStrings[] = $text;
            }
        }

        // 2. Locate Sheet6 worksheet XML
        $wbXml = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $sheet6Target = null;
        $relsXml = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));
        $relMap = [];
        foreach ($relsXml->Relationship as $rel) {
            $relMap[(string)$rel['Id']] = (string)$rel['Target'];
        }

        foreach ($wbXml->sheets->sheet as $sheet) {
            $name = (string)$sheet['name'];
            if (strtolower($name) === 'sheet6') {
                $rId = (string)$sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                $sheet6Target = 'xl/' . ($relMap[$rId] ?? 'worksheets/sheet5.xml');
                break;
            }
        }

        if (!$sheet6Target || $zip->locateName($sheet6Target) === false) {
            // Fallback to sheet5.xml or last worksheet
            $sheet6Target = 'xl/worksheets/sheet5.xml';
        }

        $sheetXml = simplexml_load_string($zip->getFromName($sheet6Target));
        $zip->close();

        $rows = [];
        $rowIdx = 0;

        foreach ($sheetXml->sheetData->row as $row) {
            $rowIdx++;
            if ($rowIdx === 1) {
                continue; // Skip header row
            }

            $cells = [];
            foreach ($row->c as $c) {
                $r = (string)$c['r'];
                $col = preg_replace('/[0-9]/', '', $r);
                $val = '';
                if (isset($c->v)) {
                    $raw = (string)$c->v;
                    $t = (string)$c['t'];
                    $val = ($t === 's' && isset($sharedStrings[(int)$raw])) ? $sharedStrings[(int)$raw] : $raw;
                }
                $cells[$col] = $val;
            }

            $head = (int)($cells['A'] ?? 0);
            $prog = (int)($cells['B'] ?? 0);
            $proj = (int)($cells['C'] ?? 0);
            $subProj = (int)($cells['D'] ?? 0);
            $obj = (int)($cells['E'] ?? 0);
            $subObj = (int)($cells['F'] ?? 0);
            $fund = trim((string)($cells['G'] ?? '11'));
            $amount = (float)($cells['H'] ?? 0);
            $objName = trim((string)($cells['I'] ?? ''));
            $type = trim((string)($cells['J'] ?? 'V'));
            $q1 = (float)($cells['K'] ?? 0);
            $q2 = (float)($cells['L'] ?? 0);
            $q3 = (float)($cells['M'] ?? 0);
            $q4 = (float)($cells['N'] ?? 0);

            if (!$head || !$obj) {
                continue;
            }

            $voteCode = sprintf('%03d-%02d-%02d-%03d-%04d-%03d/%s', $head, $prog, $proj, $subProj, $obj, $subObj, $fund);
            $humanDesc = ucwords(str_replace('_', ' ', $objName));

            $rows[] = [
                'row_index' => $rowIdx,
                'head_no' => (string)$head,
                'programme' => (string)$prog,
                'project' => (string)$proj,
                'sub_project' => (string)$subProj,
                'object_code' => (string)$obj,
                'sub_object' => (string)$subObj,
                'funding' => $fund,
                'amount' => $amount,
                'obj_name' => $humanDesc,
                'raw_obj_name' => $objName,
                'type' => $type,
                'budget_q1' => $q1,
                'budget_q2' => $q2,
                'budget_q3' => $q3,
                'budget_q4' => $q4,
                'vote_code' => $voteCode,
            ];

            if ($limit > 0 && count($rows) >= $limit) {
                break;
            }
        }

        return $rows;
    }

    /**
     * Import parsed rows into Votes and BudgetAllocations tables with full institutional mapping.
     */
    public function import(string $filePath, ?int $userId = null, int $year = 2026): array
    {
        $rows = $this->parseSheet6($filePath);

        $institutionsByHead = Institution::all()->keyBy('head_no');
        $subProjectsByCode = SubProject::all()->keyBy('code');
        $financialHeadsByCode = FinancialHead::all()->keyBy('code');

        $fy = FinancialYear::firstOrCreate(
            ['year' => $year],
            [
                'start_date' => "{$year}-01-01",
                'end_date'   => "{$year}-12-31",
                'is_active'  => ($year === 2026),
            ]
        );

        $adminUser = $userId ? User::find($userId) : User::first();
        $adminUserId = $adminUser ? $adminUser->id : 1;

        $stats = [
            'financial_year' => $year,
            'total_rows' => count($rows),
            'imported_votes' => 0,
            'total_allocated_budget' => 0.0,
            'mapped_institutions' => [],
            'unmapped_heads' => [],
        ];

        DB::transaction(function () use (
            $rows,
            $institutionsByHead,
            $subProjectsByCode,
            $financialHeadsByCode,
            $fy,
            $adminUserId,
            $year,
            &$stats
        ) {
            foreach ($rows as $item) {
                $headNo = $item['head_no'];
                $institution = $institutionsByHead->get($headNo);

                if (!$institution) {
                    $stats['unmapped_heads'][$headNo] = ($stats['unmapped_heads'][$headNo] ?? 0) + 1;
                } else {
                    $stats['mapped_institutions'][$headNo] = $institution->name;
                }

                $subProjModel = $subProjectsByCode->get($item['sub_project']);
                if (!$subProjModel) {
                    $subProjModel = SubProject::create([
                        'code' => $item['sub_project'],
                        'name' => 'Sub Project ' . $item['sub_project'],
                        'is_active' => true,
                    ]);
                    $subProjectsByCode->put($item['sub_project'], $subProjModel);
                }

                $financialHead = $financialHeadsByCode->get($item['object_code']);
                if (!$financialHead) {
                    $financialHead = FinancialHead::create([
                        'code' => $item['object_code'],
                        'description' => $item['obj_name'],
                        'is_active' => true,
                    ]);
                    $financialHeadsByCode->put($item['object_code'], $financialHead);
                }

                // Create or update Vote
                $voteData = [
                    'description'         => $item['obj_name'],
                    'is_active'           => true,
                    'head_no'             => $headNo,
                    'programme'           => $item['programme'],
                    'project'             => $item['project'],
                    'sub_project'         => $item['sub_project'],
                    'sub_project_id'      => $subProjModel->id,
                    'object_code'         => $item['object_code'],
                    'sub_object'          => $item['sub_object'],
                    'funding'             => $item['funding'],
                    'vote_type'           => $item['type'],
                    'institution_id'      => $institution ? $institution->id : null,
                ];

                if ($year === 2026) {
                    $voteData['initial_budget_2026'] = $item['amount'];
                    $voteData['budget_q1']           = $item['budget_q1'];
                    $voteData['budget_q2']           = $item['budget_q2'];
                    $voteData['budget_q3']           = $item['budget_q3'];
                    $voteData['budget_q4']           = $item['budget_q4'];
                }

                $vote = Vote::updateOrCreate(
                    ['number' => $item['vote_code']],
                    $voteData
                );

                // Attach to institution via pivot table
                if ($institution) {
                    $institution->votes()->syncWithoutDetaching([$vote->id]);
                }

                // Create or update BudgetAllocation for the target financial year
                $grantType = ((int)$item['object_code'] < 2000) ? 'recurrent' : 'capital';
                $refNo = "BA/{$year}/VOTE-{$vote->id}";

                BudgetAllocation::updateOrCreate(
                    [
                        'financial_year_id' => $fy->id,
                        'vote_id'           => $vote->id,
                        'financial_head_id' => $financialHead->id,
                    ],
                    [
                        'grant_type'         => $grantType,
                        'amount'             => $item['amount'],
                        'reference_no'       => $refNo,
                        'description'        => "{$year} Annual Budget Estimate - " . $item['obj_name'],
                        'status'             => 'approved',
                        'recorded_at'        => "{$year}-01-01",
                        'created_by_user_id' => $adminUserId,
                        'approved_by_user_id'=> $adminUserId,
                        'approved_at'        => "{$year}-01-01 09:00:00",
                    ]
                );

                $stats['imported_votes']++;
                $stats['total_allocated_budget'] += $item['amount'];
            }
        });

        return $stats;
    }
}
