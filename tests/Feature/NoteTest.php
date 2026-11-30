<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\NoteAttachment;
use App\Models\User;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NoteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SuperAdminSeeder::class);
    }

    private function userWithNotePermissions(): User
    {
        $user = User::factory()->create();
        $user->assignRole('User');

        return $user;
    }

    public function test_authenticated_user_can_create_a_note(): void
    {
        $user = $this->userWithNotePermissions();

        $response = $this->actingAs($user)->post(route('notes.store'), [
            'title' => 'Akses server',
            'content' => 'Perbarui kredensial sebelum tanggal jatuh tempo.',
        ]);

        $response->assertRedirect(route('notes.index'));
        $this->assertDatabaseHas('notes', [
            'user_id' => $user->id,
            'title' => 'Akses server',
            'content' => 'Perbarui kredensial sebelum tanggal jatuh tempo.',
        ]);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', Note::query()->value('id'));
    }

    public function test_user_with_note_permission_can_view_the_create_note_page(): void
    {
        $user = $this->userWithNotePermissions();

        $response = $this->actingAs($user)->get(route('notes.create'));

        $response->assertOk();
        $this->assertSame('Notes/Create', $response->viewData('page')['component']);
    }

    public function test_user_can_view_their_note_edit_page(): void
    {
        $user = $this->userWithNotePermissions();
        $note = Note::factory()->for($user)->create([
            'title' => 'Akses server',
            'content' => 'Perbarui kredensial.',
        ]);

        $response = $this->actingAs($user)->get(route('notes.edit', $note));

        $response->assertOk();
        $page = $response->viewData('page');
        $this->assertSame('Notes/Edit', $page['component']);
        $this->assertSame('Akses server', $page['props']['note']['title']);
    }

    public function test_user_cannot_view_another_users_note_edit_page(): void
    {
        $note = Note::factory()->for($this->userWithNotePermissions())->create();
        $user = $this->userWithNotePermissions();

        $this->actingAs($user)
            ->get(route('notes.edit', $note))
            ->assertForbidden();
    }

    public function test_authenticated_user_can_create_a_note_with_multiple_attachments(): void
    {
        Storage::fake('local');
        $user = $this->userWithNotePermissions();

        $response = $this->actingAs($user)->post(route('notes.store'), [
            'title' => 'Dokumen server',
            'content' => 'Simpan berkas pendukung.',
            'attachments' => [
                UploadedFile::fake()->create('invoice.pdf', 100, 'application/pdf'),
                UploadedFile::fake()->create('konfigurasi.zip', 200, 'application/zip'),
            ],
        ]);

        $response->assertRedirect(route('notes.index'));
        $note = Note::query()->where('title', 'Dokumen server')->firstOrFail();

        $this->assertCount(2, $note->attachments);
        $note->attachments->each(function (NoteAttachment $attachment): void {
            Storage::disk('local')->assertExists($attachment->path);
            $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $attachment->id);
        });
    }

    public function test_note_requires_a_title_and_content_when_created(): void
    {
        $user = $this->userWithNotePermissions();

        $response = $this->actingAs($user)->from(route('notes.index'))->post(route('notes.store'), [
            'title' => '',
            'content' => '',
        ]);

        $response->assertSessionHasErrors(['title', 'content']);
        $this->assertDatabaseCount('notes', 0);
    }

    public function test_user_cannot_update_another_users_note(): void
    {
        $owner = $this->userWithNotePermissions();
        $note = Note::factory()->for($owner)->create();
        $user = $this->userWithNotePermissions();

        $response = $this->actingAs($user)->put(route('notes.update', $note), [
            'title' => 'Catatan tidak sah',
            'content' => 'Tidak boleh tersimpan.',
        ]);

        $response->assertForbidden();
        $this->assertSame($note->title, $note->refresh()->title);
    }

    public function test_user_can_update_their_note(): void
    {
        $user = $this->userWithNotePermissions();
        $note = Note::factory()->for($user)->create();

        $response = $this->actingAs($user)->put(route('notes.update', $note), [
            'title' => 'Akses server terbaru',
            'content' => 'Kredensial sudah diperbarui.',
        ]);

        $response->assertRedirect(route('notes.index'));
        $this->assertDatabaseHas('notes', [
            'id' => $note->id,
            'title' => 'Akses server terbaru',
            'content' => 'Kredensial sudah diperbarui.',
        ]);
    }

    public function test_user_sees_eight_notes_per_page(): void
    {
        $user = $this->userWithNotePermissions();
        Note::factory()->count(9)->for($user)->create();

        $response = $this->actingAs($user)->get(route('notes.index', ['page' => 2]));

        $response->assertOk();
        $page = $response->viewData('page');

        $this->assertSame(2, $page['props']['notes']['current_page']);
        $this->assertSame(2, $page['props']['notes']['last_page']);
        $this->assertCount(1, $page['props']['notes']['data']);
    }

    public function test_user_can_delete_their_note(): void
    {
        Storage::fake('local');
        $user = $this->userWithNotePermissions();
        $note = Note::factory()->for($user)->create();
        $attachment = NoteAttachment::factory()->for($note)->create();
        Storage::disk('local')->put($attachment->path, 'dokumen catatan');

        $response = $this->actingAs($user)->delete(route('notes.destroy', $note));

        $response->assertRedirect(route('notes.index'));
        $this->assertModelMissing($note);
        Storage::disk('local')->assertMissing($attachment->path);
    }

    public function test_user_can_delete_an_attachment_from_their_note(): void
    {
        Storage::fake('local');
        $user = $this->userWithNotePermissions();
        $note = Note::factory()->for($user)->create();
        $attachment = NoteAttachment::factory()->for($note)->create();
        Storage::disk('local')->put($attachment->path, 'dokumen catatan');

        $response = $this->actingAs($user)->delete(route('notes.attachments.destroy', [$note, $attachment]));

        $response->assertRedirect(route('notes.index'));
        $this->assertModelMissing($attachment);
        Storage::disk('local')->assertMissing($attachment->path);
    }
}
