<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShopSubscription extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['current_period_end' => 'datetime', 'cancel_at_period_end' => 'boolean'];
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'trialing', 'past_due'], true);
    }
}
