<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $provider
 * @property string $status
 * @property array<string, mixed>|null $configuration
 * @property string|null $credentials
 * @property CarbonImmutable|null $last_connected_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class Integration extends Model
{
    /** @use HasFactory<Factory<static>> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'provider',
        'status',
        'configuration',
        'credentials',
        'last_connected_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'credentials',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'configuration' => 'array',
            'last_connected_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<EventSource, $this>
     */
    public function eventSources(): HasMany
    {
        return $this->hasMany(EventSource::class, 'integration_id');
    }
}
