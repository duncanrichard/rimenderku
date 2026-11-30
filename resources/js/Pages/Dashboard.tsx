import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head, Link } from '@inertiajs/react';

type Schedule = { id: number; title: string; scheduled_for: string };

export default function Dashboard({ auth, schedules }: PageProps<{ schedules: Schedule[] }>) {
    const firstName = auth.user.name.split(/\s+/)[0];
    return <AuthenticatedLayout><Head title="Beranda" /><section className="rimender-page" aria-labelledby="dashboard-title"><header className="rimender-page-intro"><p className="rimender-kicker">Ruang kerja pribadi</p><h1 id="dashboard-title">Halo, {firstName}. Fokus pada yang perlu diingat.</h1><p>Atur pengingat Anda dari satu tempat, dengan waktu yang tersimpan aman di akun ini.</p><Link className="rimender-primary-action" href={route('schedules.create')}>Buat jadwal</Link></header><section className="rimender-panel" aria-labelledby="upcoming-title"><div className="rimender-section-heading"><div><p className="rimender-kicker">Berikutnya</p><h2 id="upcoming-title">Jadwal mendatang</h2></div><Link href={route('schedules.index')}>Lihat semua</Link></div>{schedules.length === 0 ? <p className="rimender-empty">Belum ada jadwal. Buat pengingat pertama agar kegiatan penting tidak terlewat.</p> : <div className="rimender-upcoming-list">{schedules.map((schedule) => <article key={schedule.id}><time dateTime={schedule.scheduled_for}>{new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: '2-digit', year: '2-digit', timeZone: 'Asia/Jakarta' }).format(new Date(schedule.scheduled_for))}</time><h3>{schedule.title}</h3><Link href={route('schedules.edit', schedule.id)}>Ubah</Link></article>)}</div>}</section></section></AuthenticatedLayout>;
}
