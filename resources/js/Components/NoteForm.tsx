import { Link, useForm } from '@inertiajs/react';
import { FormEvent, useRef } from 'react';

type EditableNote = {
    id: string;
    title: string;
    content: string;
};

type NoteFormProps = {
    note?: EditableNote;
    onSuccess?: () => void;
    backUrl: string;
};

export default function NoteForm({ note, onSuccess, backUrl }: NoteFormProps) {
    const attachmentInput = useRef<HTMLInputElement>(null);
    const form = useForm({
        title: note?.title ?? '',
        content: note?.content ?? '',
        attachments: [] as File[],
    });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const options = {
            forceFormData: true,
            preserveScroll: true,
            onSuccess,
        };

        if (note) {
            form.put(route('notes.update', note.id), options);

            return;
        }

        form.post(route('notes.store'), options);
    }

    return (
        <form className="note-editor" onSubmit={submit}>
            <div className="note-editor-topbar">
                <Link className="note-editor-icon-button" href={backUrl} aria-label="Kembali ke catatan" title="Kembali">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M19 12H5M11 18l-6-6 6-6" />
                    </svg>
                </Link>
                <button className="note-editor-save" type="submit" disabled={form.processing} aria-label={note ? 'Simpan perubahan' : 'Simpan catatan'} title={note ? 'Simpan perubahan' : 'Simpan catatan'}>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m5 12 4.5 4.5L19 7" />
                    </svg>
                </button>
            </div>
            <input
                className="note-editor-title"
                id="note-title"
                name="title"
                value={form.data.title}
                onChange={(event) => form.setData('title', event.target.value)}
                placeholder="Judul"
                aria-label="Judul catatan"
                aria-invalid={Boolean(form.errors.title)}
                aria-describedby={form.errors.title ? 'note-title-error' : undefined}
                maxLength={120}
                required
            />
            {form.errors.title && <p className="rimender-field-error" id="note-title-error">{form.errors.title}</p>}

            <p className="note-editor-meta">{note ? 'Perbarui catatan Anda' : 'Catatan baru'} · {form.data.content.length} karakter</p>
            <textarea
                className="note-editor-content"
                id="note-content"
                name="content"
                value={form.data.content}
                onChange={(event) => form.setData('content', event.target.value)}
                placeholder="Mulai mengetik"
                aria-label="Isi catatan"
                aria-invalid={Boolean(form.errors.content)}
                aria-describedby={form.errors.content ? 'note-content-error' : undefined}
                maxLength={10000}
                rows={12}
                required
            />
            {form.errors.content && <p className="rimender-field-error" id="note-content-error">{form.errors.content}</p>}

            <div className="note-editor-toolbar">
                <button className="note-editor-icon-button" type="button" onClick={() => attachmentInput.current?.click()} aria-label="Tambah lampiran" title="Tambah lampiran">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="m21.4 11.6-8.9 8.9a6 6 0 0 1-8.5-8.5l9.6-9.6a4 4 0 0 1 5.7 5.7l-9.6 9.6a2 2 0 0 1-2.8-2.8l8.9-8.9" />
                    </svg>
                </button>
                <input
                    ref={attachmentInput}
                    className="sr-only"
                    id="note-attachments"
                    name="attachments"
                    type="file"
                    multiple
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.zip,.jpg,.jpeg,.png"
                    onChange={(event) => form.setData('attachments', Array.from(event.currentTarget.files ?? []))}
                    aria-describedby="note-attachments-help"
                />
                <p className="note-editor-attachment-status" id="note-attachments-help">
                    {form.data.attachments.length > 0 ? `${form.data.attachments.length} file siap diunggah` : 'Tambah lampiran'}
                </p>
            </div>
            {form.errors.attachments && <p className="rimender-field-error">{form.errors.attachments}</p>}
        </form>
    );
}
