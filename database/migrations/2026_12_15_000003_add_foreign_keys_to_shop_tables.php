<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Clean any orphaned references from earlier manual testing before enforcing FKs
        DB::statement('UPDATE orders SET customer_id = NULL WHERE customer_id IS NOT NULL AND customer_id NOT IN (SELECT id FROM customers)');
        DB::statement('UPDATE orders SET service_id = NULL WHERE service_id IS NOT NULL AND service_id NOT IN (SELECT id FROM product_services)');
        DB::statement('UPDATE orders SET assigned_staff_id = NULL WHERE assigned_staff_id IS NOT NULL AND assigned_staff_id NOT IN (SELECT id FROM users)');
        DB::statement('UPDATE orders SET completed_by_id = NULL WHERE completed_by_id IS NOT NULL AND completed_by_id NOT IN (SELECT id FROM users)');

        DB::statement('DELETE FROM order_items WHERE order_id NOT IN (SELECT id FROM orders)');
        DB::statement('UPDATE order_items SET service_id = NULL WHERE service_id IS NOT NULL AND service_id NOT IN (SELECT id FROM product_services)');
        DB::statement('UPDATE order_items SET material_id = NULL WHERE material_id IS NOT NULL AND material_id NOT IN (SELECT id FROM inventory_items)');
        DB::statement('UPDATE order_items SET addon_id = NULL WHERE addon_id IS NOT NULL AND addon_id NOT IN (SELECT id FROM order_addons)');

        DB::statement('DELETE FROM payments WHERE order_id NOT IN (SELECT id FROM orders)');
        DB::statement('UPDATE purchase_orders SET supplier_id = NULL WHERE supplier_id IS NOT NULL AND supplier_id NOT IN (SELECT id FROM suppliers)');
        DB::statement('UPDATE purchase_orders SET material_id = NULL WHERE material_id IS NOT NULL AND material_id NOT IN (SELECT id FROM inventory_items)');
        DB::statement('DELETE FROM stock_adjustments WHERE material_id NOT IN (SELECT id FROM inventory_items)');

        // Enforce real relational Foreign Keys in Supabase (visible in Database -> Schema Visualizer)
        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
            $table->foreign('service_id')->references('id')->on('product_services')->nullOnDelete();
            $table->foreign('assigned_staff_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('completed_by_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
            $table->foreign('service_id')->references('id')->on('product_services')->nullOnDelete();
            $table->foreign('material_id')->references('id')->on('inventory_items')->nullOnDelete();
            $table->foreign('addon_id')->references('id')->on('order_addons')->nullOnDelete();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->cascadeOnDelete();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete();
            $table->foreign('material_id')->references('id')->on('inventory_items')->nullOnDelete();
        });

        Schema::table('stock_adjustments', function (Blueprint $table) {
            $table->foreign('material_id')->references('id')->on('inventory_items')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        Schema::table('stock_adjustments', fn (Blueprint $t) => $t->dropForeign(['material_id']));
        Schema::table('purchase_orders', fn (Blueprint $t) => $t->dropForeign(['supplier_id', 'material_id']));
        Schema::table('payments', fn (Blueprint $t) => $t->dropForeign(['order_id']));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropForeign(['order_id', 'service_id', 'material_id', 'addon_id']));
        Schema::table('orders', fn (Blueprint $t) => $t->dropForeign(['customer_id', 'service_id', 'assigned_staff_id', 'completed_by_id']));
    }
};
