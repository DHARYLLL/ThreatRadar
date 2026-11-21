<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ThreatFinding extends Model
{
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

    public function urlScan(): BelongsTo
    {
        return $this->belongsTo(UrlScan::class, 'url_scan_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ThreatCategory::class, 'threat_category_id');
    }

    public function securityEvent(): BelongsTo
    {
        return $this->belongsTo(SecurityEvent::class, 'security_event_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assets(): BelongsToMany
    {
        return $this->belongsToMany(Asset::class, 'finding_assets', 'finding_id', 'asset_id')
            ->withPivot('relationship_type', 'created_at');
    }

    public function riskAssessments(): HasMany
    {
        return $this->hasMany(RiskAssessment::class, 'finding_id');
    }

    public function correlationGroups(): BelongsToMany
    {
        return $this->belongsToMany(CorrelationGroup::class, 'correlation_findings', 'finding_id', 'correlation_group_id')
            ->withPivot('correlation_reason', 'added_at');
    }

    public function incidents(): BelongsToMany
    {
        return $this->belongsToMany(Incident::class, 'incident_findings', 'finding_id', 'incident_id')
            ->withPivot('created_at');
    }

    public function scopeSearch($query, ?string $search)
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('finding_number', 'like', "%{$search}%")
                ->orWhere('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        });
    }

    public function scopeFilterBySeverity($query, ?string $severity)
    {
        if (! $severity) {
            return $query;
        }

        return $query->where('severity', $severity);
    }

    public function scopeFilterByStatus($query, ?string $status)
    {
        if (! $status) {
            return $query;
        }

        return $query->where('status', $status);
    }

    public function scopeFilterByCategory($query, ?int $categoryId)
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

        return sprintf('TF-%d-%04d', $year, $sequence);
    }
}
