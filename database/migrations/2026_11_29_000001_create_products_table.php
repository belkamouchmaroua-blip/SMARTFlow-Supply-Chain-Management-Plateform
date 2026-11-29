<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('sku')->unique();
            $table->string('name');
            $table->string('category');
            $table->text('description')->nullable();
            $table->string('unit')->default('pcs');
            $table->decimal('standard_cost', 10, 2);
            $table->decimal('selling_price', 10, 2);
            $table->unsignedInteger('lead_time_days');
            $table->unsignedInteger('reorder_point');
            $table->unsignedInteger('safety_stock');
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
