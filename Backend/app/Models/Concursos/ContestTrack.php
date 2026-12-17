<?php

namespace App\Models\Concursos;

use Illuminate\Database\Eloquent\Model;

class ContestTrack extends Model
{
    protected $connection = 'budget';

    public const METRICS = ['usd', 'units'];
    public const MODES = ['race', 'top', 'target'];
    public const PERIODS = ['contest', 'monthly'];

    protected $fillable = [
        'contest_id', 'name', 'pdvs', 'metric', 'target_metric', 'mode', 'winner_count', 'advisor_target', 'store_target',
        'period', 'monthly_targets', 'show_breakdown', 'sort_order',
    ];

    protected $casts = [
        'pdvs' => 'array',
        'monthly_targets' => 'array',
        'winner_count' => 'integer',
        'advisor_target' => 'float',
        'store_target' => 'float',
        'show_breakdown' => 'boolean',
        'sort_order' => 'integer',
    ];
}
