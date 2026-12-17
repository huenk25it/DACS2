<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PregnancyProfile extends Model
{
    protected $guarded = ['id', 'user_id', 'active'];

    protected function casts(): array
    {
        return ['lmp' => 'immutable_date', 'clinical_due_date' => 'immutable_date', 'birth_date' => 'immutable_date',
            'active' => 'boolean', 'multiple' => 'boolean', 'special_care' => 'boolean', 'early_kicks' => 'boolean'];
    }
}
