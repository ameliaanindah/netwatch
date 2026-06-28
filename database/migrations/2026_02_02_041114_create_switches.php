<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('switches', function (Blueprint $table) {
            $table->id();
            $table->uuid('code')->unique();
            $table->string('name');
            $table->string('ip_address');

            $table->foreignId('location_id')
                  ->constrained('locations')
                  ->cascadeOnDelete();

            $table->timestamps();
        });
        Schema::table('switches', function (Blueprint $table) {
    $table->string('status')->default('unknown');
    $table->integer('latency')->nullable();
});
    }

    public function down(): void
    {
        Schema::dropIfExists('switches');
    }
};
