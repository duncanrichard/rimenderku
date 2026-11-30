import NoteForm from '@/Components/NoteForm';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

type Note = {
    id: string;
    title: string;
    content: string;
};

export default function Edit({ note }: { note: Note }) {
    return (
        <AuthenticatedLayout>
            <Head title="Ubah catatan" />
            <section className="note-editor-page" aria-labelledby="edit-note-title">
                <h1 className="sr-only" id="edit-note-title">Ubah catatan</h1>
                <NoteForm note={note} backUrl={route('notes.index')} />
            </section>
        </AuthenticatedLayout>
    );
}
