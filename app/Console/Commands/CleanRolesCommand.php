<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class CleanRolesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sdp:clean-roles';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up duplicate and misspelled roles';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai pembersihan role duplikat...');

        $roles = Role::all();
        $normalizedGroups = [];

        foreach ($roles as $role) {
            $normalizedName = strtolower($role->name);
            $normalizedName = preg_replace('/[^a-z0-9 ]/', ' ', $normalizedName);
            $normalizedName = trim(preg_replace('/\s+/', ' ', $normalizedName));
            
            $normalizedName = str_replace(['registasi', 'regisrasi', 'resgistrasi'], 'registrasi', $normalizedName);
            $normalizedName = str_replace(['kemanan', 'keamanaan'], 'keamanan', $normalizedName);
            $normalizedName = str_replace(['kerwat', 'keswat', 'kesehatan dan perawatan'], 'perawatan', $normalizedName);
            $normalizedName = str_replace(['assesor', 'assesment', 'asesmen'], 'asesor', $normalizedName);
            $normalizedName = str_replace(['administator', 'admninistrator', 'adminietrator'], 'administrator', $normalizedName);
            $normalizedName = str_replace(['supervisr', 'superviosr'], 'supervisor', $normalizedName);
            $normalizedName = str_replace(['bilang', 'bllang', 'bidan'], 'bidang', $normalizedName);
            $normalizedName = str_replace('operasi', 'operator', $normalizedName);
            $normalizedName = str_replace(['lntegrasi', 'lnbgrasi', 'intergrasi'], 'integrasi', $normalizedName);
            $normalizedName = str_replace('kehatan', 'kesehatan', $normalizedName);
            $normalizedName = trim(preg_replace('/\s+/', ' ', $normalizedName));

            if (!isset($normalizedGroups[$normalizedName])) {
                $normalizedGroups[$normalizedName] = [];
            }
            $normalizedGroups[$normalizedName][] = $role;
        }

        $duplicateGroups = array_filter($normalizedGroups, function($group) {
            return count($group) > 1;
        });

        $this->info("Menemukan " . count($duplicateGroups) . " grup duplikat.");

        DB::beginTransaction();
        try {
            foreach ($duplicateGroups as $normalizedName => $roleGroup) {
                // Find the canonical role (first created, or preferred name)
                $canonicalRole = $roleGroup[0];
                foreach ($roleGroup as $r) {
                    // Prefer properly cased over others
                    if (str_contains($r->name, 'Registrasi') || str_contains($r->name, 'Supervisor') || str_contains($r->name, 'Administrator') || str_contains($r->name, 'Operator')) {
                        $canonicalRole = $r;
                        break;
                    }
                }

                $this->info("Menggunakan '{$canonicalRole->name}' sebagai canonical untuk grup '{$normalizedName}'");

                foreach ($roleGroup as $r) {
                    if ($r->id === $canonicalRole->id) continue;

                    $this->line(" - Menggabungkan '{$r->name}' ke '{$canonicalRole->name}'...");

                    // Move users to canonical role
                    $users = $r->users;
                    foreach ($users as $user) {
                        if (!$user->hasRole($canonicalRole->name)) {
                            $user->assignRole($canonicalRole->name);
                        }
                    }

                    // Delete duplicate role
                    $r->delete();
                }
            }
            DB::commit();
            $this->info('Pembersihan role selesai dengan sukses.');
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Terjadi kesalahan: ' . $e->getMessage());
        }
    }
}
