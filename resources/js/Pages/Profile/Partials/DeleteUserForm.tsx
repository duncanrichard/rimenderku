import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import Modal from '@/Components/Modal';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { useForm } from '@inertiajs/react';
import { FormEventHandler, useRef, useState } from 'react';

export default function DeleteUserForm({
    className = '',
}: {
    className?: string;
}) {
    const [confirmingUserDeletion, setConfirmingUserDeletion] = useState(false);
    const passwordInput = useRef<HTMLInputElement>(null);

    const {
        data,
        setData,
        delete: destroy,
        processing,
        reset,
        errors,
        clearErrors,
    } = useForm({
        password: '',
    });

    const confirmUserDeletion = () => {
        setConfirmingUserDeletion(true);
    };

    const deleteUser: FormEventHandler = (e) => {
        e.preventDefault();

        destroy(route('profile.destroy'), {
            preserveScroll: true,
            onSuccess: () => closeModal(),
            onError: () => passwordInput.current?.focus(),
            onFinish: () => reset(),
        });
    };

    const closeModal = () => {
        setConfirmingUserDeletion(false);

        clearErrors();
        reset();
    };

    return (
        <section className={className}>
            <header>
                <h2>Hapus akun</h2>

                <p>Menghapus akun akan menghapus seluruh jadwal, catatan, dan data terkait secara permanen.</p>
            </header>

            <DangerButton className="profile-danger-button" onClick={confirmUserDeletion}>
                Hapus akun
            </DangerButton>

            <Modal show={confirmingUserDeletion} onClose={closeModal}>
                <form onSubmit={deleteUser} className="profile-delete-modal">
                    <h2>Hapus akun secara permanen?</h2>

                    <p>Masukkan kata sandi untuk mengonfirmasi. Tindakan ini tidak dapat dibatalkan.</p>

                    <div className="profile-delete-password">
                        <InputLabel
                            htmlFor="password"
                            value="Kata sandi"
                            className="profile-label"
                        />

                        <TextInput
                            id="password"
                            type="password"
                            name="password"
                            ref={passwordInput}
                            value={data.password}
                            onChange={(e) =>
                                setData('password', e.target.value)
                            }
                            className="profile-input"
                            isFocused
                            placeholder="Kata sandi"
                        />

                        <InputError
                            message={errors.password}
                            className="profile-error"
                        />
                    </div>

                    <div className="profile-delete-actions">
                        <SecondaryButton className="profile-cancel-button" onClick={closeModal}>
                            Batal
                        </SecondaryButton>

                        <DangerButton className="profile-danger-button" disabled={processing}>
                            Hapus akun
                        </DangerButton>
                    </div>
                </form>
            </Modal>
        </section>
    );
}
