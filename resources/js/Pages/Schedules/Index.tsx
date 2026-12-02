import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type Schedule = { id: string; title: string; scheduled_for: string; reminder_minutes: number; next_due_at: string; next_reminder_at: string };
type PaginatedSchedules = { data: Schedule[]; pagination: { current_page: number; last_page: number; total: number } };
type Filters = { filter: 'date' | 'month' | null; due_date: string | null; due_month: string | null };
type ManualSend = { schedule_count: number; recipient_count: number };

const formatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', year: '2-digit', timeZone: 'Asia/Jakarta' });

export default function Index({ schedules, filters, manual_send: manualSend, status }: { schedules: PaginatedSchedules; filters: Filters; manual_send: ManualSend; status?: string }) {
    const [filterType, setFilterType] = useState<'date' | 'month'>(filters.filter ?? 'date');
    const [dueDate, setDueDate] = useState(filters.due_date ?? '');
    const [dueMonth, setDueMonth] = useState(filters.due_month ?? '');
    const pages = Array.from({ length: schedules.pagination.last_page }, (_, index) => index + 1);
    const deleteSchedule = (schedule: Schedule) => { if (window.confirm(`Hapus jadwal "${schedule.title}"?`)) router.delete(route('schedules.destroy', schedule.id)); };
    const visitSchedules = (page?: number): void => {
        router.get(route('schedules.index'), {
            ...(filterType === 'date' && dueDate ? { filter: 'date', due_date: dueDate } : {}),
            ...(filterType === 'month' && dueMonth ? { filter: 'month', due_month: dueMonth } : {}),
            ...(page ? { page } : {}),
        }, { preserveScroll: true, preserveState: true });
    };
    const submitFilter = (event: FormEvent<HTMLFormElement>): void => { event.preventDefault(); visitSchedules(); };
    const clearFilter = (): void => {
        setDueDate('');
        setDueMonth('');
        router.get(route('schedules.index'), {}, { preserveScroll: true, preserveState: true });
    };
    const sendFilteredSchedules = (): void => {
        if (!filters.filter || !window.confirm(`Kirim ringkasan ${manualSend.schedule_count} jadwal ke ${manualSend.recipient_count} nomor WhatsApp?`)) {
            return;
        }

        router.post(route('schedules.send-filtered'), {
            filter: filters.filter,
            ...(filters.due_date ? { due_date: filters.due_date } : {}),
            ...(filters.due_month ? { due_month: filters.due_month } : {}),
        }, { preserveScroll: true });
    };

    return (
        <AuthenticatedLayout>
            <Head title="Jadwal" />
            <section className="schedule-preview" aria-labelledby="schedules-title">
                <header className="schedule-preview-header">
                    <div className="schedule-preview-heading">
                        <h1 id="schedules-title">Jadwal</h1>
                        <p>Setiap jadwal berulang otomatis tiap bulan.</p>
                    </div>
                    <Link className="rimender-primary-action schedule-header-add" href={route('schedules.create')}>Buat jadwal</Link>
                </header>
                {status && <p className="rimender-status" role="status">{status}</p>}
                <form className="schedule-filter" onSubmit={submitFilter}>
                    <fieldset>
                        <legend>Filter due date</legend>
                        <div className="schedule-filter-mode" aria-label="Jenis filter due date">
                            <button type="button" className={filterType === 'date' ? 'is-active' : undefined} aria-pressed={filterType === 'date'} onClick={() => setFilterType('date')}>Tanggal</button>
                            <button type="button" className={filterType === 'month' ? 'is-active' : undefined} aria-pressed={filterType === 'month'} onClick={() => setFilterType('month')}>Bulan</button>
                        </div>
                        {filterType === 'date' ? (
                            <label htmlFor="due-date-filter">Pilih tanggal<input id="due-date-filter" type="date" value={dueDate} onChange={(event) => setDueDate(event.target.value)} /></label>
                        ) : (
                            <label htmlFor="due-month-filter">Pilih bulan<input id="due-month-filter" type="month" value={dueMonth} onChange={(event) => setDueMonth(event.target.value)} /></label>
                        )}
                        <div className="schedule-filter-actions">
                            <button type="submit">Terapkan filter</button>
                            {(filters.filter || dueDate || dueMonth) && <button type="button" onClick={clearFilter}>Reset filter</button>}
                        </div>
                    </fieldset>
                </form>
                {filters.filter && manualSend.schedule_count > 0 && (
                    <section className="schedule-manual-send" aria-label="Kirim ringkasan jadwal">
                        <p className="schedule-manual-send-summary">{manualSend.schedule_count} jadwal akan dikirim dalam satu ringkasan ke {manualSend.recipient_count} nomor WhatsApp unik.</p>
                        <button type="button" onClick={sendFilteredSchedules} disabled={manualSend.recipient_count === 0}>Kirim ringkasan WhatsApp</button>
                        {manualSend.recipient_count === 0 && <p className="schedule-manual-send-note">Tambahkan nomor WhatsApp pada jadwal untuk mengirim ringkasan.</p>}
                    </section>
                )}
                {schedules.data.length === 0 ? (
                    <section className="schedule-preview-empty">
                        <h2>{filters.filter ? 'Tidak ada jadwal pada due date tersebut' : 'Belum ada jadwal'}</h2>
                        <p>{filters.filter ? 'Ubah atau reset filter untuk melihat jadwal lain.' : 'Buat jadwal pertama agar reminder bulanan dapat dikirim otomatis.'}</p>
                    </section>
                ) : (
                    <ul className="schedule-preview-list">
                        {schedules.data.map((schedule) => (
                            <li key={schedule.id} className="schedule-card">
                                <div className="schedule-card-product">
                                    <p>Produk atau layanan</p>
                                    <h2>{schedule.title}</h2>
                                </div>
                                <dl className="schedule-card-dates">
                                    <div>
                                        <dt>Due date</dt>
                                        <dd><time dateTime={schedule.next_due_at}>{formatter.format(new Date(schedule.next_due_at))}</time></dd>
                                    </div>
                                    <div>
                                        <dt>Reminder</dt>
                                        <dd><time dateTime={schedule.next_reminder_at}>{formatter.format(new Date(schedule.next_reminder_at))}</time></dd>
                                    </div>
                                </dl>
                                <div className="schedule-preview-actions">
                                    <Link className="schedule-list-action schedule-list-action-edit" href={route('schedules.history', schedule.id)}>Riwayat</Link>
                                    <Link className="schedule-list-action schedule-list-action-edit" href={route('schedules.edit', schedule.id)}>Ubah</Link>
                                    <button className="schedule-list-action schedule-list-action-delete" type="button" onClick={() => deleteSchedule(schedule)}>Hapus</button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
                {schedules.pagination.last_page > 1 && (
                    <nav className="schedule-history-pagination" aria-label="Halaman jadwal">
                        <button type="button" onClick={() => visitSchedules(schedules.pagination.current_page - 1)} disabled={schedules.pagination.current_page === 1}>Sebelumnya</button>
                        {pages.map((page) => <button type="button" key={page} className={page === schedules.pagination.current_page ? 'is-current' : undefined} aria-current={page === schedules.pagination.current_page ? 'page' : undefined} onClick={() => visitSchedules(page)}>{page}</button>)}
                        <button type="button" onClick={() => visitSchedules(schedules.pagination.current_page + 1)} disabled={schedules.pagination.current_page === schedules.pagination.last_page}>Berikutnya</button>
                    </nav>
                )}
                <Link className="schedule-add-fab" href={route('schedules.create')} aria-label="Buat jadwal">
                    <span aria-hidden="true">+</span>
                </Link>
            </section>
        </AuthenticatedLayout>
    );
}
