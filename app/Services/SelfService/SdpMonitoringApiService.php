<?php

namespace App\Services\SelfService;

use App\Models\SelfServiceKiosk;
use App\Models\SelfServiceMonitoring;
use App\Models\SelfServiceSyncLog;
use App\Models\Upt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SdpMonitoringApiService
{
    protected string $apiUrl;
    protected string $username;
    protected string $password;
    protected int $pageSize;
    protected int $autoSyncIntervalMinutes;
    protected int $maxCatchupDays;

    public const LOCK_KEY = 'selfservice_api_sync_lock';
    public const LOCK_SECONDS = 300;

    public function __construct()
    {
        $config = config('services.sdp_pusat');
        $this->apiUrl = rtrim($config['api_url'] ?? 'http://10.1.1.251/sdp_pusat/api', '/');
        $this->username = (string) ($config['username'] ?? '');
        $this->password = (string) ($config['password'] ?? '');
        $this->pageSize = 200;
        $this->autoSyncIntervalMinutes = (int) ($config['auto_sync_interval_minutes'] ?? 30);
        $this->maxCatchupDays = (int) ($config['max_catchup_days'] ?? 60);
    }

    /**
     * Get the configured auto-sync interval in minutes.
     */
    public function getAutoSyncIntervalMinutes(): int
    {
        return max(5, $this->autoSyncIntervalMinutes);
    }

    /**
     * Fetch a single page of monitoring data from the API.
     */
    public function fetchPage(string $startDate, string $endDate, int $limit = 200, int $offset = 0): array
    {
        $response = Http::withDigestAuth($this->username, $this->password)
            ->timeout(30)
            ->retry(3, 2000)
            ->get("{$this->apiUrl}/biometrik_monitoring/statistik", [
                'jenis' => 'selfservice',
                'id_kanwil' => '',
                'id_upt' => '',
                'tanggal_awal' => $startDate,
                'tanggal_akhir' => $endDate,
                'limit' => $limit,
                'offset' => $offset,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException(
                "API request failed with status {$response->status()}: {$response->body()}"
            );
        }

        return $response->json() ?? [];
    }

    /**
     * Determine whether data is stale and needs an automatic API sync.
     */
    public function isSyncDue(?int $intervalMinutes = null): bool
    {
        $interval = $intervalMinutes ?? $this->getAutoSyncIntervalMinutes();
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');

        // Backoff 5 minutes if a recent attempt failed (prevents hammering when API/VPN is down)
        $latestLog = SelfServiceSyncLog::latest('id')->first();
        if (
            $latestLog
            && $latestLog->status === 'FAILED'
            && $latestLog->created_at
            && $latestLog->created_at->gt(Carbon::now()->subMinutes(5))
        ) {
            return false;
        }

        // Check latest successful API sync
        $lastSuccess = SelfServiceSyncLog::where('status', 'SUCCESS')
            ->latest('id')
            ->first();

        if (!$lastSuccess) {
            return true;
        }

        $lastEndDate = $lastSuccess->end_date
            ? $lastSuccess->end_date->format('Y-m-d')
            : null;

        // If last sync didn't cover today yet, it's definitely due
        if (!$lastEndDate || $lastEndDate < $today) {
            return true;
        }

        // Otherwise check whether intervalMinutes have elapsed since last sync
        return $lastSuccess->created_at->lte(Carbon::now()->subMinutes($interval));
    }

    /**
     * Calculate the smart catch-up date range from the last synced date up to today.
     * Ensures no missing day gaps even if the server/scheduler was offline for days/weeks.
     *
     * @return array{0: string, 1: string} [startDate, endDate]
     */
    public function resolveSmartDateRange(int $minDays = 2): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $endDate = $today->format('Y-m-d');

        // Prefer the latest successful DAILY/API sync (skip historical single-kanwil Excel manual logs with start_date < 2026)
        $lastApiSync = SelfServiceSyncLog::where('status', 'SUCCESS')
            ->where(function ($q) {
                $q->where('sync_type', 'DAILY')
                  ->orWhere(function ($q2) {
                      $q2->where('sync_type', 'MANUAL')
                         ->whereDate('start_date', '>=', '2026-01-01');
                  });
            })
            ->latest('id')
            ->first();

        $anchorDate = null;
        if ($lastApiSync && $lastApiSync->end_date) {
            $anchorDate = Carbon::parse($lastApiSync->end_date->format('Y-m-d'), 'Asia/Jakarta');
        } else {
            $maxDbDate = SelfServiceMonitoring::max('monitoring_date');
            if ($maxDbDate) {
                $anchorDate = Carbon::parse($maxDbDate, 'Asia/Jakarta');
            }
        }

        $defaultStart = $today->copy()->subDays(max(1, $minDays) - 1);

        if ($anchorDate && $anchorDate->lt($today)) {
            // Overlap by 1 day to catch late-arriving kiosk reports
            $startCarbon = $anchorDate->copy()->subDay();
        } else {
            $startCarbon = $defaultStart;
        }

        // Never go earlier than maxCatchupDays in smart mode
        $earliestAllowed = $today->copy()->subDays($this->maxCatchupDays);
        if ($startCarbon->lt($earliestAllowed)) {
            $startCarbon = $earliestAllowed;
        }

        // Always include at least $minDays
        if ($startCarbon->gt($defaultStart)) {
            $startCarbon = $defaultStart;
        }

        return [$startCarbon->format('Y-m-d'), $endDate];
    }

    /**
     * Run a smart catch-up sync if data is stale, protected by an atomic file lock.
     */
    public function syncIfStale(?int $intervalMinutes = null, bool $force = false, string $syncType = 'DAILY'): array
    {
        if (!$force && !$this->isSyncDue($intervalMinutes)) {
            return [
                'synced' => false,
                'reason' => 'fresh',
                'message' => 'Data sudah up-to-date.',
            ];
        }

        [$startDate, $endDate] = $this->resolveSmartDateRange();

        return $this->syncAndLog($startDate, $endDate, $syncType);
    }

    /**
     * Execute sync for a date range with atomic locking and SelfServiceSyncLog recording.
     */
    public function syncAndLog(
        string $startDate,
        string $endDate,
        string $syncType = 'DAILY',
        ?callable $progressCallback = null
    ): array {
        $lock = Cache::store('file')->lock(self::LOCK_KEY, self::LOCK_SECONDS);

        if (!$lock->get()) {
            return [
                'synced' => false,
                'reason' => 'in_progress',
                'message' => 'Sinkronisasi sedang berjalan di proses lain.',
            ];
        }

        $startTime = microtime(true);
        $validTypes = ['DAILY', 'BACKFILL', 'MANUAL'];
        $syncType = in_array(strtoupper($syncType), $validTypes, true)
            ? strtoupper($syncType)
            : 'DAILY';

        $log = SelfServiceSyncLog::create([
            'sync_type' => $syncType,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'PARTIAL',
        ]);

        try {
            $stats = $this->syncRange($startDate, $endDate, $progressCallback);
            $duration = round(microtime(true) - $startTime, 2);
            $status = empty($stats['errors']) ? 'SUCCESS' : 'PARTIAL';

            $log->update([
                'records_fetched' => $stats['fetched'],
                'records_upserted' => $stats['upserted'],
                'kiosks_upserted' => $stats['kiosks_upserted'],
                'status' => $status,
                'error_message' => !empty($stats['errors']) ? implode("\n", $stats['errors']) : null,
                'duration_seconds' => $duration,
            ]);

            return [
                'synced' => true,
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'duration_seconds' => $duration,
                'stats' => $stats,
                'log' => $log->fresh(),
            ];
        } catch (\Throwable $e) {
            $duration = round(microtime(true) - $startTime, 2);

            $log->update([
                'status' => 'FAILED',
                'error_message' => $e->getMessage(),
                'duration_seconds' => $duration,
            ]);

            Log::error("[SelfService API Sync] Failed ({$startDate} -> {$endDate}): {$e->getMessage()}");

            throw $e;
        } finally {
            $lock->release();
        }
    }

    /**
     * Sync all monitoring data for a given date range.
     * Automatically chunks ranges > 14 days so API responses stay fast and reliable.
     *
     * @return array Summary stats: fetched, upserted, kiosks_upserted, skipped, errors
     */
    public function syncRange(string $startDate, string $endDate, ?callable $progressCallback = null): array
    {
        $stats = [
            'fetched' => 0,
            'upserted' => 0,
            'kiosks_upserted' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

        // Pre-load valid UPT IDs and name map for fast lookup
        $upts = Upt::select('id', 'name')->get();
        $validUptIds = [];
        $uptNameMap = [];
        foreach ($upts as $u) {
            $validUptIds[$u->id] = true;
            $norm = strtolower(trim((string) $u->name));
            if ($norm !== '') {
                $uptNameMap[$norm] = $u->id;
            }
        }

        // Split long ranges into 14-day windows to keep pagination fast & resilient
        $ranges = $this->splitDateRange($startDate, $endDate, 14);

        foreach ($ranges as [$chunkStart, $chunkEnd]) {
            $offset = 0;
            $total = null;

            do {
                $response = $this->fetchPage($chunkStart, $chunkEnd, $this->pageSize, $offset);

                $data = $response['data'] ?? [];
                $total = $total ?? (int) ($response['total'] ?? count($data));
                $fetched = count($data);
                $stats['fetched'] += $fetched;

                if ($fetched === 0) {
                    break;
                }

                // Process in chunks within a transaction for performance
                $chunks = array_chunk($data, 50);
                foreach ($chunks as $chunk) {
                    DB::beginTransaction();
                    try {
                        foreach ($chunk as $record) {
                            $result = $this->upsertRecord($record, $validUptIds, $uptNameMap);
                            if ($result === 'upserted') {
                                $stats['upserted']++;
                            } elseif ($result === 'kiosk_created') {
                                $stats['upserted']++;
                                $stats['kiosks_upserted']++;
                            } elseif ($result === 'skipped') {
                                $stats['skipped']++;
                            }
                        }
                        DB::commit();
                    } catch (\Throwable $e) {
                        DB::rollBack();
                        $errMsg = "Error at {$chunkStart}..{$chunkEnd} offset {$offset}: {$e->getMessage()}";
                        $stats['errors'][] = $errMsg;
                        Log::error("[SelfService API Sync] {$errMsg}");
                    }
                }

                $offset += $fetched;

                if ($progressCallback) {
                    $progressCallback($offset, $total, $stats, $chunkStart, $chunkEnd);
                }
            } while ($offset < $total);
        }

        return $stats;
    }

    /**
     * Split a date range into smaller inclusive windows.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    protected function splitDateRange(string $startDate, string $endDate, int $windowDays = 14): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);

        if ($start->gt($end)) {
            return [[$endDate, $endDate]];
        }

        $ranges = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $windowEnd = $cursor->copy()->addDays($windowDays - 1);
            if ($windowEnd->gt($end)) {
                $windowEnd = $end->copy();
            }
            $ranges[] = [$cursor->format('Y-m-d'), $windowEnd->format('Y-m-d')];
            $cursor = $windowEnd->copy()->addDay();
        }

        return $ranges;
    }

    /**
     * Normalize special UPT naming variations (fallback if ID_UPT is not found).
     */
    protected function normalizeSpecialUpt(string $name): string
    {
        $norm = strtolower(trim($name));
        $pattern1 = '/^lapas\s+(narkotika|perempuan|pemuda|anak)\s+kelas\s+(i|iia|iib|iii)\s+(.*)$/i';
        if (preg_match($pattern1, $norm, $m)) {
            return "lapas kelas {$m[2]} {$m[1]} {$m[3]}";
        }
        $pattern2 = '/^lapas\s+kelas\s+(i|iia|iib|iii)\s+(narkotika|perempuan|pemuda|anak)\s+(.*)$/i';
        if (preg_match($pattern2, $norm, $m)) {
            return "lapas {$m[2]} kelas {$m[1]} {$m[3]}";
        }
        return $norm;
    }

    /**
     * Upsert a single API record into the local database without duplicating Excel-imported rows.
     *
     * @return string 'upserted', 'kiosk_created', or 'skipped'
     */
    protected function upsertRecord(array $record, array $validUptIds, array $uptNameMap): string
    {
        $uptId = (int) ($record['ID_UPT'] ?? 0);
        $kanwilId = (int) ($record['ID_KANWIL'] ?? 0);

        // Skip deleted records
        if (($record['IS_DELETED'] ?? '0') === '1') {
            return 'skipped';
        }

        // Validate UPT exists in local DB (primary: ID_UPT, fallback: normalized name)
        if (!isset($validUptIds[$uptId])) {
            $namaUpt = trim((string) ($record['NAMA_UPT'] ?? ''));
            $normName = strtolower($namaUpt);
            $fallbackId = $uptNameMap[$normName] ?? $uptNameMap[$this->normalizeSpecialUpt($normName)] ?? null;
            if ($fallbackId) {
                $uptId = $fallbackId;
            } else {
                Log::warning("[SelfService API Sync] Unknown UPT ID: {$uptId} ({$namaUpt})");
                return 'skipped';
            }
        }

        $macAddress = trim((string) ($record['MAC_ADDRESS'] ?? ''));
        $monitoringDate = $record['TANGGAL_MONITORING'] ?? null;
        $sourceId = isset($record['ID_MONITORING_APLIKASI_SELFSERVICE']) && $record['ID_MONITORING_APLIKASI_SELFSERVICE'] !== ''
            ? (string) $record['ID_MONITORING_APLIKASI_SELFSERVICE']
            : null;

        if (!$monitoringDate) {
            return 'skipped';
        }

        // Upsert kiosk (by upt_id + mac_address) without regressing last_report_date
        $kioskId = null;
        $kioskCreated = false;
        if ($macAddress !== '') {
            $kiosk = SelfServiceKiosk::firstOrNew([
                'upt_id' => $uptId,
                'mac_address' => $macAddress,
            ]);

            $kioskCreated = !$kiosk->exists;
            $kiosk->ip_address = $record['IP_ADDRESS'] ?? $kiosk->ip_address;
            $kiosk->computer_name = $record['NAMA_KOMPUTER'] ?? $kiosk->computer_name;
            $kiosk->is_active = true;

            $existingLastReport = $kiosk->last_report_date
                ? $kiosk->last_report_date->format('Y-m-d')
                : null;
            if (!$existingLastReport || $monitoringDate >= $existingLastReport) {
                $kiosk->last_report_date = $monitoringDate;
            }

            $kiosk->save();
            $kioskId = $kiosk->id;
        }

        $monitoringData = [
            'upt_id' => $uptId,
            'kanwil_id' => $kanwilId ?: null,
            'self_service_kiosk_id' => $kioskId,
            'monitoring_date' => $monitoringDate,
            'register_count' => (int) ($record['REGISTER_COUNT'] ?? 0),
            'reg_succeed_count' => (int) ($record['REG_SUCCEED_COUNT'] ?? 0),
            'reg_failed_count' => (int) ($record['REG_FAILED_COUNT'] ?? 0),
            'matcher_count' => (int) ($record['MATCHER_COUNT'] ?? 0),
            'matcher_found_count' => (int) ($record['MATCHER_FOUND_COUNT'] ?? 0),
            'matcher_not_found_count' => (int) ($record['MATCHER_NOT_FOUND_COUNT'] ?? 0),
            'matcher_found_double_count' => (int) ($record['MATCHER_FOUND_DOUBLE_COUNT'] ?? 0),
            'original_upt_name' => $record['NAMA_UPT'] ?? null,
            'source_id' => $sourceId,
        ];

        // 1. Try match by source_id first
        $existing = null;
        if ($sourceId) {
            $existing = SelfServiceMonitoring::where('source_id', $sourceId)->first();
        }

        // 2. Fallback: match by composite key (prevents duplicates with Excel-imported rows where source_id is null)
        if (!$existing) {
            $existing = SelfServiceMonitoring::where('upt_id', $uptId)
                ->where('self_service_kiosk_id', $kioskId)
                ->whereDate('monitoring_date', $monitoringDate)
                ->first();
        }

        if ($existing) {
            $existing->update($monitoringData);
        } else {
            SelfServiceMonitoring::create($monitoringData);
        }

        return $kioskCreated ? 'kiosk_created' : 'upserted';
    }
}
