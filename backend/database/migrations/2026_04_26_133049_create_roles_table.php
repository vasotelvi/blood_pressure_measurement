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
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique(); // 'free', 'premium', etc.
            $table->string('name');
            $table->integer('max_daily_syncs')->default(5);
            $table->integer('max_total_records')->default(5000);
            $table->timestamps();
        });

        // Insert default roles
        \Illuminate\Support\Facades\DB::table('roles')->insert([
            ['slug' => 'free', 'name' => 'Free', 'max_daily_syncs' => 5, 'max_total_records' => 5000],
            ['slug' => 'premium', 'name' => 'Premium', 'max_daily_syncs' => 50, 'max_total_records' => 20000]
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
