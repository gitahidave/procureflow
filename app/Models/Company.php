<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    protected $fillable = [
        'kra_pin',
        'name',
        'address',
        'county',
        'vat_registered',
    ];

    protected function casts(): array
    {
        return [
            'vat_registered' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
