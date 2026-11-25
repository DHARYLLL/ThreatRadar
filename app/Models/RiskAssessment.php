<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskAssessment extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'finding_id',
        'finding_asset_id',
        'assessed_by',
        'likelihood',
        'impact',
        'asset_criticality',
        'risk_score',
        'risk_level',
        'justification',
        'assessed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'likelihood' => 'integer',
            'impact' => 'integer',
            'asset_criticality' => 'integer',
            'risk_score' => 'float',
            'assessed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ThreatFinding, $this>
     */
    public function finding(): BelongsTo
    {
        return $this->belongsTo(ThreatFinding::class, 'finding_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}
