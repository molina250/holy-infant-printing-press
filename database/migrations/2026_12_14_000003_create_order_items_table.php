<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->string('order_id', 32)->index();
            $table->integer('sort_order')->default(0);
            $table->string('service_id', 32)->nullable()->index();
            $table->string('service_name');
            $table->string('color_mode', 20)->default('bw');
            $table->string('color_label', 40)->default('Black & White');
            $table->string('size_specs');
            $table->decimal('quantity', 12, 2)->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('service_subtotal', 12, 2)->default(0);
            $table->string('material_id', 32)->nullable()->index();
            $table->string('material_name')->nullable();
            $table->decimal('material_qty', 12, 2)->default(0);
            $table->decimal('material_unit_cost', 12, 2)->default(0);
            $table->decimal('material_cost', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2)->default(0);
            $table->text('design_notes')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public."order_items" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
