<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Car extends Model
{
    protected $fillable = ['name'];

    /**
     * @return HasMany<Entry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }

    /**
     * @return array{id: int|null, name: string}
     */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }
}
