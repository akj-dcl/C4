<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ImportSelfServiceData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:selfservice {file} {--limit=} {--replace-year=} {--fresh}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import self service monitoring data from excel file (supports raw DB xlsx and SDP web export xls)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $filePath = $this->argument('file');
        
        if (!file_exists($filePath)) {
            $this->error("File not found: $filePath");
            return 1;
        }

        $this->info("Importing self service data from: $filePath");
        
        // Membaca excel
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        
        $highestRow = $sheet->getHighestRow();
        $this->info("Total rows in excel: $highestRow");

        // Deteksi format file:
        // Format A: SDP Web Export (Row 1 Judul / Row 2 Header: No, Kanwil, UPT, Mac Address, IP Address, Nama Komputer, Tgl Monitoring, Jml Pencarian, Jml Ditemukan, Jml Tidak Ditemukan, Jml Ditemukan Double)
        // Format B: Raw Database Export (Row 1 Header: NAMA_KANWIL, NAMA_UPT, ID_MONITORING_APLIKASI_SELFSERVICE, ...)
        $cellA1 = trim((string) $sheet->getCell('A1')->getValue());
        $cellB1 = trim((string) $sheet->getCell('B1')->getValue());
        $cellB2 = trim((string) $sheet->getCell('B2')->getValue());

        $isWebExport = false;
        $startRow = 2;

        if (stripos($cellA1, 'self service') !== false || strtolower($cellB2) === 'kanwil' || strtolower($cellB1) === 'kanwil') {
            $isWebExport = true;
            $startRow = (strtolower($cellB2) === 'kanwil') ? 3 : 2;
            $this->info("Detected format: Web Export (.xls / SDP Pusat table)");
        } else {
            $this->info("Detected format: Raw Database Export (.xlsx)");
        }

        $replaceYear = $this->option('replace-year');
        if ($replaceYear) {
            $this->warn("Replacing existing monitoring records for year {$replaceYear} with authoritative data from this file...");
            \App\Models\SelfServiceMonitoring::whereYear('monitoring_date', (int) $replaceYear)->delete();
        }
        
        $limit = $this->option('limit') ? (int) $this->option('limit') : ($highestRow - $startRow + 1);

        $bar = $this->output->createProgressBar(min($highestRow - $startRow + 1, $limit));
        $bar->start();
        
        $kanwils = \App\Models\Kanwil::all();
        $upts = \App\Models\Upt::all();
        
        // Pre-compute normalized names
        $kanwilMap = [];
        foreach ($kanwils as $k) {
            $name = strtolower(trim($k->nama_kanwil ?? $k->name ?? ''));
            if ($name) {
                $kanwilMap[$name] = $k->id;
                $cleanName = trim(str_replace('kanwil', '', $name));
                if ($cleanName) $kanwilMap[$cleanName] = $k->id;
            }
        }
        
        $uptMap = [];
        foreach ($upts as $u) {
            $name = strtolower(trim($u->nama_upt ?? $u->name ?? ''));
            if ($name) $uptMap[$name] = $u->id;
        }

        // Helper untuk mencocokkan pola variasi nama UPT (misal: Lapas Narkotika Kelas IIA vs Lapas Kelas IIA Narkotika)
        $normalizeSpecialUpt = function($name) {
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
        };

        // Cache existing kiosks for fast lookup
        $existingKiosks = \App\Models\SelfServiceKiosk::all();
        $kiosksCache = [];
        foreach ($existingKiosks as $ek) {
            $kiosksCache[$ek->upt_id . '_' . $ek->mac_address] = $ek;
        }

        $importedCount = 0;
        $skippedCount = 0;
        $batch = [];
        $batchSize = 1000;

        if (!$replaceYear) {
            \Illuminate\Support\Facades\DB::beginTransaction();
        }

        for ($row = $startRow; $row <= min($highestRow, $startRow + $limit - 1); $row++) {
            if ($isWebExport) {
                // Col A: No, Col B: Kanwil, Col C: UPT, Col D: Mac Address, Col E: IP Address, Col F: Nama Komputer
                // Col G: Tgl Monitoring, Col H: Jml Pencarian, Col I: Jml Ditemukan, Col J: Jml Tidak Ditemukan, Col K: Jml Ditemukan Double
                $namaKanwil = trim((string) ($sheet->getCell("B{$row}")->getValue() ?? ''));
                $namaUpt = trim((string) ($sheet->getCell("C{$row}")->getValue() ?? ''));
                $sourceId = null;
                $macAddress = trim((string) ($sheet->getCell("D{$row}")->getValue() ?? ''));
                $ipAddress = trim((string) ($sheet->getCell("E{$row}")->getValue() ?? ''));
                $computerName = trim((string) ($sheet->getCell("F{$row}")->getValue() ?? ''));
                $tanggalVal = $sheet->getCell("G{$row}")->getValue();
                
                $registerCount = 0;
                $regSucceedCount = 0;
                $regFailedCount = 0;
                
                $matcherCount = (int) $sheet->getCell("H{$row}")->getValue();
                $matcherFoundCount = (int) $sheet->getCell("I{$row}")->getValue();
                $matcherNotFoundCount = (int) $sheet->getCell("J{$row}")->getValue();
                $matcherFoundDoubleCount = (int) $sheet->getCell("K{$row}")->getValue();
            } else {
                $namaKanwil = trim((string) ($sheet->getCell("A{$row}")->getValue() ?? ''));
                $namaUpt = trim((string) ($sheet->getCell("B{$row}")->getValue() ?? ''));
                $sourceId = trim((string) ($sheet->getCell("C{$row}")->getValue() ?? ''));
                $macAddress = trim((string) ($sheet->getCell("D{$row}")->getValue() ?? ''));
                $ipAddress = trim((string) ($sheet->getCell("E{$row}")->getValue() ?? ''));
                $computerName = trim((string) ($sheet->getCell("F{$row}")->getValue() ?? ''));
                $tanggalVal = $sheet->getCell("G{$row}")->getValue();
                
                $registerCount = (int) $sheet->getCell("I{$row}")->getValue();
                $regSucceedCount = (int) $sheet->getCell("J{$row}")->getValue();
                $regFailedCount = (int) $sheet->getCell("K{$row}")->getValue();
                
                $matcherCount = (int) $sheet->getCell("L{$row}")->getValue();
                $matcherFoundCount = (int) $sheet->getCell("M{$row}")->getValue();
                $matcherNotFoundCount = (int) $sheet->getCell("N{$row}")->getValue();
                $matcherFoundDoubleCount = (int) $sheet->getCell("O{$row}")->getValue();
            }

            // Skip empty rows
            if (!$namaUpt && !$macAddress) {
                $bar->advance();
                continue;
            }

            // Handle date
            $tanggal = null;
            if (is_numeric($tanggalVal)) {
                $tanggal = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($tanggalVal)->format('Y-m-d');
            } elseif (!empty($tanggalVal)) {
                $tanggal = date('Y-m-d', strtotime((string)$tanggalVal));
            }

            if (!$tanggal || $tanggal === '1970-01-01') {
                $bar->advance();
                continue;
            }

            // Kanwil Mapping
            $normKanwil = strtolower($namaKanwil);
            $cleanKanwil = trim(str_replace('kanwil', '', $normKanwil));
            $kanwilId = $kanwilMap[$normKanwil] ?? $kanwilMap[$cleanKanwil] ?? null;
            
            if (!$kanwilId) {
                if (str_contains($normKanwil, 'd. i. yogyakarta') || str_contains($normKanwil, 'd.i yogyakarta') || str_contains($normKanwil, 'yogyakarta')) {
                    $kanwilId = $kanwilMap['d.i. yogyakarta'] ?? $kanwilMap['di yogyakarta'] ?? $kanwilMap['yogyakarta'] ?? null;
                }
            }

            // UPT Mapping
            $normUpt = strtolower($namaUpt);
            $uptId = $uptMap[$normUpt] ?? $uptMap[$normalizeSpecialUpt($normUpt)] ?? null;

            if (!$uptId) {
                $skippedCount++;
                $bar->advance();
                continue;
            }

            // Handle Kiosk
            $kioskId = null;
            if ($macAddress) {
                $kioskKey = $uptId . '_' . $macAddress;
                if (!isset($kiosksCache[$kioskKey])) {
                    $kiosk = \App\Models\SelfServiceKiosk::firstOrCreate(
                        ['upt_id' => $uptId, 'mac_address' => $macAddress],
                        [
                            'ip_address' => $ipAddress,
                            'computer_name' => $computerName,
                            'is_active' => true,
                            'last_report_date' => $tanggal
                        ]
                    );
                    $kiosksCache[$kioskKey] = $kiosk;
                } else {
                    $kiosk = $kiosksCache[$kioskKey];
                    $shouldSave = false;
                    if ($tanggal > $kiosk->last_report_date) {
                        $kiosk->last_report_date = $tanggal;
                        $shouldSave = true;
                    }
                    if ($ipAddress && $kiosk->ip_address !== $ipAddress) {
                        $kiosk->ip_address = $ipAddress;
                        $shouldSave = true;
                    }
                    if ($computerName && $kiosk->computer_name !== $computerName) {
                        $kiosk->computer_name = $computerName;
                        $shouldSave = true;
                    }
                    if ($shouldSave) {
                        $kiosk->save();
                    }
                }
                $kioskId = $kiosk->id;
            }

            // Simpan / update monitoring
            if ($replaceYear) {
                $batch[] = [
                    'upt_id' => $uptId,
                    'kanwil_id' => $kanwilId,
                    'self_service_kiosk_id' => $kioskId,
                    'monitoring_date' => $tanggal,
                    'register_count' => $registerCount,
                    'reg_succeed_count' => $regSucceedCount,
                    'reg_failed_count' => $regFailedCount,
                    'matcher_count' => $matcherCount,
                    'matcher_found_count' => $matcherFoundCount,
                    'matcher_not_found_count' => $matcherNotFoundCount,
                    'matcher_found_double_count' => $matcherFoundDoubleCount,
                    'original_upt_name' => $namaUpt,
                    'source_id' => $sourceId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];

                if (count($batch) >= $batchSize) {
                    \App\Models\SelfServiceMonitoring::insert($batch);
                    $batch = [];
                }
            } else {
                \App\Models\SelfServiceMonitoring::updateOrInsert(
                    [
                        'upt_id' => $uptId,
                        'self_service_kiosk_id' => $kioskId,
                        'monitoring_date' => $tanggal,
                    ],
                    [
                        'kanwil_id' => $kanwilId,
                        'register_count' => $registerCount,
                        'reg_succeed_count' => $regSucceedCount,
                        'reg_failed_count' => $regFailedCount,
                        'matcher_count' => $matcherCount,
                        'matcher_found_count' => $matcherFoundCount,
                        'matcher_not_found_count' => $matcherNotFoundCount,
                        'matcher_found_double_count' => $matcherFoundDoubleCount,
                        'original_upt_name' => $namaUpt,
                        'source_id' => $sourceId,
                        'updated_at' => now(),
                    ]
                );
            }

            $importedCount++;
            $bar->advance();
            unset($kiosk);

            if (!$replaceYear && $importedCount % 500 === 0) {
                \Illuminate\Support\Facades\DB::commit();
                \Illuminate\Support\Facades\DB::beginTransaction();
            }
        }

        if ($replaceYear && count($batch) > 0) {
            \App\Models\SelfServiceMonitoring::insert($batch);
        } elseif (!$replaceYear) {
            \Illuminate\Support\Facades\DB::commit();
        }

        $bar->finish();
        $this->newLine();
        $this->info("Import completed successfully. Imported/Updated: $importedCount rows, Skipped: $skippedCount rows.");
        return 0;
    }
}
