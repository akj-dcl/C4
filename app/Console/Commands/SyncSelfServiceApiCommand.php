<?php

namespace App\Console\Commands;

use App\Models\SelfServiceSyncLog;
use App\Services\SelfService\SdpMonitoringApiService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncSelfServiceApiCommand extends Command
{
    protected $signature = 'sync:selfservice-api
                            {--start= : Start date (Y-m-d)}
                            {--end= : End date (Y-m-d)}
                            {--days=2 : Number of days back to sync (default: 2)}
                            {--type=DAILY : Sync type: DAILY, BACKFILL, MANUAL}';

    protected $description = 'Sync Self Service monitoring data from SDP Pusat API';

    public function handle(): int
    {
        $startTime = microtime(true);

        // Determine date range
        $startDate = $this->option('start');
        $endDate = $this->option('end');
        $days = (int)$this->option('days');
        $syncType = strtoupper($this->option('type'));

        if (!in_array($syncType, ['DAILY', 'BACKFILL', 'MANUAL'])) {
            $syncType = 'DAILY';
        }

        if ($startDate && $endDate) {
            // Explicit range provided
        } elseif ($startDate && !$endDate) {
            $endDate = Carbon::today()->format('Y-m-d');
        } elseif (!$startDate && $endDate) {
            $startDate = Carbon::parse($endDate)->subDays($days - 1)->format('Y-m-d');
        } else {
            // Default: last N days
            $endDate = Carbon::today()->format('Y-m-d');
            $startDate = Carbon::today()->subDays($days - 1)->format('Y-m-d');
        }

        $this->info("====================================");
        $this->info(" Self Service API Sync");
        $this->info("====================================");
        $this->info("Date Range : {$startDate} → {$endDate}");
        $this->info("Sync Type  : {$syncType}");
        $this->info("------------------------------------");

        $log = SelfServiceSyncLog::create([
            'sync_type' => $syncType,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'PARTIAL', // Will update on completion
        ]);

        try {
            $service = new SdpMonitoringApiService();

            $stats = $service->syncRange($startDate, $endDate, function ($offset, $total, $stats) {
                $pct = $total > 0 ? round(($offset / $total) * 100, 1) : 0;
                $this->output->write("\r  Fetching... {$offset}/{$total} ({$pct}%) | Upserted: {$stats['upserted']}");
            });

            $this->newLine();
            $this->info("------------------------------------");

            $duration = round(microtime(true) - $startTime, 2);

            $status = empty($stats['errors']) ? 'SUCCESS' : 'PARTIAL';

            // Update log
            $log->update([
                'records_fetched' => $stats['fetched'],
                'records_upserted' => $stats['upserted'],
                'kiosks_upserted' => $stats['kiosks_upserted'],
                'status' => $status,
                'error_message' => !empty($stats['errors']) ? implode("\n", $stats['errors']) : null,
                'duration_seconds' => $duration,
            ]);

            $this->info("  Records Fetched  : {$stats['fetched']}");
            $this->info("  Records Upserted : {$stats['upserted']}");
            $this->info("  Kiosks Upserted  : {$stats['kiosks_upserted']}");
            $this->info("  Skipped          : {$stats['skipped']}");
            $this->info("  Duration         : {$duration}s");
            $this->info("  Status           : {$status}");

            if (!empty($stats['errors'])) {
                $this->warn("  Errors:");
                foreach ($stats['errors'] as $err) {
                    $this->warn("    - {$err}");
                }
            }

            $this->info("====================================");
            $this->info(" Sync completed successfully!");
            $this->info("====================================");

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $duration = round(microtime(true) - $startTime, 2);

            $log->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage(),
                'duration_seconds' => $duration,
            ]);

            $this->error("Sync FAILED: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}

