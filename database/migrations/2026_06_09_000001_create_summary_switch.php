<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ── 1. DAILY SUMMARY ─────────────────────────────────────────
        // 1 baris = 1 hari untuk 1 switch
        Schema::create('switch_daily_summary', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('switch_id');
            $table->date('summary_date');               // '2025-06-01'

            $table->float('avg_latency')->nullable();
            $table->float('min_latency')->nullable();
            $table->float('max_latency')->nullable();
            $table->unsignedInteger('total_pings')->default(0);
            $table->unsignedInteger('up_count')->default(0);
            $table->unsignedInteger('down_count')->default(0);
            $table->unsignedInteger('timeout_count')->default(0);
            $table->float('uptime_pct')->nullable();    // 0-100
            $table->boolean('has_anomaly')->default(false);

            $table->timestamps();

            $table->unique(['switch_id', 'summary_date']);
            $table->index(['switch_id', 'summary_date']);
            $table->foreign('switch_id')
                  ->references('id')->on('switches')
                  ->onDelete('cascade');
        });

        // ── 2. WEEKLY SUMMARY ────────────────────────────────────────
        // 1 baris = 1 minggu ISO untuk 1 switch
        Schema::create('switch_weekly_summary', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('switch_id');
            $table->unsignedSmallInteger('iso_year');   // 2025
            $table->unsignedTinyInteger('iso_week');    // 1-53 (ISO 8601)
            $table->date('week_start');                 // Senin minggu itu
            $table->date('week_end');                   // Minggu minggu itu

            $table->float('avg_latency')->nullable();
            $table->float('min_latency')->nullable();
            $table->float('max_latency')->nullable();
            $table->unsignedInteger('total_pings')->default(0);
            $table->unsignedInteger('up_count')->default(0);
            $table->unsignedInteger('down_count')->default(0);
            $table->unsignedInteger('timeout_count')->default(0);
            $table->float('uptime_pct')->nullable();
            $table->unsignedTinyInteger('anomaly_days')->default(0); // berapa hari anomaly dalam minggu ini

            $table->timestamps();

            $table->unique(['switch_id', 'iso_year', 'iso_week']);
            $table->index(['switch_id', 'iso_year', 'iso_week']);
            $table->foreign('switch_id')
                  ->references('id')->on('switches')
                  ->onDelete('cascade');
        });

        // ── 3. MONTHLY SUMMARY ───────────────────────────────────────
        // 1 baris = 1 bulan untuk 1 switch
        Schema::create('switch_monthly_summary', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('switch_id');
            $table->unsignedSmallInteger('year');       // 2025
            $table->unsignedTinyInteger('month');       // 1-12

            $table->float('avg_latency')->nullable();
            $table->float('min_latency')->nullable();
            $table->float('max_latency')->nullable();
            $table->unsignedInteger('total_pings')->default(0);
            $table->unsignedInteger('up_count')->default(0);
            $table->unsignedInteger('down_count')->default(0);
            $table->unsignedInteger('timeout_count')->default(0);
            $table->float('uptime_pct')->nullable();
            $table->unsignedTinyInteger('anomaly_days')->default(0);
            $table->unsignedTinyInteger('total_days')->default(0);  // hari yang punya data

            $table->timestamps();

            $table->unique(['switch_id', 'year', 'month']);
            $table->index(['switch_id', 'year', 'month']);
            $table->foreign('switch_id')
                  ->references('id')->on('switches')
                  ->onDelete('cascade');
        });

        // ── 4. YEARLY SUMMARY ────────────────────────────────────────
        // 1 baris = 1 tahun untuk 1 switch
        Schema::create('switch_yearly_summary', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('switch_id');
            $table->unsignedSmallInteger('year');       // 2025

            $table->float('avg_latency')->nullable();
            $table->float('min_latency')->nullable();
            $table->float('max_latency')->nullable();
            $table->unsignedInteger('total_pings')->default(0);
            $table->unsignedInteger('up_count')->default(0);
            $table->unsignedInteger('down_count')->default(0);
            $table->unsignedInteger('timeout_count')->default(0);
            $table->float('uptime_pct')->nullable();
            $table->unsignedTinyInteger('anomaly_months')->default(0); // bulan yang punya anomaly
            $table->unsignedTinyInteger('total_months')->default(0);   // bulan yang punya data

            $table->timestamps();

            $table->unique(['switch_id', 'year']);
            $table->index(['switch_id', 'year']);
            $table->foreign('switch_id')
                  ->references('id')->on('switches')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        // Hapus urutan terbalik karena ada foreign key ke switch_daily_summary di weekly, dsb
        Schema::dropIfExists('switch_yearly_summary');
        Schema::dropIfExists('switch_monthly_summary');
        Schema::dropIfExists('switch_weekly_summary');
        Schema::dropIfExists('switch_daily_summary');
    }
};
