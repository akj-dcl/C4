<?php

namespace App\Http\Controllers;

use App\Models\BiometricDevice;
use App\Models\BiometricMonitoring;
use App\Models\BiometricSyncLog;
use App\Models\Kanwil;
use App\Models\Upt;
use App\Services\Biometric\SdpBiometricApiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class BiometricMonitoringDashboardController extends Controller
{
    public function index(Request $request, string $jenis)
    {
        $jenis = SdpBiometricApiService::validateJenis($jenis);
        $meta = SdpBiometricApiService::getModuleMeta($jenis);
        $deviceLabel = $meta['device_label'];

        $kanwilId = $request->input('kanwil_id');
        $uptId = $request->input('upt_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $latestMonitoringDate = BiometricMonitoring::where('jenis', $jenis)->max('monitoring_date')
            ?: Carbon::today('Asia/Jakarta')->format('Y-m-d');

        // Default rentang tanggal (Januari tahun data terbaru s/d data monitoring terbaru)
        if (!$startDate && !$endDate) {
            $year = date('Y', strtotime($latestMonitoringDate));
            $startDate = "{$year}-01-01";
            $endDate = $latestMonitoringDate;
        } elseif (!$startDate) {
            $startDate = date('Y-01-01', strtotime($endDate));
        } elseif (!$endDate) {
            $endDate = $latestMonitoringDate;
        }

        // Base UPT Query (Kecuali BAPAS, RUPBASAN, dan CABANG RUTAN — sama persis dengan Self Service)
        $baseUptQuery = Upt::where('jenis_upts_id', '!=', 1)
            ->where('name', 'not like', '%RUPBASAN%')
            ->where('name', 'not like', '%CABANG RUTAN%')
            ->where('name', 'not like', '%CABRUTAN%');

        if ($kanwilId) {
            $baseUptQuery->where('kanwil_id', $kanwilId);
        }
        if ($uptId) {
            $baseUptQuery->where('id', $uptId);
        }

        $eligibleUptIds = (clone $baseUptQuery)->pluck('id');
        $totalEligibleUpt = $eligibleUptIds->count();

        // Monitoring Base Query
        $monitoringQuery = BiometricMonitoring::where('jenis', $jenis)
            ->whereIn('upt_id', $eligibleUptIds);
        if ($startDate) {
            $monitoringQuery->whereDate('monitoring_date', '>=', $startDate);
        }
        if ($endDate) {
            $monitoringQuery->whereDate('monitoring_date', '<=', $endDate);
        }

        // Deteksi otomatis apakah modul ini memakai matcher_count atau register_count
        $metricProbe = (clone $monitoringQuery)->select(
            DB::raw('COALESCE(SUM(matcher_count), 0) as sum_matcher'),
            DB::raw('COALESCE(SUM(register_count), 0) as sum_register')
        )->first();

        $useRegisterMetrics = ((int) ($metricProbe->sum_matcher ?? 0) === 0)
            && ((int) ($metricProbe->sum_register ?? 0) > 0);

        $totalCol = $useRegisterMetrics ? 'register_count' : 'matcher_count';
        $foundCol = $useRegisterMetrics ? 'reg_succeed_count' : 'matcher_found_count';
        $notFoundCol = $useRegisterMetrics ? 'reg_failed_count' : 'matcher_not_found_count';
        $doubleExpr = $useRegisterMetrics ? '0' : 'SUM(matcher_found_double_count)';

        // Hitung total aktivitas per UPT dalam periode terpilih
        $uptLoginMap = (clone $monitoringQuery)
            ->select('upt_id', DB::raw("SUM({$totalCol}) as total_login"), DB::raw('SUM(matcher_count + register_count) as total_activity'))
            ->groupBy('upt_id')
            ->get()
            ->keyBy('upt_id');

        // UPT yang memiliki catatan perangkat di sistem untuk jenis ini
        $uptsWithDeviceRecord = BiometricDevice::where('jenis', $jenis)
            ->whereIn('upt_id', $eligibleUptIds)
            ->pluck('upt_id')
            ->unique();

        // 1. Berjalan (Punya perangkat DAN Total Aktivitas > 0 di periode terpilih)
        // 2. Tidak Berjalan (Punya perangkat TAPI Total Aktivitas = 0 di periode terpilih)
        // 3. Tidak Memiliki {DeviceLabel} (Tidak punya catatan perangkat di sistem)
        $activeDeviceUptIds = collect();
        $inactiveDeviceUptIds = collect();
        $noDeviceUptIds = collect();

        foreach ($eligibleUptIds as $uId) {
            $hasDevice = $uptsWithDeviceRecord->contains($uId);
            $activityCount = (int) ($uptLoginMap->get($uId)->total_activity ?? 0);

            if ($hasDevice) {
                if ($activityCount > 0) {
                    $activeDeviceUptIds->push($uId);
                } else {
                    $inactiveDeviceUptIds->push($uId);
                }
            } else {
                $noDeviceUptIds->push($uId);
            }
        }

        $totalActiveUpt = $activeDeviceUptIds->count();
        $totalInactiveUpt = $inactiveDeviceUptIds->count();
        $totalNoDevice = $noDeviceUptIds->count();

        // Build list & Kanwil grouping for two-level modal
        $uptsForModal = (clone $baseUptQuery)->with('kanwil:id,name')->orderBy('name')->get();
        $activeGroups = [];
        $inactiveGroups = [];
        $noKioskGroups = [];
        $activeUptsList = [];
        $inactiveUptsList = [];
        $noKioskUptsList = [];

        foreach ($uptsForModal as $upt) {
            $uId = $upt->id;
            $hasDevice = $uptsWithDeviceRecord->contains($uId);
            $rowMetric = $uptLoginMap->get($uId);
            $loginCount = (int) ($rowMetric->total_login ?? 0);
            $activityCount = (int) ($rowMetric->total_activity ?? 0);
            $kId = $upt->kanwil_id ?? 0;
            $kName = $upt->kanwil ? $upt->kanwil->name : 'Tanpa Kanwil';

            $uptData = [
                'id' => $upt->id,
                'name' => $upt->name,
                'kanwil_id' => $kId,
                'kanwil_name' => $kName,
                'total_login' => $loginCount,
            ];

            if ($hasDevice && $activityCount > 0) {
                $uptData['status'] = 'Berjalan';
                $activeUptsList[] = $uptData;

                if (!isset($activeGroups[$kId])) {
                    $activeGroups[$kId] = [
                        'kanwil_id' => $kId,
                        'kanwil_name' => $kName,
                        'count' => 0,
                        'upts' => [],
                    ];
                }
                $activeGroups[$kId]['count']++;
                $activeGroups[$kId]['upts'][] = $uptData;
            } elseif ($hasDevice && $activityCount === 0) {
                $uptData['status'] = 'Tidak Berjalan';
                $inactiveUptsList[] = $uptData;

                if (!isset($inactiveGroups[$kId])) {
                    $inactiveGroups[$kId] = [
                        'kanwil_id' => $kId,
                        'kanwil_name' => $kName,
                        'count' => 0,
                        'upts' => [],
                    ];
                }
                $inactiveGroups[$kId]['count']++;
                $inactiveGroups[$kId]['upts'][] = $uptData;
            } else {
                $uptData['status'] = "Tidak Memiliki {$deviceLabel}";
                $noKioskUptsList[] = $uptData;

                if (!isset($noKioskGroups[$kId])) {
                    $noKioskGroups[$kId] = [
                        'kanwil_id' => $kId,
                        'kanwil_name' => $kName,
                        'count' => 0,
                        'upts' => [],
                    ];
                }
                $noKioskGroups[$kId]['count']++;
                $noKioskGroups[$kId]['upts'][] = $uptData;
            }
        }

        $sortFn = fn ($a, $b) => strcmp($a['kanwil_name'], $b['kanwil_name']);
        $activeGroups = array_values($activeGroups);
        usort($activeGroups, $sortFn);
        $inactiveGroups = array_values($inactiveGroups);
        usort($inactiveGroups, $sortFn);
        $noKioskGroups = array_values($noKioskGroups);
        usort($noKioskGroups, $sortFn);

        // --- OVERALL STATS (CARDS) ---
        $stats = (clone $monitoringQuery)->select(
            DB::raw("SUM({$totalCol}) as total_login"),
            DB::raw("SUM({$foundCol}) as data_found"),
            DB::raw("SUM({$notFoundCol}) as not_found"),
            DB::raw("{$doubleExpr} as double_login")
        )->first();

        $totalLogin = (int) ($stats->total_login ?? 0);
        $dataFound = (int) ($stats->data_found ?? 0);
        $notFound = (int) ($stats->not_found ?? 0);
        $doubleLogin = (int) ($stats->double_login ?? 0);

        $successRate = $totalLogin > 0 ? round(($dataFound / $totalLogin) * 100, 1) : 0;
        $activeUptPercentage = $totalEligibleUpt > 0 ? round(($totalActiveUpt / $totalEligibleUpt) * 100, 1) : 0;

        // --- PERFORMANCE BY KANWIL ---
        $kanwilPerformance = [];
        if (!$uptId) {
            $allEligibleUpts = Upt::where('jenis_upts_id', '!=', 1)
                ->where('name', 'not like', '%RUPBASAN%')
                ->where('name', 'not like', '%CABANG RUTAN%')
                ->where('name', 'not like', '%CABRUTAN%')
                ->select('id', 'kanwil_id')
                ->get();

            $allEligibleUptIds = $allEligibleUpts->pluck('id');
            $eligibleByKanwil = $allEligibleUpts->groupBy('kanwil_id');

            $allDevicesUptIds = BiometricDevice::where('jenis', $jenis)
                ->whereIn('upt_id', $allEligibleUptIds)
                ->pluck('upt_id')
                ->unique();

            $kanwilStatsQuery = BiometricMonitoring::where('jenis', $jenis)
                ->whereIn('upt_id', $allEligibleUptIds);
            if ($startDate) {
                $kanwilStatsQuery->whereDate('monitoring_date', '>=', $startDate);
            }
            if ($endDate) {
                $kanwilStatsQuery->whereDate('monitoring_date', '<=', $endDate);
            }

            $kanwilStats = (clone $kanwilStatsQuery)
                ->select(
                    'kanwil_id',
                    DB::raw("SUM({$totalCol}) as total_login"),
                    DB::raw("SUM({$foundCol}) as data_found"),
                    DB::raw("SUM({$notFoundCol}) as not_found"),
                    DB::raw("{$doubleExpr} as double_login")
                )->groupBy('kanwil_id')->get()->keyBy('kanwil_id');

            $allUptsWithActivityInPeriod = (clone $kanwilStatsQuery)
                ->groupBy('upt_id')
                ->havingRaw('SUM(matcher_count + register_count) > 0')
                ->pluck('upt_id');
            $allActiveDevicesNationwide = $allDevicesUptIds->intersect($allUptsWithActivityInPeriod);

            $kanwils = Kanwil::orderBy('name')->get();

            foreach ($kanwils as $kanwil) {
                $kUpts = ($eligibleByKanwil->get($kanwil->id) ?? collect())->pluck('id');
                $kTotalUpt = $kUpts->count();
                $kActiveUpt = $allActiveDevicesNationwide->intersect($kUpts)->count();

                $kStats = $kanwilStats->get($kanwil->id);
                $kTotalLogin = (int) ($kStats->total_login ?? 0);
                $kDataFound = (int) ($kStats->data_found ?? 0);
                $kNotFound = (int) ($kStats->not_found ?? 0);
                $kDoubleLogin = (int) ($kStats->double_login ?? 0);
                $kSuccessRate = $kTotalLogin > 0 ? round(($kDataFound / $kTotalLogin) * 100, 1) : 0;

                $kanwilPerformance[] = [
                    'id' => $kanwil->id,
                    'name' => $kanwil->name,
                    'latitude' => $kanwil->latitude,
                    'longitude' => $kanwil->longitude,
                    'total_upt' => $kTotalUpt,
                    'active_upt' => $kActiveUpt,
                    'total_login' => $kTotalLogin,
                    'data_found' => $kDataFound,
                    'not_found' => $kNotFound,
                    'double_login' => $kDoubleLogin,
                    'success_rate' => $kSuccessRate,
                ];
            }
        }

        // --- PERFORMANCE BY UPT ---
        $uptStats = (clone $monitoringQuery)
            ->select(
                'upt_id',
                DB::raw("SUM({$totalCol}) as total_login"),
                DB::raw("SUM({$foundCol}) as data_found"),
                DB::raw("SUM({$notFoundCol}) as not_found"),
                DB::raw("{$doubleExpr} as double_login")
            )->groupBy('upt_id')->get()->keyBy('upt_id');

        $uptPerformance = (clone $baseUptQuery)->with('kanwil:id,name')->get()->map(function ($u) use ($uptStats, $activeDeviceUptIds, $inactiveDeviceUptIds) {
            $uStats = $uptStats->get($u->id);
            $uTotalLogin = (int) ($uStats->total_login ?? 0);
            $uDataFound = (int) ($uStats->data_found ?? 0);
            $uNotFound = (int) ($uStats->not_found ?? 0);
            $uDoubleLogin = (int) ($uStats->double_login ?? 0);
            $uSuccessRate = $uTotalLogin > 0 ? round(($uDataFound / $uTotalLogin) * 100, 1) : 0;

            $kioskStatus = 'no_kiosk';
            if ($activeDeviceUptIds->contains($u->id)) {
                $kioskStatus = 'active';
            } elseif ($inactiveDeviceUptIds->contains($u->id)) {
                $kioskStatus = 'inactive';
            }

            return [
                'id' => $u->id,
                'name' => $u->name,
                'address' => $u->address,
                'kanwil_name' => $u->kanwil ? $u->kanwil->name : '-',
                'kanwil_id' => $u->kanwil_id,
                'latitude' => $u->latitude,
                'longitude' => $u->longitude,
                'is_active' => $activeDeviceUptIds->contains($u->id),
                'kiosk_status' => $kioskStatus,
                'total_login' => $uTotalLogin,
                'data_found' => $uDataFound,
                'not_found' => $uNotFound,
                'double_login' => $uDoubleLogin,
                'success_rate' => $uSuccessRate,
            ];
        });

        // --- PERFORMANCE TREND ---
        $trendQuery = clone $monitoringQuery;

        $diffDays = 365;
        if ($startDate && $endDate) {
            try {
                $diffDays = (new \DateTime($startDate))->diff(new \DateTime($endDate))->days;
            } catch (\Exception $e) {
                $diffDays = 365;
            }
        }

        if ($diffDays <= 62) {
            $trendQuery->select(
                DB::raw('DATE(monitoring_date) as label'),
                DB::raw("SUM({$foundCol}) as data_found"),
                DB::raw("SUM({$notFoundCol}) as not_found"),
                DB::raw("{$doubleExpr} as double_login")
            )->groupBy('label')->orderBy('label');
        } else {
            $trendQuery->select(
                DB::raw('DATE_FORMAT(monitoring_date, "%Y-%m") as label'),
                DB::raw("SUM({$foundCol}) as data_found"),
                DB::raw("SUM({$notFoundCol}) as not_found"),
                DB::raw("{$doubleExpr} as double_login")
            )->groupBy('label')->orderBy('label');
        }

        $trendData = $trendQuery->get();

        // Dropdown Data
        $allKanwils = Kanwil::select('id', 'name')->orderBy('name')->get();
        $allUpts = Upt::select('id', 'name', 'kanwil_id', 'latitude', 'longitude', 'address')
            ->where('jenis_upts_id', '!=', 1)
            ->where('name', 'not like', '%RUPBASAN%')
            ->where('name', 'not like', '%CABANG RUTAN%')
            ->where('name', 'not like', '%CABRUTAN%')
            ->orderBy('name')->get();

        return Inertia::render('DashboardMonitoring/Biometric/Index', [
            'module_meta' => $meta,
            'cards' => [
                'total_login' => $totalLogin,
                'data_found' => $dataFound,
                'not_found' => $notFound,
                'double_login' => $doubleLogin,
                'active_upt' => $totalActiveUpt,
                'total_upt' => $totalEligibleUpt,
                'success_rate' => $successRate,
                'active_upt_percentage' => $activeUptPercentage,
            ],
            'kiosk_stats' => [
                'active' => $totalActiveUpt,
                'inactive' => $totalInactiveUpt,
                'no_kiosk' => $totalNoDevice,
                'total_eligible' => $totalEligibleUpt,
                'kanwil_groups' => [
                    'active' => $activeGroups,
                    'inactive' => $inactiveGroups,
                    'no_kiosk' => $noKioskGroups,
                ],
                'active_upts' => $activeUptsList,
                'inactive_upts' => $inactiveUptsList,
                'no_kiosk_upts' => $noKioskUptsList,
            ],
            'kanwil_performance' => $kanwilPerformance,
            'upt_performance' => $uptPerformance,
            'trend_data' => $trendData,
            'all_kanwils' => $allKanwils,
            'all_upts' => $allUpts,
            'latest_data_date' => $latestMonitoringDate,
            'last_sync' => $this->getLastSyncInfo($jenis),
            'sync_config' => $this->getSyncConfig($jenis),
            'filters' => [
                'kanwil_id' => $kanwilId,
                'upt_id' => $uptId,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    protected function getSyncConfig(string $jenis): array
    {
        $service = new SdpBiometricApiService();

        return [
            'auto_sync_due' => $service->isSyncDue($jenis),
            'interval_minutes' => $service->getAutoSyncIntervalMinutes(),
        ];
    }

    protected function getLastSyncInfo(string $jenis): ?array
    {
        $lastSync = BiometricSyncLog::where('jenis', $jenis)->latest('id')->first();

        if (!$lastSync) {
            return null;
        }

        return [
            'synced_at' => $lastSync->created_at->toIso8601String(),
            'synced_at_human' => $lastSync->created_at->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB',
            'status' => $lastSync->status,
            'sync_type' => $lastSync->sync_type,
            'start_date' => $lastSync->start_date?->format('Y-m-d'),
            'end_date' => $lastSync->end_date?->format('Y-m-d'),
            'records_upserted' => $lastSync->records_upserted,
            'records_fetched' => $lastSync->records_fetched,
            'duration_seconds' => $lastSync->duration_seconds,
            'error_message' => $lastSync->error_message ? mb_strimwidth($lastSync->error_message, 0, 180, '...') : null,
        ];
    }

    /**
     * Background automatic sync triggered by dashboard when data is stale.
     */
    public function autoSync(Request $request, string $jenis)
    {
        $jenis = SdpBiometricApiService::validateJenis($jenis);
        set_time_limit(180);

        try {
            $service = new SdpBiometricApiService();
            $result = $service->syncIfStale($jenis, null, false, 'DAILY');

            return response()->json([
                'synced' => (bool) ($result['synced'] ?? false),
                'jenis' => $jenis,
                'reason' => $result['reason'] ?? null,
                'status' => $result['status'] ?? 'FRESH',
                'start_date' => $result['start_date'] ?? null,
                'end_date' => $result['end_date'] ?? null,
                'records_upserted' => $result['stats']['upserted'] ?? 0,
                'latest_data_date' => BiometricMonitoring::where('jenis', $jenis)->max('monitoring_date') ?: Carbon::today('Asia/Jakarta')->format('Y-m-d'),
                'last_sync' => $this->getLastSyncInfo($jenis),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'synced' => false,
                'jenis' => $jenis,
                'status' => 'FAILED',
                'error' => $e->getMessage(),
                'last_sync' => $this->getLastSyncInfo($jenis),
            ], 200);
        }
    }

    /**
     * Trigger manual sync from dashboard (uses smart catch-up).
     */
    public function triggerSync(Request $request, string $jenis)
    {
        $jenis = SdpBiometricApiService::validateJenis($jenis);
        $meta = SdpBiometricApiService::getModuleMeta($jenis);
        set_time_limit(180);

        try {
            $service = new SdpBiometricApiService();

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $startDate = Carbon::parse($request->input('start_date'), 'Asia/Jakarta')->format('Y-m-d');
                $endDate = Carbon::parse($request->input('end_date'), 'Asia/Jakarta')->format('Y-m-d');
            } elseif ($request->filled('days')) {
                $days = max(1, min((int) $request->input('days'), 60));
                $today = Carbon::today('Asia/Jakarta');
                $startDate = $today->copy()->subDays($days - 1)->format('Y-m-d');
                $endDate = $today->format('Y-m-d');
            } else {
                [$startDate, $endDate] = $service->resolveSmartDateRange($jenis, 2, 30);
            }

            $result = $service->syncAndLog($jenis, $startDate, $endDate, 'MANUAL');

            if (!($result['synced'] ?? false)) {
                $msg = $result['message'] ?? 'Sinkronisasi sedang berjalan di latar belakang.';
                return $request->expectsJson()
                    ? response()->json(['synced' => false, 'message' => $msg])
                    : back()->with('success', $msg);
            }

            $upserted = $result['stats']['upserted'] ?? 0;
            $msg = "Sync {$meta['device_label']} berhasil ({$startDate} s/d {$endDate})! {$upserted} records diperbarui.";

            return $request->expectsJson()
                ? response()->json([
                    'synced' => true,
                    'message' => $msg,
                    'records_upserted' => $upserted,
                    'last_sync' => $this->getLastSyncInfo($jenis),
                ])
                : back()->with('success', $msg);
        } catch (\Throwable $e) {
            return $request->expectsJson()
                ? response()->json(['synced' => false, 'error' => $e->getMessage()], 500)
                : back()->with('error', "Sync {$meta['device_label']} gagal: " . $e->getMessage());
        }
    }
}
