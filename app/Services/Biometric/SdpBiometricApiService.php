<?php

namespace App\Services\Biometric;

use App\Models\BiometricDevice;
use App\Models\BiometricMonitoring;
use App\Models\BiometricSyncLog;
use App\Models\Upt;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SdpBiometricApiService
{
    protected string $apiUrl;
    protected string $username;
    protected string $password;
    protected int $pageSize;
    protected int $autoSyncIntervalMinutes;
    protected int $maxCatchupDays;

    public const LOCK_SECONDS = 300;

    /**
     * Supported biometric monitoring modules and their UI metadata.
     */
    public const MODULES = [
        'registrasi' => [
            'jenis' => 'registrasi',
            'title' => 'Monitoring Registrasi',
            'page_title' => 'Registrasi Dashboard',
            'subtitle' => 'Pemantauan aplikasi Biometrik Registrasi & matcher nasional',
            'device_label' => 'Registrasi',
            'source_label' => 'Registrasi SDP · Live API',
            'base_url' => '/monitoring/registrasi',
        ],
        'kunjungan' => [
            'jenis' => 'kunjungan',
            'title' => 'Monitoring Kunjungan',
            'page_title' => 'Kunjungan Dashboard',
            'subtitle' => 'Pemantauan aplikasi Biometrik Kunjungan & matcher nasional',
            'device_label' => 'Kunjungan',
            'source_label' => 'Kunjungan SDP · Live API',
            'base_url' => '/monitoring/kunjungan',
        ],
        'portir' => [
            'jenis' => 'portir',
            'title' => 'Monitoring Portir',
            'page_title' => 'Portir Dashboard',
            'subtitle' => 'Pemantauan aplikasi Biometrik Portir & matcher nasional',
            'device_label' => 'Portir',
            'source_label' => 'Portir SDP · Live API',
            'base_url' => '/monitoring/portir',
        ],
        'sppn' => [
            'jenis' => 'sppn',
            'title' => 'Monitoring SPPN',
            'page_title' => 'SPPN Dashboard',
            'subtitle' => 'Pemantauan aplikasi Biometrik SPPN & matcher nasional',
            'device_label' => 'SPPN',
            'source_label' => 'SPPN SDP · Live API',
            'base_url' => '/monitoring/sppn',
        ],
    ];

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
     * Validate and return normalized jenis key.
     */
    public static function validateJenis(string $jenis): string
    {
        $key = strtolower(trim($jenis));
        if (!isset(self::MODULES[$key])) {
            throw new \InvalidArgumentException("Jenis monitoring tidak dikenal: {$jenis}");
        }
        return $key;
    }

    /**
     * Return module metadata for a valid jenis.
     */
    public static function getModuleMeta(string $jenis): array
    {
        $key = self::validateJenis($jenis);
        return self::MODULES[$key];
    }

    /**
     * Return all supported jenis keys.
     *
     * @return array<int, string>
     */
    public static function supportedJenis(): array
    {
        return array_keys(self::MODULES);
    }

    /**
     * Get the configured auto-sync interval in minutes.
     */
    public function getAutoSyncIntervalMinutes(): int
    {
        return max(5, $this->autoSyncIntervalMinutes);
    }

    /**
     * Fetch a single page of monitoring data from the API for a given jenis.
     */
    public function fetchPage(string $jenis, string $startDate, string $endDate, int $limit = 200, int $offset = 0): array
    {
        $jenis = self::validateJenis($jenis);

        $response = Http::withDigestAuth($this->username, $this->password)
            ->timeout(30)
            ->retry(3, 2000)
            ->get("{$this->apiUrl}/biometrik_monitoring/statistik", [
                'jenis' => $jenis,
                'id_kanwil' => '',
                'id_upt' => '',
                'tanggal_awal' => $startDate,
                'tanggal_akhir' => $endDate,
                'limit' => $limit,
                'offset' => $offset,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException(
                "API request ({$jenis}) failed with status {$response->status()}: {$response->body()}"
            );
        }

        return $response->json() ?? [];
    }

    /**
     * Determine whether data for a given jenis is stale and needs automatic API sync.
     */
    public function isSyncDue(string $jenis, ?int $intervalMinutes = null): bool
    {
        $jenis = self::validateJenis($jenis);
        $interval = $intervalMinutes ?? $this->getAutoSyncIntervalMinutes();
        $today = Carbon::today('Asia/Jakarta')->format('Y-m-d');

        // Backoff 5 minutes if a recent attempt failed
        $latestLog = BiometricSyncLog::where('jenis', $jenis)->latest('id')->first();
        if (
            $latestLog
            && $latestLog->status === 'FAILED'
            && $latestLog->created_at
            && $latestLog->created_at->gt(Carbon::now()->subMinutes(5))
        ) {
            return false;
        }

        $lastSuccess = BiometricSyncLog::where('jenis', $jenis)
            ->where('status', 'SUCCESS')
            ->latest('id')
            ->first();

        if (!$lastSuccess) {
            return true;
        }

        $lastEndDate = $lastSuccess->end_date
            ? $lastSuccess->end_date->format('Y-m-d')
            : null;

        if (!$lastEndDate || $lastEndDate < $today) {
            return true;
        }

        return $lastSuccess->created_at->lte(Carbon::now()->subMinutes($interval));
    }

    /**
     * Calculate the smart catch-up date range for a given jenis.
     * On a brand-new module with no sync history yet, automatically pulls the last 30 days.
     *
     * @return array{0: string, 1: string} [startDate, endDate]
     */
    public function resolveSmartDateRange(string $jenis, int $minDays = 2, int $initialDays = 30): array
    {
        $jenis = self::validateJenis($jenis);
        $today = Carbon::today('Asia/Jakarta');
        $endDate = $today->format('Y-m-d');

        $lastApiSync = BiometricSyncLog::where('jenis', $jenis)
            ->where('status', 'SUCCESS')
            ->latest('id')
            ->first();

        $anchorDate = null;
        if ($lastApiSync && $lastApiSync->end_date) {
            $anchorDate = Carbon::parse($lastApiSync->end_date->format('Y-m-d'), 'Asia/Jakarta');
        } else {
            $maxDbDate = BiometricMonitoring::where('jenis', $jenis)->max('monitoring_date');
            if ($maxDbDate) {
                $anchorDate = Carbon::parse($maxDbDate, 'Asia/Jakarta');
            }
        }

        // First-time sync for an empty module: pull last $initialDays (e.g. 30 days)
        if (!$anchorDate) {
            $startCarbon = $today->copy()->subDays(max(1, $initialDays) - 1);
            return [$startCarbon->format('Y-m-d'), $endDate];
        }

        $defaultStart = $today->copy()->subDays(max(1, $minDays) - 1);

        if ($anchorDate->lt($today)) {
            $startCarbon = $anchorDate->copy()->subDay();
        } else {
            $startCarbon = $defaultStart;
        }

        $earliestAllowed = $today->copy()->subDays($this->maxCatchupDays);
        if ($startCarbon->lt($earliestAllowed)) {
            $startCarbon = $earliestAllowed;
        }

        if ($startCarbon->gt($defaultStart)) {
            $startCarbon = $defaultStart;
        }

        return [$startCarbon->format('Y-m-d'), $endDate];
    }

    /**
     * Run a smart catch-up sync if data is stale for a given jenis.
     */
    public function syncIfStale(string $jenis, ?int $intervalMinutes = null, bool $force = false, string $syncType = 'DAILY'): array
    {
        $jenis = self::validateJenis($jenis);

        if (!$force && !$this->isSyncDue($jenis, $intervalMinutes)) {
            return [
                'synced' => false,
                'reason' => 'fresh',
                'message' => 'Data sudah up-to-date.',
            ];
        }

        [$startDate, $endDate] = $this->resolveSmartDateRange($jenis);

        return $this->syncAndLog($jenis, $startDate, $endDate, $syncType);
    }

    /**
     * Execute sync for a jenis and date range with per-jenis atomic file lock & sync logging.
     */
    public function syncAndLog(
        string $jenis,
        string $startDate,
        string $endDate,
        string $syncType = 'DAILY',
        ?callable $progressCallback = null
    ): array {
        $jenis = self::validateJenis($jenis);
        $lock = Cache::store('file')->lock("biometric_api_sync_lock_{$jenis}", self::LOCK_SECONDS);

        if (!$lock->get()) {
            return [
                'synced' => false,
                'reason' => 'in_progress',
                'message' => "Sinkronisasi {$jenis} sedang berjalan di proses lain.",
            ];
        }

        $startTime = microtime(true);
        $validTypes = ['DAILY', 'BACKFILL', 'MANUAL'];
        $syncType = in_array(strtoupper($syncType), $validTypes, true)
            ? strtoupper($syncType)
            : 'DAILY';

        $log = BiometricSyncLog::create([
            'jenis' => $jenis,
            'sync_type' => $syncType,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'PARTIAL',
        ]);

        try {
            $stats = $this->syncRange($jenis, $startDate, $endDate, $progressCallback);
            $duration = round(microtime(true) - $startTime, 2);
            $status = empty($stats['errors']) ? 'SUCCESS' : 'PARTIAL';

            $log->update([
                'records_fetched' => $stats['fetched'],
                'records_upserted' => $stats['upserted'],
                'devices_upserted' => $stats['devices_upserted'],
                'status' => $status,
                'error_message' => !empty($stats['errors']) ? implode("\n", $stats['errors']) : null,
                'duration_seconds' => $duration,
            ]);

            return [
                'synced' => true,
                'jenis' => $jenis,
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

            Log::error("[Biometric API Sync:{$jenis}] Failed ({$startDate} -> {$endDate}): {$e->getMessage()}");

            throw $e;
        } finally {
            $lock->release();
        }
    }

    /**
     * Sync all monitoring data for a jenis and date range (chunked per 14 days).
     */
    public function syncRange(string $jenis, string $startDate, string $endDate, ?callable $progressCallback = null): array
    {
        $jenis = self::validateJenis($jenis);

        $stats = [
            'fetched' => 0,
            'upserted' => 0,
            'devices_upserted' => 0,
            'skipped' => 0,
            'errors' => [],
        ];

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

        $ranges = $this->splitDateRange($startDate, $endDate, 14);

        foreach ($ranges as [$chunkStart, $chunkEnd]) {
            $offset = 0;
            $total = null;

            do {
                $response = $this->fetchPage($jenis, $chunkStart, $chunkEnd, $this->pageSize, $offset);

                $data = $response['data'] ?? [];
                $total = $total ?? (int) ($response['total'] ?? count($data));
                $fetched = count($data);
                $stats['fetched'] += $fetched;

                if ($fetched === 0) {
                    break;
                }

                $chunks = array_chunk($data, 50);
                foreach ($chunks as $chunk) {
                    DB::beginTransaction();
                    try {
                        foreach ($chunk as $record) {
                            $result = $this->upsertRecord($jenis, $record, $validUptIds, $uptNameMap);
                            if ($result === 'upserted') {
                                $stats['upserted']++;
                            } elseif ($result === 'device_created') {
                                $stats['upserted']++;
                                $stats['devices_upserted']++;
                            } elseif ($result === 'skipped') {
                                $stats['skipped']++;
                            }
                        }
                        DB::commit();
                    } catch (\Throwable $e) {
                        DB::rollBack();
                        $errMsg = "Error ({$jenis}) at {$chunkStart}..{$chunkEnd} offset {$offset}: {$e->getMessage()}";
                        $stats['errors'][] = $errMsg;
                        Log::error("[Biometric API Sync:{$jenis}] {$errMsg}");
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
     * Split a date range into inclusive windows.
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
     * Normalize special UPT naming variations (fallback if ID_UPT is missing).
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
     * Flexibly extract the monitoring primary ID across different SDP jenis schemas
     * (e.g. ID_MONITORING_APLIKASI_REGISTRASI, ID_MONITORING_APLIKASI_KUNJUNGAN, etc.).
     */
    protected function extractSourceId(array $record, string $jenis): ?string
    {
        $upperJenis = strtoupper($jenis);
        $candidates = [
            "ID_MONITORING_APLIKASI_{$upperJenis}",
            "ID_MONITORING_{$upperJenis}",
            'ID_MONITORING_APLIKASI_SELFSERVICE',
            'ID_MONITORING_BIOMETRIK',
            'ID_MONITORING_APLIKASI',
            'ID_MONITORING',
        ];

        foreach ($candidates as $key) {
            if (isset($record[$key]) && $record[$key] !== '' && $record[$key] !== null) {
                return (string) $record[$key];
            }
        }

        foreach ($record as $key => $val) {
            if (is_string($key) && str_starts_with(strtoupper($key), 'ID_MONITORING') && $val !== '' && $val !== null) {
                return (string) $val;
            }
        }

        return null;
    }

    /**
     * Upsert a single API record into biometric_devices & biometric_monitorings.
     */
    protected function upsertRecord(string $jenis, array $record, array $validUptIds, array $uptNameMap): string
    {
        $uptId = (int) ($record['ID_UPT'] ?? 0);
        $kanwilId = (int) ($record['ID_KANWIL'] ?? 0);

        if (($record['IS_DELETED'] ?? '0') === '1') {
            return 'skipped';
        }

        if (!isset($validUptIds[$uptId])) {
            $namaUpt = trim((string) ($record['NAMA_UPT'] ?? ''));
            $normName = strtolower($namaUpt);
            $fallbackId = $uptNameMap[$normName] ?? $uptNameMap[$this->normalizeSpecialUpt($normName)] ?? null;
            if ($fallbackId) {
                $uptId = $fallbackId;
            } else {
                Log::warning("[Biometric API Sync:{$jenis}] Unknown UPT ID: {$uptId} ({$namaUpt})");
                return 'skipped';
            }
        }

        $macAddress = trim((string) ($record['MAC_ADDRESS'] ?? ''));
        $monitoringDate = $record['TANGGAL_MONITORING'] ?? null;
        $sourceId = $this->extractSourceId($record, $jenis);

        if (!$monitoringDate) {
            return 'skipped';
        }

        // Upsert biometric device (per jenis + upt_id + mac_address)
        $deviceId = null;
        $deviceCreated = false;
        $effectiveMac = $macAddress !== '' ? $macAddress : ('UNKNOWN-' . ($record['NAMA_KOMPUTER'] ?? $uptId));

        $device = BiometricDevice::firstOrNew([
            'jenis' => $jenis,
            'upt_id' => $uptId,
            'mac_address' => $effectiveMac,
        ]);

        $deviceCreated = !$device->exists;
        $device->ip_address = $record['IP_ADDRESS'] ?? $device->ip_address;
        $device->computer_name = $record['NAMA_KOMPUTER'] ?? $device->computer_name;
        $device->is_active = true;

        $existingLastReport = $device->last_report_date
            ? $device->last_report_date->format('Y-m-d')
            : null;
        if (!$existingLastReport || $monitoringDate >= $existingLastReport) {
            $device->last_report_date = $monitoringDate;
        }

        $device->save();
        $deviceId = $device->id;

        $monitoringData = [
            'jenis' => $jenis,
            'upt_id' => $uptId,
            'kanwil_id' => $kanwilId ?: null,
            'biometric_device_id' => $deviceId,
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

        $existing = null;
        if ($sourceId) {
            $existing = BiometricMonitoring::where('jenis', $jenis)
                ->where('source_id', $sourceId)
                ->first();
        }

        if (!$existing) {
            $existing = BiometricMonitoring::where('jenis', $jenis)
                ->where('upt_id', $uptId)
                ->where('biometric_device_id', $deviceId)
                ->whereDate('monitoring_date', $monitoringDate)
                ->first();
        }

        if ($existing) {
            $existing->update($monitoringData);
        } else {
            BiometricMonitoring::create($monitoringData);
        }

        return $deviceCreated ? 'device_created' : 'upserted';
    }
}
