import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function Login({ status }: { status?: string }) {
    const { data, setData, post, processing, errors, reset } = useForm({ email: '', password: '' });
    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post(route('login'), { onFinish: () => reset('password') });
    };

    return (
        <GuestLayout>
            <Head title="Masuk" />
            <div className="auth-heading">
                <p className="eyebrow">Selamat datang kembali</p>
                <h2>Masuk ke ruang Anda.</h2>
                <p>Gunakan email dan kata sandi untuk melanjutkan pekerjaan.</p>
            </div>
            {status && <div className="auth-status" role="status">{status}</div>}
            <form className="auth-form" onSubmit={submit}>
                <div className="auth-field">
                    <InputLabel className="auth-label" htmlFor="email" value="Alamat email" />
                    <TextInput id="email" type="email" name="email" value={data.email} className="auth-input" autoComplete="username" isFocused={true} onChange={(event) => setData('email', event.target.value)} />
                    <InputError message={errors.email} className="auth-error" />
                </div>
                <div className="auth-field">
                    <InputLabel className="auth-label" htmlFor="password" value="Kata sandi" />
                    <TextInput id="password" type="password" name="password" value={data.password} className="auth-input" autoComplete="current-password" onChange={(event) => setData('password', event.target.value)} />
                    <InputError message={errors.password} className="auth-error" />
                </div>
                <PrimaryButton className="auth-submit" disabled={processing}>{processing ? 'Memproses…' : 'Masuk ke ruang kerja'}</PrimaryButton>
            </form>
        </GuestLayout>
    );
}
