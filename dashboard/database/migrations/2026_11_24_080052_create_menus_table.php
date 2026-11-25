<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->string('menu_id', 20)->primary();
            $table->string('menu_name', 100);
            $table->string('category', 50)->index();
            $table->decimal('selling_price', 12, 2);
            $table->decimal('food_cost', 12, 2);
            $table->unsignedInteger('stock_qty');
            $table->decimal('margin_pct', 5, 2);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
