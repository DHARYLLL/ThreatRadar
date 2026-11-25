<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecurityEvent extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'url_scan_id',
        'event_source_id',
        'created_by',
        'external_event_id',
        'event_type',
        'raw_payload',
        'occurred_at',
        'received_at',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'received_at' => 'datetime',
        'raw_payload' => 'array',
    ];

    /**
     * @return BelongsTo<UrlScan, $this>
     */
    public function urlScan(): BelongsTo
    {
        return $this->belongsTo(UrlScan::class, 'url_scan_id');
    }

    /**
     * @return BelongsTo<EventSource, $this>
     */
    public function eventSource(): BelongsTo
    {
        return $this->belongsTo(EventSource::class, 'event_source_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<ThreatFinding, $this>
     */
    public function findings(): HasMany
    {
        return $this->hasMany(ThreatFinding::class, 'security_event_id');
    }

    /**
     * @param  Builder<SecurityEvent>  $query
     * @return Builder<SecurityEvent>
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($search): void {
            $q->where('external_event_id', 'like', "%{$search}%")
                ->orWhere('event_type', 'like', "%{$search}%")
                ->orWhereHas('eventSource', function (Builder $sourceQuery) use ($search): void {
                    $sourceQuery->where('name', 'like', "%{$search}%");
                });
        });
    }

    /**
     * @param  Builder<SecurityEvent>  $query
     * @return Builder<SecurityEvent>
     */
    public function scopeFilterBySource(Builder $query, ?int $sourceId): Builder
    {
        if (! $sourceId) {
            return $query;
        }

        return $query->where('event_source_id', $sourceId);
    }

    /**
     * @param  Builder<SecurityEvent>  $query
     * @return Builder<SecurityEvent>
     */
    public function scopeFilterByType(Builder $query, ?string $type): Builder
    {
        if (! $type) {
            return $query;
        }

        return $query->where('event_type', $type);
    }

    protected static function booted(): void
    {
        static::creating(function (SecurityEvent $event) {
            if (! $event->received_at) {
                $event->received_at = now();
            }
        });
    }
}
