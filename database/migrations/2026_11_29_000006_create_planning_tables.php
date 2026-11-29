<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demand_forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('period', 7);
            $table->unsignedInteger('forecasted_demand');
            $table->unsignedInteger('actual_demand')->nullable();
            $table->string('model');
            $table->decimal('confidence', 5, 2);
            $table->string('trend')->default('stable');
            $table->timestamps();

            $table->unique(['product_id', 'period']);
        });

        Schema::create('material_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('source');
            $table->unsignedInteger('gross_requirement');
            $table->unsignedInteger('on_hand');
            $table->unsignedInteger('scheduled_receipts')->default(0);
            $table->unsignedInteger('net_requirement');
            $table->unsignedInteger('planned_order_qty');
            $table->date('needed_by');
            $table->string('status')->default('planned');
            $table->timestamps();
        });

        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->string('work_order_number')->unique();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('completed_quantity')->default(0);
            $table->date('start_date');
            $table->date('due_date');
            $table->string('status')->default('scheduled');
            $table->string('priority')->default('normal');
            $table->string('production_line');
            $table->string('supervisor');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('material_requirements');
        Schema::dropIfExists('demand_forecasts');
    }
};
