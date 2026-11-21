<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UrlScan extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'scan_number',
        'submitted_by_user_id',
        'asset_id',
        'submitted_url',
        'normalized_url',
        'final_url',
        'domain',
        'resolved_ip',
        'http_status_code',
        'status',
        'verdict',
        'risk_score',
        'findings_count',
        'scan_summary',
        'error_message',
        'started_at',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'http_status_code' => 'integer',
            'risk_score' => 'float',
            'findings_count' => 'integer',
            'scan_summary' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'asset_id');
    }

    public function securityEvents(): HasMany
    {
        return $this->hasMany(SecurityEvent::class, 'url_scan_id');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(ThreatFinding::class, 'url_scan_id');
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($search) {
            $q->where('scan_number', 'like', "%{$search}%")
                ->orWhere('submitted_url', 'like', "%{$search}%")
                ->orWhere('normalized_url', 'like', "%{$search}%")
                ->orWhere('domain', 'like', "%{$search}%");
        });
    }

    public function scopeFilterByVerdict(Builder $query, ?string $verdict): Builder
    {
        if (! $verdict) {
            return $query;
        }

        return $query->where('verdict', $verdict);
    }

    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        if (! $status) {
            return $query;
        }

        return $query->where('status', $status);
    }

    protected static function booted(): void
    {
        static::creating(function (UrlScan $scan) {
            if (! $scan->scan_number) {
                $scan->scan_number = static::generateScanNumber();
            }
        });
    }

    public static function generateScanNumber(): string
    {
        $year = now()->year;
        $lastScan = static::whereYear('created_at', $year)
            ->orderByDesc('id')
            ->first();

        $sequence = $lastScan ? ((int) substr($lastScan->scan_number, -4)) + 1 : 1;

        return sprintf('SCN-%d-%04d', $year, $sequence);
    }
}
