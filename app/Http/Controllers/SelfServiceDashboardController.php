<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\SelfServiceMonitoring;
use App\Models\SelfServiceKiosk;
use App\Models\SelfServiceSyncLog;
use App\Models\Upt;
use App\Models\Kanwil;
use App\Services\SelfService\SdpMonitoringApiService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SelfServiceDashboardController extends Controller
{
    public function index(Request $request)
    {
        $kanwilId = $request->input('kanwil_id');
        $uptId = $request->input('upt_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Default rentang tanggal (Januari tahun ini s/d data monitoring terbaru)
        if (!$startDate && !$endDate) {
            $latestMonitoringDate = SelfServiceMonitoring::max('monitoring_date') ?: date('Y-m-d');
            $year = date('Y', strtotime($latestMonitoringDate));
            $startDate = "{$year}-01-01";
            $endDate = $latestMonitoringDate;
        } elseif (!$startDate) {
            $startDate = date('Y-01-01', strtotime($endDate));
        } elseif (!$endDate) {
            $endDate = SelfServiceMonitoring::max('monitoring_date') ?: date('Y-m-d');
        }

        // Base UPT Query (Kecuali BAPAS, RUPBASAN, dan CABANG RUTAN)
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
        $monitoringQuery = SelfServiceMonitoring::whereIn('upt_id', $eligibleUptIds);
        if ($startDate) {
            $monitoringQuery->whereDate('monitoring_date', '>=', $startDate);
        }
        if ($endDate) {
            $monitoringQuery->whereDate('monitoring_date', '<=', $endDate);
        }

        // Hitung total login per UPT dalam periode terpilih
        $uptLoginMap = (clone $monitoringQuery)
            ->select('upt_id', DB::raw('SUM(matcher_count) as total_login'))
            ->groupBy('upt_id')
            ->pluck('total_login', 'upt_id');

        // UPT yang memiliki catatan KIOSK di sistem
        $uptsWithKioskRecord = SelfServiceKiosk::whereIn('upt_id', $eligibleUptIds)
            ->pluck('upt_id')
            ->unique();

        // 1. Kiosk Berjalan (Punya Kiosk DAN Total Login > 0 di periode terpilih)
        // 2. Kiosk Tidak Berjalan (Punya Kiosk TAPI Total Login = 0 di periode terpilih)
        // 3. Tidak Memiliki Kiosk (Tidak punya catatan Kiosk di sistem)
        $activeKiosksUptIds = collect();
        $inactiveKiosksUptIds = collect();
        $noKioskUptIds = collect();

        foreach ($eligibleUptIds as $uId) {
            $hasKiosk = $uptsWithKioskRecord->contains($uId);
            $loginCount = (int)($uptLoginMap[$uId] ?? 0);

            if ($hasKiosk) {
                if ($loginCount > 0) {
                    $activeKiosksUptIds->push($uId);
                } else {
                    $inactiveKiosksUptIds->push($uId);
                }
            } else {
                $noKioskUptIds->push($uId);
            }
        }

        $totalActiveUpt = $activeKiosksUptIds->count();
        $totalInactiveUpt = $inactiveKiosksUptIds->count();
        $totalNoKiosk = $noKioskUptIds->count();
        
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
            $hasKiosk = $uptsWithKioskRecord->contains($uId);
            $loginCount = (int)($uptLoginMap[$uId] ?? 0);
            $kId = $upt->kanwil_id ?? 0;
            $kName = $upt->kanwil ? $upt->kanwil->name : 'Tanpa Kanwil';

            $uptData = [
                'id' => $upt->id,
                'name' => $upt->name,
                'kanwil_id' => $kId,
                'kanwil_name' => $kName,
                'total_login' => $loginCount,
            ];

            if ($hasKiosk && $loginCount > 0) {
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
            } elseif ($hasKiosk && $loginCount === 0) {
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
                $uptData['status'] = 'Tidak Memiliki KIOSK';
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

        $sortFn = function($a, $b) {
            return strcmp($a['kanwil_name'], $b['kanwil_name']);
        };
        $activeGroups = array_values($activeGroups);
        usort($activeGroups, $sortFn);
        $inactiveGroups = array_values($inactiveGroups);
        usort($inactiveGroups, $sortFn);
        $noKioskGroups = array_values($noKioskGroups);
        usort($noKioskGroups, $sortFn);
        
        // --- OVERALL STATS (CARDS) ---
        $overallStats = clone $monitoringQuery;
        $stats = $overallStats->select(
            DB::raw('SUM(matcher_count) as total_login'),
            DB::raw('SUM(matcher_found_count) as data_found'),
            DB::raw('SUM(matcher_not_found_count) as not_found'),
            DB::raw('SUM(matcher_found_double_count) as double_login')
        )->first();

        $totalLogin = $stats->total_login ?? 0;
        $dataFound = $stats->data_found ?? 0;
        $notFound = $stats->not_found ?? 0;
        $doubleLogin = $stats->double_login ?? 0;
        
        $successRate = $totalLogin > 0 ? round(($dataFound / $totalLogin) * 100, 1) : 0;
        $activeUptPercentage = $totalEligibleUpt > 0 ? round(($totalActiveUpt / $totalEligibleUpt) * 100, 1) : 0;

        // --- PERFORMANCE BY KANWIL ---
        $kanwilPerformance = [];
        if (!$uptId) { // Hanya tampilkan kanwil perf jika tidak memilih UPT spesifik
            // Hitung data per kanwil pada rentang tanggal untuk seluruh kanwil agar tabel komparasi lengkap & interaktif
            $allEligibleUptsQuery = Upt::where('jenis_upts_id', '!=', 1)
                ->where('name', 'not like', '%RUPBASAN%')
                ->where('name', 'not like', '%CABANG RUTAN%')
                ->where('name', 'not like', '%CABRUTAN%');
            $allEligibleUptIds = (clone $allEligibleUptsQuery)->pluck('id');
            $allKiosksUptIds = SelfServiceKiosk::whereIn('upt_id', $allEligibleUptIds)->pluck('upt_id')->unique();
                
            $kanwilStatsQuery = SelfServiceMonitoring::whereIn('upt_id', $allEligibleUptIds);
            if ($startDate) $kanwilStatsQuery->whereDate('monitoring_date', '>=', $startDate);
            if ($endDate) $kanwilStatsQuery->whereDate('monitoring_date', '<=', $endDate);

            $kanwilStats = (clone $kanwilStatsQuery)
                ->select(
                    'kanwil_id',
                    DB::raw('SUM(matcher_count) as total_login'),
                    DB::raw('SUM(matcher_found_count) as data_found'),
                    DB::raw('SUM(matcher_not_found_count) as not_found'),
                    DB::raw('SUM(matcher_found_double_count) as double_login')
                )->groupBy('kanwil_id')->get()->keyBy('kanwil_id');

            // UPT dengan kiosk berjalan secara nasional pada periode ini
            $allUptsWithLoginInPeriod = (clone $kanwilStatsQuery)
                ->groupBy('upt_id')
                ->havingRaw('SUM(matcher_count) > 0')
                ->pluck('upt_id');
            $allActiveKiosksNationwide = $allKiosksUptIds->intersect($allUptsWithLoginInPeriod);
                
            $kanwils = Kanwil::orderBy('name')->get();
            
            foreach ($kanwils as $kanwil) {
                $kUpts = Upt::where('kanwil_id', $kanwil->id)
                    ->where('jenis_upts_id', '!=', 1)
                    ->where('name', 'not like', '%RUPBASAN%')
                    ->where('name', 'not like', '%CABANG RUTAN%')
                    ->where('name', 'not like', '%CABRUTAN%')->pluck('id');
                
                $kTotalUpt = $kUpts->count();
                $kActiveUpt = $allActiveKiosksNationwide->intersect($kUpts)->count();
                
                $kStats = $kanwilStats->get($kanwil->id);
                $kTotalLogin = $kStats ? $kStats->total_login : 0;
                $kDataFound = $kStats ? $kStats->data_found : 0;
                $kNotFound = $kStats ? $kStats->not_found : 0;
                $kDoubleLogin = $kStats ? $kStats->double_login : 0;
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
                DB::raw('SUM(matcher_count) as total_login'),
                DB::raw('SUM(matcher_found_count) as data_found'),
                DB::raw('SUM(matcher_not_found_count) as not_found'),
                DB::raw('SUM(matcher_found_double_count) as double_login')
            )->groupBy('upt_id')->get()->keyBy('upt_id');

        $uptPerformance = (clone $baseUptQuery)->with('kanwil:id,name')->get()->map(function($u) use ($uptStats, $activeKiosksUptIds, $inactiveKiosksUptIds) {
            $uStats = $uptStats->get($u->id);
            $uTotalLogin = $uStats ? $uStats->total_login : 0;
            $uDataFound = $uStats ? $uStats->data_found : 0;
            $uNotFound = $uStats ? $uStats->not_found : 0;
            $uDoubleLogin = $uStats ? $uStats->double_login : 0;
            $uSuccessRate = $uTotalLogin > 0 ? round(($uDataFound / $uTotalLogin) * 100, 1) : 0;

            $kioskStatus = 'no_kiosk';
            if ($activeKiosksUptIds->contains($u->id)) {
                $kioskStatus = 'active';
            } elseif ($inactiveKiosksUptIds->contains($u->id)) {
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
                'is_active' => $activeKiosksUptIds->contains($u->id),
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
            // Rentang <= 62 hari (sekitar 2 bulan): Tampilkan tren per HARI
            $trendQuery->select(
                DB::raw('DATE(monitoring_date) as label'),
                DB::raw('SUM(matcher_found_count) as data_found'),
                DB::raw('SUM(matcher_not_found_count) as not_found'),
                DB::raw('SUM(matcher_found_double_count) as double_login')
            )->groupBy('label')->orderBy('label');
        } else {
            // Rentang panjang (> 62 hari): Tampilkan tren per BULAN
            $trendQuery->select(
                DB::raw('DATE_FORMAT(monitoring_date, "%Y-%m") as label'),
                DB::raw('SUM(matcher_found_count) as data_found'),
                DB::raw('SUM(matcher_not_found_count) as not_found'),
                DB::raw('SUM(matcher_found_double_count) as double_login')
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

        return Inertia::render('DashboardMonitoring/SelfService/Index', [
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
                'no_kiosk' => $totalNoKiosk,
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
            'latest_data_date' => SelfServiceMonitoring::max('monitoring_date') ?: date('Y-m-d'),
            'last_sync' => $this->getLastSyncInfo(),
            'sync_config' => $this->getSyncConfig(),
            'filters' => [
                'kanwil_id' => $kanwilId,
                'upt_id' => $uptId,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]
        ]);
    }

    /**
     * Get auto-sync configuration and staleness flag for the frontend.
     */
    protected function getSyncConfig(): array
    {
        $service = new SdpMonitoringApiService();

        return [
            'auto_sync_due' => $service->isSyncDue(),
            'interval_minutes' => $service->getAutoSyncIntervalMinutes(),
        ];
    }

    /**
     * Get last sync information for the badge.
     */
    protected function getLastSyncInfo(): ?array
    {
        $lastSync = SelfServiceSyncLog::latest('id')->first();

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
    public function autoSync(Request $request)
    {
        set_time_limit(180);

        try {
            $service = new SdpMonitoringApiService();
            $result = $service->syncIfStale(null, false, 'DAILY');

            return response()->json([
                'synced' => (bool) ($result['synced'] ?? false),
                'reason' => $result['reason'] ?? null,
                'status' => $result['status'] ?? 'FRESH',
                'start_date' => $result['start_date'] ?? null,
                'end_date' => $result['end_date'] ?? null,
                'records_upserted' => $result['stats']['upserted'] ?? 0,
                'latest_data_date' => SelfServiceMonitoring::max('monitoring_date') ?: date('Y-m-d'),
                'last_sync' => $this->getLastSyncInfo(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'synced' => false,
                'status' => 'FAILED',
                'error' => $e->getMessage(),
                'last_sync' => $this->getLastSyncInfo(),
            ], 200);
        }
    }

    /**
     * Trigger manual sync from dashboard (uses smart catch-up so missing days are always filled).
     */
    public function triggerSync(Request $request)
    {
        set_time_limit(180);

        try {
            $service = new SdpMonitoringApiService();

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $startDate = Carbon::parse($request->input('start_date'), 'Asia/Jakarta')->format('Y-m-d');
                $endDate = Carbon::parse($request->input('end_date'), 'Asia/Jakarta')->format('Y-m-d');
            } elseif ($request->filled('days')) {
                $days = max(1, min((int) $request->input('days'), 60));
                $today = Carbon::today('Asia/Jakarta');
                $startDate = $today->copy()->subDays($days - 1)->format('Y-m-d');
                $endDate = $today->format('Y-m-d');
            } else {
                // Smart catch-up: fill all missing days from last sync up to today
                [$startDate, $endDate] = $service->resolveSmartDateRange(2);
            }

            $result = $service->syncAndLog($startDate, $endDate, 'MANUAL');

            if (!($result['synced'] ?? false)) {
                $msg = $result['message'] ?? 'Sinkronisasi sedang berjalan di latar belakang.';
                return $request->expectsJson()
                    ? response()->json(['synced' => false, 'message' => $msg])
                    : back()->with('success', $msg);
            }

            $upserted = $result['stats']['upserted'] ?? 0;
            $msg = "Sync berhasil ({$startDate} s/d {$endDate})! {$upserted} records diperbarui.";

            return $request->expectsJson()
                ? response()->json([
                    'synced' => true,
                    'message' => $msg,
                    'records_upserted' => $upserted,
                    'last_sync' => $this->getLastSyncInfo(),
                ])
                : back()->with('success', $msg);
        } catch (\Throwable $e) {
            return $request->expectsJson()
                ? response()->json(['synced' => false, 'error' => $e->getMessage()], 500)
                : back()->with('error', 'Sync gagal: ' . $e->getMessage());
        }
    }
}
