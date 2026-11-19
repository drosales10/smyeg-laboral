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
        Schema::table('calculos_liquidacion_literal_c', function (Blueprint $table) {
            $table->string('motivo', 50)->nullable()->after('cargo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('calculos_liquidacion_literal_c', function (Blueprint $table) {
            $table->dropColumn('motivo');
        });
    }
};
