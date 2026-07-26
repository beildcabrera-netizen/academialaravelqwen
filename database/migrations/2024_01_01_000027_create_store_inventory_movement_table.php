<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_inventory_movement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('store_products')->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('store_product_variants')->nullOnDelete();
            $table->enum('type', ['sale', 'purchase', 'adjustment', 'return']);
            $table->integer('quantity');
            $table->integer('previous_stock');
            $table->integer('new_stock');
            $table->text('reason')->nullable();
            $table->string('reference_type', 100)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_inventory_movement');
    }
};
