import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { FormEventHandler } from 'react';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        post(route('register'), { onFinish: () => reset('password', 'password_confirmation') });
    };

    return (
        <GuestLayout>
            <Head title="Buat akun" />
            <div className="auth-heading">
                <p className="eyebrow">Mulai dari ruang Anda</p>
                <h2>Buat akun baru.</h2>
                <p>Lengkapi data berikut untuk menyiapkan ruang kerja Anda.</p>
            </div>
            <form className="auth-form auth-form-register" onSubmit={submit}>
                <div className="auth-field">
                    <InputLabel className="auth-label" htmlFor="name" value="Nama lengkap" />
                    <TextInput id="name" name="name" value={data.name} className="auth-input" autoComplete="name" isFocused={true} onChange={(event) => setData('name', event.target.value)} required />
                    <InputError message={errors.name} className="auth-error" />
                </div>
                <div className="auth-field">
                    <InputLabel className="auth-label" htmlFor="email" value="Alamat email" />
                    <TextInput id="email" type="email" name="email" value={data.email} className="auth-input" autoComplete="username" onChange={(event) => setData('email', event.target.value)} required />
                    <InputError message={errors.email} className="auth-error" />
                </div>
                <div className="auth-field">
                    <InputLabel className="auth-label" htmlFor="password" value="Kata sandi" />
                    <TextInput id="password" type="password" name="password" value={data.password} className="auth-input" autoComplete="new-password" onChange={(event) => setData('password', event.target.value)} required />
                    <InputError message={errors.password} className="auth-error" />
                </div>
                <div className="auth-field">
                    <InputLabel className="auth-label" htmlFor="password_confirmation" value="Konfirmasi kata sandi" />
                    <TextInput id="password_confirmation" type="password" name="password_confirmation" value={data.password_confirmation} className="auth-input" autoComplete="new-password" onChange={(event) => setData('password_confirmation', event.target.value)} required />
                    <InputError message={errors.password_confirmation} className="auth-error" />
                </div>
                <PrimaryButton className="auth-submit" disabled={processing}>{processing ? 'Menyiapkan akun…' : 'Buat ruang kerja'}</PrimaryButton>
            </form>
            <p className="auth-register">Sudah punya akun? <Link href={route('login')}>Masuk sekarang</Link></p>
        </GuestLayout>
    );
}
