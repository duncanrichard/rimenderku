import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import ScheduleForm from './ScheduleForm';
import { Head, useForm } from '@inertiajs/react';

type Schedule = { id: string; title: string; scheduled_for: string; reminder_minutes: number; whatsapp_numbers: string[] };

export default function Edit({ schedule }: { schedule: Schedule }) {
    const form = useForm({ title: schedule.title, scheduled_for: schedule.scheduled_for, reminder_minutes: schedule.reminder_minutes, whatsapp_numbers: schedule.whatsapp_numbers });

    return <AuthenticatedLayout><Head title="Ubah jadwal" /><section className="rimender-page rimender-form-page schedule-preview" aria-labelledby="edit-title"><header className="schedule-preview-heading"><h1 id="edit-title">Ubah jadwal</h1><p>Perubahan berlaku untuk pengingat bulan berikutnya.</p></header><ScheduleForm data={form.data} errors={form.errors} processing={form.processing} submitLabel="Simpan perubahan" onChange={form.setData} onSubmit={(event) => { event.preventDefault(); form.put(route('schedules.update', schedule.id)); }} /></section></AuthenticatedLayout>;
}
