<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\BudgetImportService;

class Import2026BudgetCommand extends Command
{
    protected $signature = 'budget:import-2026 {--file=C:\Users\vaish\Downloads\2026 Budget.xlsx} {--year=2026}';
    protected $description = 'Import Northern Provincial Council Budget lines from Sheet6 of Excel file for given financial year';

    public function handle(BudgetImportService $service): int
    {
        $filePath = $this->option('file');
        $year = (int)$this->option('year');
        $this->info("Importing Budget for FY {$year} from: {$filePath}...");

        try {
            $stats = $service->import($filePath, null, $year);

            $this->info("✅ Successfully imported {$stats['imported_votes']} votes for FY {$year}!");
            $this->info("💰 Total Allocated Budget: Rs. " . number_format($stats['total_allocated_budget'], 2));
            $this->info("🏛️ Institutions Mapped: " . count($stats['mapped_institutions']) . " / 32");

            if (!empty($stats['unmapped_heads'])) {
                $this->warn("⚠️ Unmapped Heads:");
                foreach ($stats['unmapped_heads'] as $head => $cnt) {
                    $this->warn(" - Head {$head}: {$cnt} rows");
                }
            } else {
                $this->info("🎉 All 32 Heads mapped with 100% precision!");
            }

            return Command::SUCCESS;
        } catch (\Throwable $e) {
            $this->error("Failed to import budget: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
