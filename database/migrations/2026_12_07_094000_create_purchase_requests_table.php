<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->string('pr_number', 40)->unique();
            $table->foreignId('medicine_id')->constrained('medicines')->cascadeOnDelete();
            $table->string('medicine_name', 255);
            $table->string('unit', 50)->default('pieces');
            $table->integer('current_stock')->default(0);
            $table->integer('reorder_level')->default(10);
            $table->integer('requested_quantity');
            $table->string('priority', 30)->default('Critical'); // Critical, Low Stock, Restock
            $table->string('supplier', 255)->nullable();
            $table->string('status', 30)->default('Pending'); // Pending, Approved, Ordered, Received, Cancelled
            $table->text('notes')->nullable();
            $table->string('requested_by', 255)->nullable();
            $table->string('received_batch_number', 64)->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_requests');
    }
};
