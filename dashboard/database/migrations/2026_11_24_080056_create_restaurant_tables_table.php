<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table) {
            $table->string('table_id', 20)->primary();
            $table->string('branch_id', 20);
            $table->string('zone', 50);
            $table->unsignedTinyInteger('capacity');
            $table->string('status', 20)->index();

            $table->foreign('branch_id')
                ->references('branch_id')
                ->on('branches')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};