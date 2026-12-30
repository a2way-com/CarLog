<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class Setting extends Model
{
    public const PRESSURE_UNITS = ['psi', 'bar', 'kPa'];

    public const DEFAULTS = [
        'currency' => 'EUR',
        'pressure_unit' => 'psi',
    ];

    protected $guarded = [];

    public static function current(): self
    {
        return self::query()->firstOrCreate(['id' => 1], self::DEFAULTS);
    }

    /**
     * @return array{currency: string, pressure_unit: string}
     */
    public function payload(): array
    {
        return [
            'currency' => $this->currency,
            'pressure_unit' => $this->pressure_unit,
        ];
    }
}
