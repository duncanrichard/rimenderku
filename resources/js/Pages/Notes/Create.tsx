import NoteForm from '@/Components/NoteForm';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function Create() {
    return (
        <AuthenticatedLayout>
            <Head title="Tambah catatan" />
            <section className="note-editor-page" aria-labelledby="create-note-title">
                <h1 className="sr-only" id="create-note-title">Tambah catatan</h1>
                <NoteForm backUrl={route('notes.index')} />
            </section>
        </AuthenticatedLayout>
    );
}
