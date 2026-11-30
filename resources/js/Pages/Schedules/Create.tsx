import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import ScheduleForm from './ScheduleForm';
import { Head, useForm } from '@inertiajs/react';

export default function Create() {
    const form = useForm({ title: '', scheduled_for: '', reminder_minutes: 4320, whatsapp_numbers: [] as string[] });

    return <AuthenticatedLayout><Head title="Buat jadwal" /><section className="rimender-page rimender-form-page schedule-preview" aria-labelledby="create-title"><header className="schedule-preview-heading"><h1 id="create-title">Buat jadwal</h1><p>Atur jatuh tempo bulanan dan waktu pengingat.</p></header><ScheduleForm data={form.data} errors={form.errors} processing={form.processing} submitLabel="Simpan jadwal" onChange={form.setData} onSubmit={(event) => { event.preventDefault(); form.post(route('schedules.store')); }} /></section></AuthenticatedLayout>;
}
