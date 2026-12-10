<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->timestamps();
        });

        $defaults = [
            'Acid Reducer',
            'Analgesic / Antipyretic',
            'Antacid',
            'Antibiotic',
            'Antidiabetic',
            'Antidiarrheal / Rehydration',
            'Antihistamine',
            'Antihypertensive',
            'Cough and Cold',
            'Cough Medicine',
            'Deworming',
            'First Aid',
            'Herbal Medicine',
            'Herbal Medicine / Diuretic',
            'Maternal and Child Health',
            'Pain Reliever',
            'Rehydration',
            'Respiratory Medicine',
            'Supplement',
            'Topical',
            'Topical / Skin Medicine',
            'Vitamins and Supplements',
        ];

        $now = now();
        foreach ($defaults as $name) {
            DB::table('medicine_categories')->insert([
                'name'       => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_categories');
    }
};
