<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\NoteAttachment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NoteAttachment>
 */
class NoteAttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'note_id' => Note::factory(),
            'disk' => 'local',
            'path' => 'notes/'.fake()->uuid().'/'.fake()->uuid().'.pdf',
            'original_name' => 'dokumen.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
        ];
    }
}
