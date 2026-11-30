import { FormEvent } from 'react';
import { Link } from '@inertiajs/react';

type Props = {
    data: { title: string; scheduled_for: string; reminder_minutes: number; whatsapp_numbers: string[] };
    errors: Record<string, string | undefined>;
    processing: boolean;
    disabled?: boolean;
    submitLabel: string;
    onChange: (field: 'title' | 'scheduled_for' | 'reminder_minutes' | 'whatsapp_numbers', value: string | number | string[]) => void;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
};

const reminderOptions = [
    { value: 4320, label: '3 hari sebelumnya' },
    { value: 10080, label: '7 hari sebelumnya' },
    { value: 17280, label: '12 hari sebelumnya' },
    { value: 43200, label: '1 bulan sebelumnya' },
];

export default function ScheduleForm({ data, errors, processing, disabled, submitLabel, onChange, onSubmit }: Props) {
    const whatsappNumbers = data.whatsapp_numbers.length === 0 ? [''] : data.whatsapp_numbers;

    function updateWhatsappNumber(index: number, value: string): void {
        const numbers = [...whatsappNumbers];
        numbers[index] = value;

        onChange('whatsapp_numbers', numbers);
    }

    function removeWhatsappNumber(index: number): void {
        onChange('whatsapp_numbers', whatsappNumbers.filter((_, numberIndex) => numberIndex !== index));
    }

    return (
        <form className="rimender-form schedule-preview-form" onSubmit={onSubmit}>
            <div>
                <label htmlFor="schedule-title">Nama jadwal</label>
                <input id="schedule-title" value={data.title} onChange={(event) => onChange('title', event.target.value)} placeholder="Contoh: Pembayaran server" maxLength={255} autoFocus required />
                {errors.title && <p className="rimender-field-error" role="alert">{errors.title}</p>}
            </div>
            <div>
                <label htmlFor="scheduled-for">Jatuh tempo pertama <span className="schedule-timezone">WIB</span></label>
                <input id="scheduled-for" type="datetime-local" value={data.scheduled_for} onChange={(event) => onChange('scheduled_for', event.target.value)} required />
                {errors.scheduled_for && <p className="rimender-field-error" role="alert">{errors.scheduled_for}</p>}
            </div>
            <div>
                <label htmlFor="reminder-minutes">Ingatkan sebelum jatuh tempo</label>
                <select id="reminder-minutes" value={data.reminder_minutes} onChange={(event) => onChange('reminder_minutes', Number(event.target.value))}>
                    {reminderOptions.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
                </select>
                {errors.reminder_minutes && <p className="rimender-field-error" role="alert">{errors.reminder_minutes}</p>}
            </div>
            <div>
                <label htmlFor="whatsapp-numbers">Nomor WhatsApp penerima</label>
                <div className="schedule-recipient-list">
                    {whatsappNumbers.map((number, index) => (
                        <div className="schedule-recipient-row" key={index}>
                            <input id={index === 0 ? 'whatsapp-numbers' : `whatsapp-number-${index}`} type="tel" value={number} onChange={(event) => updateWhatsappNumber(index, event.target.value)} placeholder="081234567890" inputMode="tel" autoComplete="tel" />
                            {whatsappNumbers.length > 1 && <button className="schedule-recipient-remove" type="button" onClick={() => removeWhatsappNumber(index)} aria-label={`Hapus nomor WhatsApp ${index + 1}`}>Hapus</button>}
                        </div>
                    ))}
                </div>
                {whatsappNumbers.length < 10 && <button className="schedule-recipient-add" type="button" onClick={() => onChange('whatsapp_numbers', [...whatsappNumbers, ''])}>+ Tambah nomor</button>}
                <p className="schedule-field-help">Opsional. Masukkan nomor WhatsApp Indonesia untuk menerima reminder.</p>
                {(errors.whatsapp_numbers ?? errors['whatsapp_numbers.0']) && <p className="rimender-field-error" role="alert">{errors.whatsapp_numbers ?? errors['whatsapp_numbers.0']}</p>}
            </div>
            <p className="schedule-form-note">Jadwal ini berulang setiap bulan sampai Anda menghapusnya.</p>
            <div className="schedule-preview-actions">
                <button className="rimender-primary-action" type="submit" disabled={processing || disabled}>{processing ? 'Menyimpan...' : submitLabel}</button>
                <Link className="schedule-cancel-action" href={route('schedules.index')}>Batal</Link>
            </div>
        </form>
    );
}
