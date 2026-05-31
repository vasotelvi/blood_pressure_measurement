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
        Schema::create('cloud_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('cloud_id')->unique();
            $table->string('role')->default('free'); // free, premium, lifetime
            $table->timestamp('premium_expires_at')->nullable();
            $table->integer('max_daily_syncs')->nullable(); // Can be overridden per user
            $table->integer('max_total_records')->nullable(); // Can be overridden per user
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cloud_accounts');
    }
};
