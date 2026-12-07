<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->string('value', 255)->nullable();
            $table->timestamps();
        });

        $now = now();
        $defaults = [
            ['key' => 'expiring_soon_days', 'value' => '90'],
            ['key' => 'default_reorder_level', 'value' => '10'],
            ['key' => 'default_request_limit', 'value' => '5'],
            ['key' => 'medicine_request_cooldown_days', 'value' => '1'],
        ];

        foreach ($defaults as $row) {
            DB::table('system_settings')->insert(array_merge($row, [
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
