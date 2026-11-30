import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

type HistoryItem = {
    due_at: string;
    reminder_at: string;
    status: 'sent' | 'failed' | 'pending';
    payment_status: 'paid' | 'late' | 'unpaid';
    paid_at: string | null;
};

type History = {
    data: HistoryItem[];
    pagination: { current_page: number; last_page: number; total: number };
};

const formatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', year: '2-digit', timeZone: 'Asia/Jakarta' });

const paymentStatusLabels: Record<HistoryItem['payment_status'], string> = {
    paid: 'Lunas',
    late: 'Pembayaran telat',
    unpaid: 'Belum dibayar',
};

export default function History({ schedule, history }: { schedule: { id: string; title: string }; history: History }) {
    const paidAtFormatter = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', year: '2-digit', hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta' });
    const pages = Array.from({ length: history.pagination.last_page }, (_, index) => index + 1);

    function visitPage(page: number): void {
        router.get(route('schedules.history', schedule.id), { page }, { preserveScroll: true, preserveState: true });
    }

    return (
        <AuthenticatedLayout>
            <Head title={`Riwayat ${schedule.title}`} />
            <section className="rimender-page" aria-labelledby="schedule-history-title">
                <header className="rimender-page-header">
                    <div>
                        <p className="rimender-kicker">Riwayat jadwal</p>
                        <h1 id="schedule-history-title">{schedule.title}</h1>
                        <p>Lihat jatuh tempo dan tandai pembayaran lunas sebelum atau sesudah tenggat.</p>
                    </div>
                    <Link className="rimender-primary-action" href={route('schedules.index')}>Kembali ke jadwal</Link>
                </header>
                {history.data.length === 0 ? (
                    <section className="rimender-placeholder" aria-labelledby="history-empty-title">
                        <h2 id="history-empty-title">Belum ada jatuh tempo</h2>
                        <p>Jatuh tempo berikutnya akan muncul di sini.</p>
                    </section>
                ) : (
                    <div className="rimender-table-wrap schedule-history-table-wrap">
                        <table className="rimender-table schedule-history-table">
                            <thead>
                                <tr><th scope="col">Aksi</th><th scope="col">Jatuh tempo</th><th scope="col">Pengingat</th><th scope="col">Pembayaran</th></tr>
                            </thead>
                            <tbody>
                                {history.data.map((item) => (
                                    <tr key={item.due_at}>
                                        <td data-label="Aksi" className="schedule-history-action">
                                            {item.payment_status === 'paid' ? '—' : <Link className="schedule-mark-paid" href={route('schedules.payments.store', schedule.id)} method="post" data={{ occurrence_at: item.due_at }} as="button">Tandai lunas</Link>}
                                        </td>
                                        <td data-label="Jatuh tempo"><time dateTime={item.due_at}>{formatter.format(new Date(item.due_at))}</time></td>
                                        <td data-label="Pengingat"><time dateTime={item.reminder_at}>{formatter.format(new Date(item.reminder_at))}</time></td>
                                        <td data-label="Pembayaran">
                                            <span className={`schedule-payment-status is-${item.payment_status}`}>{paymentStatusLabels[item.payment_status]}</span>
                                            {item.paid_at && <time className="schedule-payment-date" dateTime={item.paid_at}>Dibayar {paidAtFormatter.format(new Date(item.paid_at))} WIB</time>}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
                {history.pagination.last_page > 1 && (
                    <nav className="schedule-history-pagination" aria-label="Halaman riwayat pembayaran">
                        <button type="button" onClick={() => visitPage(history.pagination.current_page - 1)} disabled={history.pagination.current_page === 1}>Sebelumnya</button>
                        {pages.map((page) => <button type="button" key={page} className={page === history.pagination.current_page ? 'is-current' : undefined} aria-current={page === history.pagination.current_page ? 'page' : undefined} onClick={() => visitPage(page)}>{page}</button>)}
                        <button type="button" onClick={() => visitPage(history.pagination.current_page + 1)} disabled={history.pagination.current_page === history.pagination.last_page}>Berikutnya</button>
                    </nav>
                )}
            </section>
        </AuthenticatedLayout>
    );
}
