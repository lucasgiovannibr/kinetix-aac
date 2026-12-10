<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;

class TicketMessage extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['from_staff' => 'boolean', 'internal' => 'boolean'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    /**
     * Guarda as imagens enviadas com a mensagem (fora da pasta pública, em tickets/{id}).
     *
     * @param  array<int, UploadedFile>  $files
     */
    public function storeAttachments(array $files): void
    {
        foreach ($files as $file) {
            $this->attachments()->create([
                'path' => $file->store("tickets/{$this->ticket_id}", 'local'),
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 120),
                'mime' => $file->getMimeType(),
                'size' => $file->getSize(),
            ]);
        }
    }
}
