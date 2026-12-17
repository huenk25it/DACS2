<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodSafetyWarning extends Model
{
    public function source()
    {
        return $this->belongsTo(ReferenceSource::class, 'reference_source_id');
    }
}
