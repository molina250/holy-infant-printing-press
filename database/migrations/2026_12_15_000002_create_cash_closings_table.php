<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_closings', function (Blueprint $table) {
            $table->string('id', 32)->primary();
            $table->integer('sort_order')->default(0)->index();
            $table->string('closing_date', 20)->index();
            $table->string('submitted_by');
            $table->decimal('expected_cash', 12, 2)->default(0);
            $table->decimal('actual_cash', 12, 2)->default(0);
            $table->decimal('variance', 12, 2)->default(0);
            $table->string('status', 20)->default('Balanced');
            $table->decimal('ewallet_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->string('submitted_at_label', 64)->default('');
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE public."cash_closings" ENABLE ROW LEVEL SECURITY');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cash_closings');
    }
};
