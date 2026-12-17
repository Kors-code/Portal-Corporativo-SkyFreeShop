<?php

namespace App\Models\Concursos;

use Illuminate\Database\Eloquent\Model;

class ContestFilter extends Model
{
    protected $connection = 'budget';

    public const TYPES = ['product_code', 'brand', 'provider'];

    protected $fillable = ['contest_id', 'type', 'value', 'label', 'target', 'sort_order'];

    protected $casts = [
        'target' => 'float',
        'sort_order' => 'integer',
    ];
}
