<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Integration extends Model
{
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

    public function eventSources(): HasMany
    {
        return $this->hasMany(EventSource::class, 'integration_id');
    }
}
