<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MediosBilling\UsageEventKind;
use Carbon\CarbonInterface;
use Database\Factories\UsageEventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One billable usage fact for a workspace (today: one successful AI agent run).
 * Append-only: rows are inserted and never updated; they go away only with
 * their workspace (cascade). `meta` never holds customer content.
 */
class UsageEvent extends Model
{
    /** @use HasFactory<UsageEventFactory> */
    use HasFactory, HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'workspace_id',
        'kind',
        'meta',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => UsageEventKind::class,
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Usage events are append-only.');
        });
    }

    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * The workspaces' events created in the period, counted per workspace and kind.
     *
     * @param  list<string>  $workspaceIds
     */
    public function scopeCountPerWorkspaceAndKind(Builder $query, array $workspaceIds, CarbonInterface $from, CarbonInterface $until): Builder
    {
        return $query->whereIn('usage_events.workspace_id', $workspaceIds)
            ->whereBetween('usage_events.created_at', [$from, $until])
            ->select(['usage_events.workspace_id', 'usage_events.kind'])
            ->selectRaw('count(*) as total')
            ->groupBy(['usage_events.workspace_id', 'usage_events.kind']);
    }
}
