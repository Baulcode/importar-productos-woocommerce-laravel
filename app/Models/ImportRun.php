<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class ImportRun extends Model
{
    protected $guarded = [];

    protected $attributes = ['status' => 'running', 'created' => 0, 'updated' => 0, 'failed' => 0];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    /** Inicio de la última importación terminada con éxito (base de la sincronización incremental). */
    public static function lastSuccessfulStart(): ?Carbon
    {
        $date = static::where('status', 'completed')->latest('started_at')->value('started_at');

        return $date ? Carbon::parse($date) : null;
    }
}
