<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Nutrient extends Model
{
    protected $primaryKey = 'code';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['code', 'label', 'unit'];

    protected function label(): Attribute
    {
        return Attribute::get(fn (string $label, array $attributes) => trans('momnest.nutrients')[$attributes['code'] ?? ''] ?? $label);
    }
}
