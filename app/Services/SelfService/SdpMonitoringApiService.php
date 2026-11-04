<?php

namespace App\Services\SelfService;

use App\Models\SelfServiceKiosk;
use App\Models\SelfServiceMonitoring;
use App\Models\Upt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SdpMonitoringApiService
{
    protected string $apiUrl;
    protected string $username;
    protected string $password;
    protected int $pageSize;

    public function __construct()
    {
        $config = config('services.sdp_pusat');
        $this->apiUrl = rtrim($config['api_url'], '/');
        $this->username = $config['username'];
        $this->password = $config['password'];
        $this->pageSize = 200;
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

        return $response->json();
    }

    /**
     * Sync all monitoring data for a given date range.
     * Paginates through all results and upserts into local DB.
     *
     * @return array Summary stats: fetched, upserted, kiosks_upserted, skipped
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

        // Pre-load valid UPT IDs for fast lookup
        $validUptIds = Upt::pluck('id')->flip()->toArray();

        $offset = 0;
        $total = null;

        do {
            $response = $this->fetchPage($startDate, $endDate, $this->pageSize, $offset);

            $data = $response['data'] ?? [];
            $total = $total ?? ($response['total'] ?? count($data));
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
                        $result = $this->upsertRecord($record, $validUptIds);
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
                } catch (\Exception $e) {
                    DB::rollBack();
                    $errMsg = "Error at offset {$offset}: {$e->getMessage()}";
                    $stats['errors'][] = $errMsg;
                    Log::error("[SelfService API Sync] {$errMsg}");
                }
            }

            $offset += $fetched;

            if ($progressCallback) {
                $progressCallback($offset, $total, $stats);
            }

        } while ($offset < $total);

        return $stats;
    }

    /**
     * Upsert a single API record into the local database.
     *
     * @return string 'upserted', 'kiosk_created', or 'skipped'
     */
    protected function upsertRecord(array $record, array $validUptIds): string
    {
        $uptId = (int)($record['ID_UPT'] ?? 0);
        $kanwilId = (int)($record['ID_KANWIL'] ?? 0);

        // Skip deleted records
        if (($record['IS_DELETED'] ?? '0') === '1') {
            return 'skipped';
        }

        // Validate UPT exists in local DB
        if (!isset($validUptIds[$uptId])) {
            $namaUpt = $record['NAMA_UPT'] ?? 'N/A';
            Log::warning("[SelfService API Sync] Unknown UPT ID: {$uptId} ({$namaUpt})");
            return 'skipped';
        }

        $macAddress = trim($record['MAC_ADDRESS'] ?? '');
        $monitoringDate = $record['TANGGAL_MONITORING'] ?? null;
        $sourceId = $record['ID_MONITORING_APLIKASI_SELFSERVICE'] ?? null;

        if (!$monitoringDate) {
            return 'skipped';
        }

        // Upsert kiosk (by upt_id + mac_address)
        $kioskId = null;
        $kioskCreated = false;
        if ($macAddress !== '') {
            $kiosk = SelfServiceKiosk::updateOrCreate(
                [
                    'upt_id' => $uptId,
                    'mac_address' => $macAddress,
                ],
                [
                    'ip_address' => $record['IP_ADDRESS'] ?? null,
                    'computer_name' => $record['NAMA_KOMPUTER'] ?? null,
                    'is_active' => true,
                    'last_report_date' => $monitoringDate,
                ]
            );
            $kioskCreated = $kiosk->wasRecentlyCreated;
            $kioskId = $kiosk->id;
        }

        // Upsert monitoring record (by source_id if available, else composite key)
        $monitoringData = [
            'upt_id' => $uptId,
            'kanwil_id' => $kanwilId ?: null,
            'self_service_kiosk_id' => $kioskId,
            'monitoring_date' => $monitoringDate,
            'register_count' => (int)($record['REGISTER_COUNT'] ?? 0),
            'reg_succeed_count' => (int)($record['REG_SUCCEED_COUNT'] ?? 0),
            'reg_failed_count' => (int)($record['REG_FAILED_COUNT'] ?? 0),
            'matcher_count' => (int)($record['MATCHER_COUNT'] ?? 0),
            'matcher_found_count' => (int)($record['MATCHER_FOUND_COUNT'] ?? 0),
            'matcher_not_found_count' => (int)($record['MATCHER_NOT_FOUND_COUNT'] ?? 0),
            'matcher_found_double_count' => (int)($record['MATCHER_FOUND_DOUBLE_COUNT'] ?? 0),
            'original_upt_name' => $record['NAMA_UPT'] ?? null,
            'source_id' => $sourceId,
        ];

        if ($sourceId) {
            // Use source_id as the unique key (most reliable)
            SelfServiceMonitoring::updateOrCreate(
                ['source_id' => $sourceId],
                $monitoringData
            );
        } else {
            // Fallback: composite key
            SelfServiceMonitoring::updateOrCreate(
                [
                    'upt_id' => $uptId,
                    'self_service_kiosk_id' => $kioskId,
                    'monitoring_date' => $monitoringDate,
                ],
                $monitoringData
            );
        }

        return $kioskCreated ? 'kiosk_created' : 'upserted';
    }
}

