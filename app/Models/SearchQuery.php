<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * Une recherche faite sur le site public (palette ou page /recherche).
 */
class SearchQuery extends Model
{
    use MassPrunable;

    public const SOURCE_PALETTE = 'palette';

    public const SOURCE_PAGE = 'page';

    /** Durée de conservation, en mois (purge par `model:prune`). */
    public const RETENTION_MONTHS = 13;

    public $timestamps = false;

    protected $fillable = [
        'query',
        'normalized',
        'locale',
        'source',
        'token',
        'results_count',
        'clicked_id',
        'clicked_type',
        'clicked_position',
        'visitor_id',
        'is_bot',
        'searched_at',
    ];

    protected $casts = [
        'results_count' => 'integer',
        'clicked_position' => 'integer',
        'is_bot' => 'boolean',
        'searched_at' => 'datetime',
    ];

    public function prunable(): Builder
    {
        return static::query()->where('searched_at', '<', now()->subMonths(self::RETENTION_MONTHS));
    }

    public function scopeHumans(Builder $query): Builder
    {
        return $query->where('is_bot', false);
    }
}
