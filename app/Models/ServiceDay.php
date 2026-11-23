<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['service_id', 'day', 'checks', 'oks'])]
class ServiceDay extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'day' => 'date',
            'checks' => 'integer',
            'oks' => 'integer',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
