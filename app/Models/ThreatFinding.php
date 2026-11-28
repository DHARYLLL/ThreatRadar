<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $finding_number
 * @property int|null $url_scan_id
 * @property int|null $threat_category_id
 * @property int|null $security_event_id
 * @property int|null $created_by
 * @property string $title
 * @property string|null $description
 * @property string $severity
 * @property string $status
 * @property CarbonImmutable|null $detected_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ThreatFinding extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    protected $fillable = [
        'finding_number',
        'url_scan_id',
        'threat_category_id',
        'security_event_id',
        'created_by',
        'title',
        'description',
        'severity',
        'status',
        'detected_at',
    ];

    protected $casts = [
        'detected_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<UrlScan, $this>
     */
    public function urlScan(): BelongsTo
    {
        return $this->belongsTo(UrlScan::class, 'url_scan_id');
    }

    /**
     * @return BelongsTo<ThreatCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ThreatCategory::class, 'threat_category_id');
    }

    /**
     * @return BelongsTo<SecurityEvent, $this>
     */
    public function securityEvent(): BelongsTo
    {
        return $this->belongsTo(SecurityEvent::class, 'security_event_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<Asset, $this>
     */
    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'finding_assets', 'finding_id', 'asset_id')
            ->withPivot('relationship_type', 'created_at');
    }

    /**
     * @return HasMany<RiskAssessment, $this>
     */
    public function riskAssessments(): HasMany
    {
        return $this->hasMany(RiskAssessment::class, 'finding_id');
    }

    /**
     * @return BelongsToMany<CorrelationGroup, $this>
     */
    public function correlationGroups(): BelongsToMany
    {
        return $this->belongsToMany(CorrelationGroup::class, 'correlation_findings', 'finding_id', 'correlation_group_id')
            ->withPivot('correlation_reason', 'added_at');
    }

    /**
     * @return BelongsToMany<Incident, $this>
     */
    public function incidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class, 'incident_findings', 'finding_id', 'incident_id')
            ->withPivot('created_at');
    }

    /**
     * @param  Builder<ThreatFinding>  $query
     * @return Builder<ThreatFinding>
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($search): void {
            $q->where('finding_number', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    /**
     * @param  Builder<ThreatFinding>  $query
     * @return Builder<ThreatFinding>
     */
    public function scopeFilterBySeverity(Builder $query, ?string $severity): Builder
    {
        if (! $severity) {
            return $query;
        }

        return $query->where('severity', $severity);
    }

    /**
     * @param  Builder<ThreatFinding>  $query
     * @return Builder<ThreatFinding>
     */
    public function scopeFilterByStatus(Builder $query, ?string $status): Builder
    {
        if (! $status) {
            return $query;
        }

        return $query->where('status', $status);
    }

    /**
     * @param  Builder<ThreatFinding>  $query
     * @return Builder<ThreatFinding>
     */
    public function scopeFilterByCategory(Builder $query, ?int $categoryId): Builder
    {
        if (! $categoryId) {
            return $query;
        }

        return $query->where('threat_category_id', $categoryId);
    }

    protected static function booted(): void
    {
        static::creating(function (ThreatFinding $finding) {
            if (! $finding->finding_number) {
                $finding->finding_number = static::generateFindingNumber();
            }
        });
    }

    protected static function generateFindingNumber(): string
    {
        $year = now()->year;
        $lastFinding = static::whereYear('created_at', $year)
            ->orderBy('id', 'desc')
            ->first();

        $sequence = $lastFinding ? ((int) substr($lastFinding->finding_number, -4)) + 1 : 1;

        do {
            $candidate = sprintf('TF-%d-%04d', $year, $sequence);
            $sequence++;
        } while (static::where('finding_number', $candidate)->exists());

        return $candidate;
    }
}
