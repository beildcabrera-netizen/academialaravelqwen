<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('store_sales')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('store_products')->restrictOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('store_product_variants')->nullOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_sale_items');
    }
};
