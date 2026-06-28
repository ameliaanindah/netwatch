<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monitorings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('switch_id')
                  ->constrained('switches')
                  ->cascadeOnDelete();

            $table->boolean('ping_status');
            $table->boolean('response_status');

            $table->enum('final_status', [
                'UP',
                'DOWN',
                'ANOMALY'
            ]);

            $table->timestamp('checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitorings');
    }
};
