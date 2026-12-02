<?php

namespace App\Console\Commands;

use App\Services\SelfService\SdpMonitoringApiService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncSelfServiceApiCommand extends Command
{
    protected $signature = 'sync:selfservice-api
                            {--start= : Start date (Y-m-d)}
                            {--end= : End date (Y-m-d)}
                            {--days= : Number of days back to sync}
                            {--auto : Smart catch-up from last synced date up to today}
                            {--type=DAILY : Sync type: DAILY, BACKFILL, MANUAL}';

    protected $description = 'Sync Self Service monitoring data from SDP Pusat API';

    public function handle(): int
    {
        $service = new SdpMonitoringApiService();

        $startDate = $this->option('start');
        $endDate = $this->option('end');
        $daysOption = $this->option('days');
        $useAuto = (bool) $this->option('auto');
        $syncType = strtoupper((string) $this->option('type'));

        if (!in_array($syncType, ['DAILY', 'BACKFILL', 'MANUAL'], true)) {
            $syncType = 'DAILY';
        }

        $today = Carbon::today('Asia/Jakarta');

        if ($startDate && $endDate) {
            // Explicit range provided
        } elseif ($startDate && !$endDate) {
            $endDate = $today->format('Y-m-d');
        } elseif (!$startDate && $endDate) {
            $days = max(1, (int) ($daysOption ?: 2));
            $startDate = Carbon::parse($endDate, 'Asia/Jakarta')->subDays($days - 1)->format('Y-m-d');
        } elseif ($daysOption !== null && $daysOption !== '' && !$useAuto) {
            $days = max(1, (int) $daysOption);
            $endDate = $today->format('Y-m-d');
            $startDate = $today->copy()->subDays($days - 1)->format('Y-m-d');
        } else {
            // Default / --auto: smart catch-up from last synced date to today (min 2 days)
            [$startDate, $endDate] = $service->resolveSmartDateRange(2);
        }

        $this->info("====================================");
        $this->info(" Self Service API Sync");
        $this->info("====================================");
        $this->info("Date Range : {$startDate} → {$endDate}");
        $this->info("Sync Type  : {$syncType}");
        $this->info("------------------------------------");

        try {
            $result = $service->syncAndLog(
                $startDate,
                $endDate,
                $syncType,
                function ($offset, $total, $stats, $chunkStart, $chunkEnd) {
                    $pct = $total > 0 ? round(($offset / $total) * 100, 1) : 0;
                    $this->output->write("\r  [{$chunkStart}..{$chunkEnd}] {$offset}/{$total} ({$pct}%) | Total Upserted: {$stats['upserted']}   ");
                }
            );

            $this->newLine();

            if (!($result['synced'] ?? false)) {
                $this->warn("Sync skipped: " . ($result['message'] ?? 'Already running.'));
                return Command::SUCCESS;
            }

            $stats = $result['stats'];
            $duration = $result['duration_seconds'];
            $status = $result['status'];

            $this->info("------------------------------------");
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
        } catch (\Throwable $e) {
            $this->newLine();
            $this->error("Sync FAILED: {$e->getMessage()}");
            return Command::FAILURE;
        }
    }
}
