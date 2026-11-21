<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'asset_type_id',
        'asset_tag',
        'name',
        'url',
        'hostname',
        'ip_address',
        'operating_system',
        'location',
        'owner_user_id',
        'criticality',
        'status',
        'description',
    ];

    public function assetType(): BelongsTo
    {
        return $this->belongsTo(AssetType::class, 'asset_type_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function urlScans(): HasMany
    {
        return $this->hasMany(UrlScan::class, 'asset_id');
    }

    public function findings(): BelongsToMany
    {
        return $this->belongsToMany(ThreatFinding::class, 'finding_assets', 'asset_id', 'finding_id')
            ->withPivot('relationship_type', 'created_at');
    }
}
