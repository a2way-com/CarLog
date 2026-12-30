<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Entry extends Model
{
    public const KIND_REFUEL = 'refuel';

    public const KIND_SERVICE = 'service';

    public const KIND_TYRE_CHANGE = 'tyre_change';

    public const KIND_TYRE_INFLATE = 'tyre_inflate';

    public const KINDS = [
        self::KIND_REFUEL,
        self::KIND_SERVICE,
        self::KIND_TYRE_CHANGE,
        self::KIND_TYRE_INFLATE,
    ];

    protected $fillable = [
        'car_id',
        'kind',
        'date',
        'odometer',
        'litres',
        'cost',
        'full_tank',
        'pressure',
        'note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'car_id' => 'integer',
            'odometer' => 'integer',
            'litres' => 'float',
            'cost' => 'float',
            'full_tank' => 'boolean',
            'pressure' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Car, $this>
     */
    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'car_id' => $this->car_id,
            'kind' => $this->kind,
            'date' => $this->date,
            'odometer' => $this->odometer,
            'litres' => $this->litres,
            'cost' => $this->cost,
            'full_tank' => $this->full_tank,
            'pressure' => $this->pressure,
            'note' => $this->note ?? '',
        ];
    }
}
