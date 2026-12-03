<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Hotel\HotelExcelImportService;

class HotelImportExcelCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hotel:import-excel 
                            {--schedule= : Path to Rooming Allocation Excel (DOC-20261203-WA0007.xlsx)}
                            {--finance= : Path to Vendor Ledgers Excel (KEUANGAN HOTEL 1448H.xlsx)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import hotel schedule rooming and vendor financial ledgers from Excel';

    protected $importService;

    public function __construct(HotelExcelImportService $importService)
    {
        parent::__construct();
        $this->importService = $importService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $schedulePath = $this->option('schedule');
        $financePath = $this->option('finance');

        if (!$schedulePath && !$financePath) {
            $this->error('Please specify at least one file to import via --schedule or --finance.');
            return 1;
        }

        if ($schedulePath) {
            if (!file_exists($schedulePath)) {
                $this->error("Schedule file not found: {$schedulePath}");
            } else {
                $this->info("Importing schedule and rooming allocation from: {$schedulePath}");
                try {
                    $res = $this->importService->importScheduleExcel($schedulePath);
                    $this->info("Schedule imported successfully: {$res['total_groups']} groups, {$res['total_allocations']} allocations, {$res['total_rooms']} rooms.");
                } catch (\Exception $e) {
                    $this->error("Failed to import schedule: " . $e->getMessage());
                }
            }
        }

        if ($financePath) {
            if (!file_exists($financePath)) {
                $this->error("Finance file not found: {$financePath}");
            } else {
                $this->info("Importing vendor ledgers from: {$financePath}");
                try {
                    $res = $this->importService->importFinanceExcel($financePath);
                    $this->info("Finance imported successfully: {$res['total_suppliers']} suppliers, {$res['total_payments']} payments.");
                } catch (\Exception $e) {
                    $this->error("Failed to import finance: " . $e->getMessage());
                }
            }
        }

        return 0;
    }
}
