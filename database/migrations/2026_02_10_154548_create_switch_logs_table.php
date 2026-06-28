<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('switch_logs', function (Blueprint $table) {
    $table->id();

    $table->foreignId('switch_id')
          ->constrained('switches')
          ->cascadeOnDelete();

    $table->string('status'); // up / downx
    $table->integer('latency')->nullable(); // ms
    $table->timestamp('checked_at'); // waktu ping

    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('switch_logs');
    }
};
