<?php

namespace App\Models\Concursos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contest extends Model
{
    protected $connection = 'budget';

    protected $fillable = [
        'name', 'sponsor', 'section_title', 'headline', 'tagline', 'rules', 'prize', 'notes', 'warning',
        'push_title', 'push_subtitle', 'push_notes', 'starts_on', 'ends_on', 'is_active', 'sort_order',
        'excluded_seller_ids', 'excluded_label', 'created_by', 'updated_by',
    ];

    protected $casts = [
        'starts_on' => 'date:Y-m-d',
        'ends_on' => 'date:Y-m-d',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'excluded_seller_ids' => 'array',
    ];

    public function tracks(): HasMany
    {
        return $this->hasMany(ContestTrack::class)->orderBy('sort_order')->orderBy('id');
    }

    public function filters(): HasMany
    {
        return $this->hasMany(ContestFilter::class)->orderBy('sort_order')->orderBy('id');
    }

    public function pushRates(): HasMany
    {
        return $this->hasMany(ContestPushRate::class)->orderBy('sort_order')->orderBy('id');
    }
}
