<?php

namespace App\Console\Commands;

use App\Services\Biometric\SdpBiometricApiService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncBiometricApiCommand extends Command
{
    protected $signature = 'sync:biometric-api
                            {jenis=all : Jenis monitoring: all, registrasi, kunjungan, portir, sppn}
                            {--start= : Start date (Y-m-d)}
                            {--end= : End date (Y-m-d)}
                            {--days= : Number of days back to sync}
                            {--auto : Smart catch-up from last synced date up to today}
                            {--type=DAILY : Sync type: DAILY, BACKFILL, MANUAL}';

    protected $description = 'Sync biometric monitoring data (registrasi, kunjungan, portir, sppn) from SDP Pusat API';

    public function handle(): int
    {
        $service = new SdpBiometricApiService();
        $jenisArg = strtolower(trim((string) $this->argument('jenis')));

        if ($jenisArg === 'all') {
            $targets = SdpBiometricApiService::supportedJenis();
        } else {
            try {
                $targets = [SdpBiometricApiService::validateJenis($jenisArg)];
            } catch (\InvalidArgumentException $e) {
                $this->error($e->getMessage());
                $this->line('Pilihan valid: all, ' . implode(', ', SdpBiometricApiService::supportedJenis()));
                return Command::FAILURE;
            }
        }

        $startOption = $this->option('start');
        $endOption = $this->option('end');
        $daysOption = $this->option('days');
        $useAuto = (bool) $this->option('auto');
        $syncType = strtoupper((string) $this->option('type'));

        if (!in_array($syncType, ['DAILY', 'BACKFILL', 'MANUAL'], true)) {
            $syncType = 'DAILY';
        }

        $today = Carbon::today('Asia/Jakarta');
        $hasFailure = false;

        foreach ($targets as $jenis) {
            if ($startOption && $endOption) {
                $startDate = $startOption;
                $endDate = $endOption;
            } elseif ($startOption && !$endOption) {
                $startDate = $startOption;
                $endDate = $today->format('Y-m-d');
            } elseif (!$startOption && $endOption) {
                $days = max(1, (int) ($daysOption ?: 2));
                $endDate = $endOption;
                $startDate = Carbon::parse($endDate, 'Asia/Jakarta')->subDays($days - 1)->format('Y-m-d');
            } elseif ($daysOption !== null && $daysOption !== '' && !$useAuto) {
                $days = max(1, (int) $daysOption);
                $endDate = $today->format('Y-m-d');
                $startDate = $today->copy()->subDays($days - 1)->format('Y-m-d');
            } else {
                [$startDate, $endDate] = $service->resolveSmartDateRange($jenis, 2, 30);
            }

            $meta = SdpBiometricApiService::getModuleMeta($jenis);
            $this->info("====================================");
            $this->info(" Biometric API Sync: {$meta['title']} ({$jenis})");
            $this->info("====================================");
            $this->info("Date Range : {$startDate} → {$endDate}");
            $this->info("Sync Type  : {$syncType}");
            $this->info("------------------------------------");

            try {
                $result = $service->syncAndLog(
                    $jenis,
                    $startDate,
                    $endDate,
                    $syncType,
                    function ($offset, $total, $stats, $chunkStart, $chunkEnd) {
                        $pct = $total > 0 ? round(($offset / $total) * 100, 1) : 0;
                        $this->output->write("\r  [{$chunkStart}..{$chunkEnd}] {$offset}/{$total} ({$pct}%) | Upserted: {$stats['upserted']}   ");
                    }
                );

                $this->newLine();

                if (!($result['synced'] ?? false)) {
                    $this->warn("  Skipped: " . ($result['message'] ?? 'Already running.'));
                    continue;
                }

                $stats = $result['stats'];
                $this->info("  Records Fetched  : {$stats['fetched']}");
                $this->info("  Records Upserted : {$stats['upserted']}");
                $this->info("  Devices Upserted : {$stats['devices_upserted']}");
                $this->info("  Skipped          : {$stats['skipped']}");
                $this->info("  Duration         : {$result['duration_seconds']}s");
                $this->info("  Status           : {$result['status']}");

                if (!empty($stats['errors'])) {
                    $this->warn("  Errors:");
                    foreach ($stats['errors'] as $err) {
                        $this->warn("    - {$err}");
                    }
                }
            } catch (\Throwable $e) {
                $hasFailure = true;
                $this->newLine();
                $this->error("  Sync {$jenis} FAILED: {$e->getMessage()}");
            }
        }

        $this->info("====================================");
        $this->info($hasFailure ? " Sync finished with errors." : " All biometric syncs completed!");
        $this->info("====================================");

        return $hasFailure ? Command::FAILURE : Command::SUCCESS;
    }
}
