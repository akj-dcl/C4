<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biometric_devices', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 32)->index(); // registrasi, kunjungan, portir, sppn
            $table->foreignId('upt_id')->constrained()->cascadeOnDelete();
            $table->string('mac_address')->nullable()->index();
            $table->string('ip_address')->nullable();
            $table->string('computer_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('last_report_date')->nullable();
            $table->timestamps();

            $table->unique(['jenis', 'upt_id', 'mac_address'], 'bio_devices_jenis_upt_mac_unique');
        });

        Schema::create('biometric_monitorings', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 32)->index(); // registrasi, kunjungan, portir, sppn
            $table->foreignId('upt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kanwil_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('biometric_device_id')->nullable()->constrained('biometric_devices')->nullOnDelete();

            $table->date('monitoring_date')->index();
            $table->integer('register_count')->default(0);
            $table->integer('reg_succeed_count')->default(0);
            $table->integer('reg_failed_count')->default(0);

            $table->integer('matcher_count')->default(0);
            $table->integer('matcher_found_count')->default(0);
            $table->integer('matcher_not_found_count')->default(0);
            $table->integer('matcher_found_double_count')->default(0);

            $table->string('original_upt_name')->nullable();
            $table->string('source_id')->nullable();

            $table->timestamps();

            $table->index(['jenis', 'upt_id', 'monitoring_date'], 'bio_mon_jenis_upt_date_idx');
            $table->index(['jenis', 'monitoring_date'], 'bio_mon_jenis_date_idx');
            $table->index(['jenis', 'source_id'], 'bio_mon_jenis_source_idx');
        });

        Schema::create('biometric_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 32)->index(); // registrasi, kunjungan, portir, sppn
            $table->enum('sync_type', ['DAILY', 'BACKFILL', 'MANUAL'])->default('DAILY');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('records_fetched')->default(0);
            $table->unsignedInteger('records_upserted')->default(0);
            $table->unsignedInteger('devices_upserted')->default(0);
            $table->enum('status', ['SUCCESS', 'FAILED', 'PARTIAL'])->default('SUCCESS');
            $table->text('error_message')->nullable();
            $table->float('duration_seconds')->default(0);
            $table->timestamps();

            $table->index(['jenis', 'status'], 'bio_sync_jenis_status_idx');
            $table->index(['jenis', 'created_at'], 'bio_sync_jenis_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_sync_logs');
        Schema::dropIfExists('biometric_monitorings');
        Schema::dropIfExists('biometric_devices');
    }
};
