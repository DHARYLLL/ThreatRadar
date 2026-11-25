<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asset extends Model
{
    /** @use HasFactory<Factory<static>> */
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

    /**
     * @return BelongsTo<AssetType, $this>
     */
    public function assetType(): BelongsTo
    {
        return $this->belongsTo(AssetType::class, 'asset_type_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    /**
     * @return HasMany<UrlScan, $this>
     */
    public function urlScans(): HasMany
    {
        return $this->hasMany(UrlScan::class, 'asset_id');
    }

    /**
     * @return BelongsToMany<ThreatFinding, $this>
     */
    public function findings(): BelongsToMany
    {
        return $this->belongsToMany(ThreatFinding::class, 'finding_assets', 'asset_id', 'finding_id')
            ->withPivot('relationship_type', 'created_at');
    }
}
