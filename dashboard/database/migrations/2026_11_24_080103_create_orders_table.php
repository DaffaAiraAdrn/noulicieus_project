<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->string('order_id', 30)->primary();
            $table->string('branch_id', 20);
            $table->string('menu_id', 20);
            $table->string('table_id', 20)->nullable();
            $table->dateTime('order_datetime');
            $table->string('service_type', 20)->index();
            $table->unsignedSmallInteger('quantity');
            $table->decimal('prep_minutes', 5, 2);
            $table->decimal('rating', 3, 1)->nullable();
            $table->text('review_text')->nullable();

            // Kolom turunan dari data/clean/orders.csv
            $table->date('order_date')->index();
            $table->unsignedTinyInteger('order_hour');
            $table->string('day_of_week', 15);
            $table->decimal('revenue', 12, 2);
            $table->decimal('food_cost_total', 12, 2);
            $table->decimal('gross_profit', 12, 2);
            $table->boolean('is_peak')->default(false);
            $table->boolean('is_delayed')->default(false);

            $table->foreign('branch_id')
                ->references('branch_id')
                ->on('branches')
                ->cascadeOnDelete();

            $table->foreign('menu_id')
                ->references('menu_id')
                ->on('menus')
                ->cascadeOnDelete();

            $table->foreign('table_id')
                ->references('table_id')
                ->on('tables')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};