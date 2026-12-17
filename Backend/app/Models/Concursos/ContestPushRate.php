<?php

namespace App\Models\Concursos;

use Illuminate\Database\Eloquent\Model;

class ContestPushRate extends Model
{
    protected $connection = 'budget';

    protected $fillable = ['contest_id', 'label', 'value', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];
}
