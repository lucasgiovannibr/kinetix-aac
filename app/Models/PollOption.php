<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PollOption extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    /** URL da imagem (null sem imagem); o ?v= muda quando a imagem muda, então pode ficar em cache. */
    public function imageUrl(): ?string
    {
        return $this->image_path ? route('polls.option-image', ['option' => $this->id, 'v' => substr(md5($this->image_path), 0, 8)]) : null;
    }
}
