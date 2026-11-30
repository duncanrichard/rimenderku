import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

type Attachment = {
    id: string;
    original_name: string;
    mime_type: string;
    size: number;
    download_url: string;
};

type Note = {
    id: string;
    title: string;
    content: string;
    updated_at: string;
    attachments: Attachment[];
};

type PaginatedNotes = {
    data: Note[];
    current_page: number;
    last_page: number;
    total: number;
};

const formatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: '2-digit',
    timeZone: 'Asia/Jakarta',
});

function pageItems(currentPage: number, lastPage: number): Array<number | 'ellipsis'> {
    const pages = new Set([1, lastPage]);

    for (let page = currentPage - 2; page <= currentPage + 2; page += 1) {
        if (page > 0 && page <= lastPage) {
            pages.add(page);
        }
    }

    return [...pages].sort((first, second) => first - second).reduce<Array<number | 'ellipsis'>>((items, page) => {
        const previousPage = items.at(-1);

        if (typeof previousPage === 'number' && page - previousPage > 1) {
            items.push('ellipsis');
        }

        items.push(page);

        return items;
    }, []);
}

function fileSize(size: number): string {
    if (size < 1024 * 1024) {
        return `${Math.max(1, Math.round(size / 1024))} KB`;
    }

    return `${(size / (1024 * 1024)).toFixed(1)} MB`;
}

export default function Index({ notes, status }: { notes: PaginatedNotes; status?: string }) {
    function deleteNote(note: Note): void {
        if (window.confirm(`Hapus catatan \"${note.title}\"?`)) {
            router.delete(route('notes.destroy', note.id), { preserveScroll: true });
        }
    }

    function deleteAttachment(note: Note, attachment: Attachment): void {
        if (window.confirm(`Hapus lampiran \"${attachment.original_name}\"?`)) {
            router.delete(route('notes.attachments.destroy', [note.id, attachment.id]), { preserveScroll: true });
        }
    }

    return (
        <AuthenticatedLayout>
            <Head title="Catatan" />
            <section className="notes-page" aria-labelledby="notes-title">
                <header className="notes-page-header">
                    <div>
                        <h1 id="notes-title">Catatan</h1>
                        <p>Simpan hal penting agar mudah ditemukan lagi.</p>
                    </div>
                    <Link className="rimender-primary-action notes-header-add" href={route('notes.create')}>Tambah catatan</Link>
                </header>

                {status && <p className="rimender-status" role="status">{status}</p>}

                {notes.data.length === 0 ? (
                    <section className="notes-empty">
                        <h2>Belum ada catatan</h2>
                        <p>Mulai dari satu catatan singkat untuk menyimpan informasi penting.</p>
                    </section>
                ) : (
                    <ul className="notes-list" aria-label="Daftar catatan">
                        {notes.data.map((note) => (
                            <li className="note-card" key={note.id}>
                                <div className="note-card-heading">
                                    <h2>{note.title}</h2>
                                    <time dateTime={note.updated_at}>Diperbarui {formatter.format(new Date(note.updated_at))}</time>
                                </div>
                                <p>{note.content}</p>
                                {note.attachments.length > 0 && (
                                    <section className="note-attachments" aria-label={`Lampiran ${note.title}`}>
                                        <h3>Lampiran</h3>
                                        <ul>
                                            {note.attachments.map((attachment) => (
                                                <li key={attachment.id}>
                                                    <a href={attachment.download_url}>{attachment.original_name} <span>({fileSize(attachment.size)})</span></a>
                                                    <button type="button" onClick={() => deleteAttachment(note, attachment)}>Hapus</button>
                                                </li>
                                            ))}
                                        </ul>
                                    </section>
                                )}
                                <div className="note-card-actions">
                                    <Link className="note-list-action note-list-action-edit" href={route('notes.edit', note.id)}>Ubah</Link>
                                    <button className="note-list-action note-list-action-delete" type="button" onClick={() => deleteNote(note)}>Hapus</button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                {notes.last_page > 1 && (
                    <nav className="notes-pagination" aria-label="Navigasi halaman catatan">
                        <p>{notes.total} catatan</p>
                        <div className="notes-pagination-controls">
                            {notes.current_page > 1 ? (
                                <Link className="notes-page-button" href={route('notes.index', { page: notes.current_page - 1 })} preserveScroll>← Sebelumnya</Link>
                            ) : (
                                <span className="notes-page-button is-disabled" aria-disabled="true">← Sebelumnya</span>
                            )}
                            {pageItems(notes.current_page, notes.last_page).map((page, index) => page === 'ellipsis' ? (
                                <span className="notes-page-ellipsis" key={`ellipsis-${index}`} aria-hidden="true">…</span>
                            ) : (
                                <Link
                                    aria-current={page === notes.current_page ? 'page' : undefined}
                                    className={page === notes.current_page ? 'notes-page-button is-active' : 'notes-page-button'}
                                    href={route('notes.index', { page })}
                                    key={page}
                                    preserveScroll
                                >
                                    {page}
                                </Link>
                            ))}
                            {notes.current_page < notes.last_page ? (
                                <Link className="notes-page-button" href={route('notes.index', { page: notes.current_page + 1 })} preserveScroll>Berikutnya →</Link>
                            ) : (
                                <span className="notes-page-button is-disabled" aria-disabled="true">Berikutnya →</span>
                            )}
                        </div>
                    </nav>
                )}

                <Link className="notes-add-fab" href={route('notes.create')} aria-label="Tambah catatan">
                    <span aria-hidden="true">+</span>
                </Link>
            </section>
        </AuthenticatedLayout>
    );
}
