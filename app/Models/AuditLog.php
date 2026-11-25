<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Immutable append-only audit trail entry.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $entity_type
 * @property int|null $entity_id
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 */
class AuditLog extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        $term = trim((string) $search);
        if ($term === '') {
            return $query;
        }

        $needle = '%'.mb_strtolower($term).'%';

        return $query->where(function (Builder $q) use ($needle, $term): void {
            $q->whereRaw('LOWER(action) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(COALESCE(entity_type, \'\')) LIKE ?', [$needle])
                ->orWhereRaw('CAST(COALESCE(entity_id, 0) AS TEXT) LIKE ?', [$needle])
                ->orWhereRaw('LOWER(COALESCE(CAST(ip_address AS TEXT), \'\')) LIKE ?', [$needle])
                ->orWhereHas('user', function (Builder $uq) use ($needle): void {
                    $uq->whereRaw('LOWER(name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$needle]);
                });

            if (ctype_digit($term)) {
                $q->orWhere('entity_id', (int) $term);
            }
        });
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public function scopeFilterAction(Builder $query, ?string $action): Builder
    {
        if (! $action) {
            return $query;
        }

        return $query->where('action', $action);
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public function scopeFilterEntityType(Builder $query, ?string $entityType): Builder
    {
        if (! $entityType) {
            return $query;
        }

        return $query->where('entity_type', $entityType);
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public function scopeFilterActor(Builder $query, ?string $actor): Builder
    {
        if (! $actor) {
            return $query;
        }

        if ($actor === 'system') {
            return $query->whereNull('user_id');
        }

        return $query->where('user_id', (int) $actor);
    }

    /**
     * @param  Builder<AuditLog>  $query
     * @return Builder<AuditLog>
     */
    public function scopeFilterDateRange(Builder $query, ?string $from, ?string $to): Builder
    {
        if ($from) {
            $query->where('created_at', '>=', Carbon::parse($from)->startOfDay());
        }

        if ($to) {
            $query->where('created_at', '<=', Carbon::parse($to)->endOfDay());
        }

        return $query;
    }
}
