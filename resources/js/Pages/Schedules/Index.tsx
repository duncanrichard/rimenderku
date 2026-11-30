import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

type Schedule = { id: string; title: string; scheduled_for: string; reminder_minutes: number; next_due_at: string; next_reminder_at: string };

const formatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', year: '2-digit', timeZone: 'Asia/Jakarta' });

export default function Index({ schedules, status }: { schedules: Schedule[]; status?: string }) {
    const deleteSchedule = (schedule: Schedule) => { if (window.confirm(`Hapus jadwal "${schedule.title}"?`)) router.delete(route('schedules.destroy', schedule.id)); };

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
                {schedules.length === 0 ? (
                    <section className="schedule-preview-empty">
                        <h2>Belum ada jadwal</h2>
                        <p>Buat jadwal pertama agar reminder bulanan dapat dikirim otomatis.</p>
                    </section>
                ) : (
                    <ul className="schedule-preview-list">
                        {schedules.map((schedule) => (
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
                <Link className="schedule-add-fab" href={route('schedules.create')} aria-label="Buat jadwal">
                    <span aria-hidden="true">+</span>
                </Link>
            </section>
        </AuthenticatedLayout>
    );
}
