<?php

namespace App\Models;

use Database\Factories\NoteAttachmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['disk', 'path', 'original_name', 'mime_type', 'size'])]
class NoteAttachment extends Model
{
    /** @use HasFactory<NoteAttachmentFactory> */
    use HasFactory, HasUuids;

    public function note(): BelongsTo
    {
        return $this->belongsTo(Note::class);
    }
}
