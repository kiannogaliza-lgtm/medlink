<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->string('batch_number', 64)->nullable();
            $table->integer('quantity')->default(0);
            $table->integer('initial_quantity')->default(0);
            $table->date('release_date')->nullable();
            $table->date('expiration_date')->nullable();
            $table->timestamp('disposed_at')->nullable();
            $table->string('disposal_method', 120)->nullable();
            $table->string('disposal_location', 255)->nullable();
            $table->text('disposal_notes')->nullable();
            $table->string('disposed_by', 255)->nullable();
            $table->timestamps();

            $table->index(['medicine_id', 'expiration_date']);
            $table->index('disposed_at');
        });

        // Backfill one initial batch for every existing medicine so no stock or expiry date is lost
        $now = now();
        $medicines = DB::table('medicines')->get();
        foreach ($medicines as $med) {
            if ((int) $med->stock > 0 || !empty($med->expiration_date) || !empty($med->release_date)) {
                DB::table('medicine_batches')->insert([
                    'medicine_id'      => $med->id,
                    'batch_number'     => 'BATCH-' . str_pad((string) $med->id, 3, '0', STR_PAD_LEFT) . '-01',
                    'quantity'         => max(0, (int) $med->stock),
                    'initial_quantity' => max(0, (int) $med->stock),
                    'release_date'     => $med->release_date,
                    'expiration_date'  => $med->expiration_date,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_batches');
    }
};
