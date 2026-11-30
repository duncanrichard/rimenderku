<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\NoteAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NoteAttachmentController extends Controller
{
    public function show(Note $note, NoteAttachment $attachment): StreamedResponse
    {
        Gate::authorize('view', $note);

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    public function destroy(Note $note, NoteAttachment $attachment): RedirectResponse
    {
        Gate::authorize('update', $note);

        Storage::disk($attachment->disk)->delete($attachment->path);
        $attachment->delete();

        return to_route('notes.index')->with('status', 'Lampiran berhasil dihapus.');
    }
}
