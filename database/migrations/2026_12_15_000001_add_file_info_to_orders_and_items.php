<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('file_name', 180)->nullable()->after('design_notes');
            $table->string('file_source', 60)->nullable()->after('file_name');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('file_name', 180)->nullable()->after('design_notes');
            $table->string('file_source', 60)->nullable()->after('file_name');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['file_name', 'file_source']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['file_name', 'file_source']);
        });
    }
};
