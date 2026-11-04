<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('self_service_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('sync_type', ['DAILY', 'BACKFILL', 'MANUAL'])->default('DAILY');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedInteger('records_fetched')->default(0);
            $table->unsignedInteger('records_upserted')->default(0);
            $table->unsignedInteger('kiosks_upserted')->default(0);
            $table->enum('status', ['SUCCESS', 'FAILED', 'PARTIAL'])->default('SUCCESS');
            $table->text('error_message')->nullable();
            $table->float('duration_seconds')->default(0);
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('self_service_sync_logs');
    }
};

