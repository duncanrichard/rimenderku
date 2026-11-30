<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreNoteRequest;
use App\Http\Requests\UpdateNoteRequest;
use App\Models\Note;
use App\Models\NoteAttachment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        Gate::authorize('viewAny', Note::class);

        return Inertia::render('Notes/Index', [
            'notes' => request()->user()->notes()
                ->with('attachments')
                ->latest('updated_at')
                ->paginate(8)
                ->through(fn (Note $note): array => $this->noteData($note)),
            'status' => session('status'),
        ]);
    }

    /**
     * Show the form for creating a new note.
     */
    public function create(): Response
    {
        Gate::authorize('create', Note::class);

        return Inertia::render('Notes/Create');
    }

    /**
     * Show the form for editing the specified note.
     */
    public function edit(Note $note): Response
    {
        Gate::authorize('update', $note);

        return Inertia::render('Notes/Edit', [
            'note' => [
                'id' => $note->id,
                'title' => $note->title,
                'content' => $note->content,
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreNoteRequest $request): RedirectResponse
    {
        Gate::authorize('create', Note::class);

        $note = $request->user()->notes()->create($request->safe()->only(['title', 'content']));

        $this->storeAttachments($note, $request->file('attachments', []));

        return to_route('notes.index')->with('status', 'Catatan berhasil disimpan.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateNoteRequest $request, Note $note): RedirectResponse
    {
        $note->update($request->safe()->only(['title', 'content']));

        $this->storeAttachments($note, $request->file('attachments', []));

        return to_route('notes.index')->with('status', 'Catatan berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->load('attachments');
        $note->attachments->each(fn (NoteAttachment $attachment) => Storage::disk($attachment->disk)->delete($attachment->path));
        $note->delete();

        return to_route('notes.index')->with('status', 'Catatan berhasil dihapus.');
    }

    /** @return array{id: string, title: string, content: string, updated_at: string, attachments: array<int, array{id: string, original_name: string, mime_type: string, size: int, download_url: string}>} */
    private function noteData(Note $note): array
    {
        return [
            'id' => $note->id,
            'title' => $note->title,
            'content' => $note->content,
            'updated_at' => $note->updated_at->toIso8601String(),
            'attachments' => $note->attachments
                ->map(fn (NoteAttachment $attachment): array => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'mime_type' => $attachment->mime_type,
                    'size' => $attachment->size,
                    'download_url' => route('notes.attachments.show', [$note, $attachment]),
                ])
                ->values()
                ->all(),
        ];
    }

    /** @param array<int, UploadedFile> $attachments */
    private function storeAttachments(Note $note, array $attachments): void
    {
        foreach ($attachments as $attachment) {
            $path = $attachment->store("notes/{$note->id}", 'local');

            $note->attachments()->create([
                'disk' => 'local',
                'path' => $path,
                'original_name' => $attachment->getClientOriginalName(),
                'mime_type' => $attachment->getMimeType() ?? 'application/octet-stream',
                'size' => $attachment->getSize() ?? 0,
            ]);
        }
    }
}
