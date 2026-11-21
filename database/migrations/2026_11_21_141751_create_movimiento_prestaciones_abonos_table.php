<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimiento_prestaciones_abonos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('movimiento_prestacion_id');
            $table->date('fecha');
            $table->decimal('monto', 15, 2);
            $table->string('moneda', 3);
            $table->decimal('saldo_anterior', 15, 2);
            $table->decimal('saldo_nuevo', 15, 2);
            $table->string('concepto')->nullable();
            $table->timestamps();

            $table->foreign(
                'movimiento_prestacion_id',
                DB::getTablePrefix().'mpa_movimiento_fk'
            )->references('id')->on('movimientos_prestaciones')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimiento_prestaciones_abonos');
    }
};
