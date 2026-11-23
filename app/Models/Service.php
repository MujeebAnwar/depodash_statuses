<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['service_group_id', 'name', 'kind', 'server', 'event', 'url', 'enabled', 'sort_order'])]
class Service extends Model
{
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class, 'service_group_id');
    }

    public function checks(): HasMany
    {
        return $this->hasMany(Check::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(ServiceDay::class);
    }
}
