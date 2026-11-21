<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecurityEvent extends Model
{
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

    public function urlScan(): BelongsTo
    {
        return $this->belongsTo(UrlScan::class, 'url_scan_id');
    }

    public function eventSource(): BelongsTo
    {
        return $this->belongsTo(EventSource::class, 'event_source_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(ThreatFinding::class, 'security_event_id');
    }

    public function scopeSearch($query, ?string $search)
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('external_event_id', 'like', "%{$search}%")
                ->orWhere('event_type', 'like', "%{$search}%")
                ->orWhereHas('eventSource', function ($sourceQuery) use ($search) {
                    $sourceQuery->where('name', 'like', "%{$search}%");
                });
        });
    }

    public function scopeFilterBySource($query, ?int $sourceId)
    {
        if (! $sourceId) {
            return $query;
        }

        return $query->where('event_source_id', $sourceId);
    }

    public function scopeFilterByType($query, ?string $type)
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
