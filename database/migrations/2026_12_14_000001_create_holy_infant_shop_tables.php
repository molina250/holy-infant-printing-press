<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('product_services', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('name');
            $table->string('category', 100);
            $table->string('unit', 50);
            $table->decimal('base_price', 12, 2)->default(0);
            $table->decimal('colored_price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('name');
            $table->string('channel', 50)->default('Walk-in');
            $table->string('phone', 64)->default('');
            $table->string('email')->default('');
            $table->string('facebook_name')->default('');
            $table->string('address')->default('');
            $table->text('notes')->nullable();
            $table->string('created_by')->default('');
            $table->string('created_at_label', 64)->default('');
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('name');
            $table->string('category', 100);
            $table->string('unit', 50);
            $table->decimal('current_stock', 12, 2)->default(0);
            $table->decimal('min_stock', 12, 2)->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->string('status', 32)->default('In Stock')->index();
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('name');
            $table->string('contact_person')->default('');
            $table->string('phone', 64)->default('');
            $table->string('address')->default('');
            $table->text('materials')->nullable();
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('customer_id', 32)->nullable()->index();
            $table->string('customer_name');
            $table->string('customer_phone', 64)->default('');
            $table->string('customer_email')->default('');
            $table->boolean('keypad_phone')->default(false);
            $table->string('channel', 50)->default('Walk-in');
            $table->string('service_id', 32)->nullable()->index();
            $table->string('service_name');
            $table->string('color_mode', 20)->default('bw');
            $table->string('color_label', 40)->default('Black & White');
            $table->string('material_name')->nullable();
            $table->decimal('material_qty', 12, 2)->default(0);
            $table->decimal('material_cost', 12, 2)->default(0);
            $table->string('size_specs');
            $table->decimal('quantity', 12, 2)->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->decimal('service_subtotal', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->string('discount_type', 32)->default('none');
            $table->decimal('discount_percent', 6, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('requested_discount', 12, 2)->default(0);
            $table->string('discount_status', 32)->default('none');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->string('payment_status', 32)->default('Unpaid')->index();
            $table->string('job_status', 32)->default('Pending')->index();
            $table->text('design_notes')->nullable();
            $table->string('pickup_date', 32)->default('');
            $table->boolean('void_requested')->default(false);
            $table->string('notified_at', 64)->nullable();
            $table->unsignedBigInteger('assigned_staff_id')->nullable()->index();
            $table->string('assigned_staff_name')->nullable();
            $table->string('claimed_at', 64)->nullable();
            $table->unsignedBigInteger('completed_by_id')->nullable()->index();
            $table->string('completed_by_name')->nullable();
            $table->string('completed_at', 64)->nullable();
            $table->string('completed_date', 20)->nullable()->index();
            $table->string('created_by')->default('');
            $table->string('created_at_label', 64)->default('');
            $table->string('created_date', 20)->default('')->index();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('order_id', 32)->index();
            $table->string('customer_name');
            $table->string('item_summary');
            $table->string('method', 32)->default('Cash');
            $table->decimal('amount', 12, 2)->default(0);
            $table->decimal('order_total', 12, 2)->default(0);
            $table->decimal('balance_after', 12, 2)->default(0);
            $table->string('reference_number', 100)->default('');
            $table->string('recorded_by')->default('');
            $table->string('paid_at', 64)->default('');
            $table->string('paid_date', 20)->default('')->index();
            $table->timestamps();
        });

        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('date_label', 64)->default('');
            $table->string('item');
            $table->string('type', 32)->index();
            $table->string('qty', 64);
            $table->string('ref')->default('');
            $table->string('by_user')->default('');
            $table->timestamps();
        });

        Schema::create('purchase_orders', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('supplier_id', 32)->nullable()->index();
            $table->string('supplier_name');
            $table->string('material_id', 32)->nullable()->index();
            $table->string('material_name')->nullable();
            $table->string('material_unit', 50)->nullable();
            $table->decimal('quantity', 12, 2)->default(0);
            $table->string('items_summary');
            $table->text('notes')->nullable();
            $table->decimal('total_cost', 12, 2)->default(0);
            $table->string('status', 32)->default('Pending')->index();
            $table->string('requested_by')->default('');
            $table->string('created_at_label', 64)->default('');
            $table->string('completed_at', 64)->nullable();
            $table->string('received_at', 64)->nullable();
            $table->boolean('auto_restocked')->default(false);
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('material_id', 32)->index();
            $table->string('material_name');
            $table->string('unit', 50);
            $table->decimal('delta', 12, 2)->default(0);
            $table->string('reason');
            $table->string('requested_by')->default('');
            $table->string('status', 32)->default('Pending')->index();
            $table->string('created_at_label', 64)->default('');
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('time_label', 64)->default('');
            $table->string('user_name')->default('');
            $table->string('role', 64)->default('');
            $table->string('action');
            $table->text('target')->nullable();
            $table->timestamps();
        });

        // Supabase best practice: enable RLS on all public tables so Data API (anon/authenticated) cannot access them directly,
        // while Laravel connects via the postgres role (which has BYPASSRLS).
        if (DB::getDriverName() === 'pgsql') {
            $tables = [
                'users', 'password_reset_tokens', 'sessions', 'cache', 'cache_locks',
                'jobs', 'job_batches', 'failed_jobs', 'migrations',
                'shop_settings', 'product_services', 'customers', 'inventory_items',
                'suppliers', 'orders', 'payments', 'inventory_transactions',
                'purchase_orders', 'stock_adjustments', 'audit_logs',
            ];
            foreach ($tables as $tbl) {
                if (Schema::hasTable($tbl)) {
                    DB::statement("ALTER TABLE public.\"{$tbl}\" ENABLE ROW LEVEL SECURITY");
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('product_services');
        Schema::dropIfExists('shop_settings');
    }
};
