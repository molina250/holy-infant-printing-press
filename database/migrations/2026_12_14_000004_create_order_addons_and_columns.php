<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_addons', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('name');
            $table->decimal('price', 12, 2)->default(0);
            $table->string('charge_type', 20)->default('flat'); // flat | per_unit
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('addon_cost', 12, 2)->default(0)->after('material_cost');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('addon_id', 32)->nullable()->after('material_cost');
            $table->string('addon_name')->nullable()->after('addon_id');
            $table->decimal('addon_cost', 12, 2)->default(0)->after('addon_name');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public."order_addons" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['addon_id', 'addon_name', 'addon_cost']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('addon_cost');
        });
        Schema::dropIfExists('order_addons');
    }
};
