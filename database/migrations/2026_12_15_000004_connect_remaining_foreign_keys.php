<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_logs', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id')->index();
            }
        });

        Schema::table('cash_closings', function (Blueprint $table) {
            if (! Schema::hasColumn('cash_closings', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('id')->index();
            }
        });

        Schema::table('inventory_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('inventory_transactions', 'material_id')) {
                $table->string('material_id', 32)->nullable()->after('id')->index();
            }
        });

        Schema::table('shop_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('shop_settings', 'updated_by_id')) {
                $table->unsignedBigInteger('updated_by_id')->nullable()->after('value')->index();
            }
        });

        if (DB::getDriverName() === 'pgsql') {
            Schema::table('audit_logs', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });

            Schema::table('cash_closings', function (Blueprint $table) {
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });

            Schema::table('inventory_transactions', function (Blueprint $table) {
                $table->foreign('material_id')->references('id')->on('inventory_items')->nullOnDelete();
            });

            Schema::table('shop_settings', function (Blueprint $table) {
                $table->foreign('updated_by_id')->references('id')->on('users')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            Schema::table('shop_settings', fn (Blueprint $t) => $t->dropForeign(['updated_by_id']));
            Schema::table('inventory_transactions', fn (Blueprint $t) => $t->dropForeign(['material_id']));
            Schema::table('cash_closings', fn (Blueprint $t) => $t->dropForeign(['user_id']));
            Schema::table('audit_logs', fn (Blueprint $t) => $t->dropForeign(['user_id']));
        }

        Schema::table('shop_settings', fn (Blueprint $t) => $t->dropColumn('updated_by_id'));
        Schema::table('inventory_transactions', fn (Blueprint $t) => $t->dropColumn('material_id'));
        Schema::table('cash_closings', fn (Blueprint $t) => $t->dropColumn('user_id'));
        Schema::table('audit_logs', fn (Blueprint $t) => $t->dropColumn('user_id'));
    }
};
