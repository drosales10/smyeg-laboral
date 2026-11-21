<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovimientoPrestacionAbono extends Model
{
    protected $table = 'movimiento_prestaciones_abonos';

    protected $fillable = [
        'movimiento_prestacion_id',
        'fecha',
        'monto',
        'moneda',
        'saldo_anterior',
        'saldo_nuevo',
        'concepto',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto' => 'decimal:2',
            'saldo_anterior' => 'decimal:2',
            'saldo_nuevo' => 'decimal:2',
        ];
    }

    public function movimiento(): BelongsTo
    {
        return $this->belongsTo(MovimientoPrestaciones::class, 'movimiento_prestacion_id');
    }
}
