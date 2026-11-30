import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { PageProps } from '@/types';
import { Head } from '@inertiajs/react';
import DeleteUserForm from './Partials/DeleteUserForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({
    mustVerifyEmail,
    status,
}: PageProps<{ mustVerifyEmail: boolean; status?: string }>) {
    return (
        <AuthenticatedLayout>
            <Head title="Profil" />

            <section className="profile-page" aria-labelledby="profile-title">
                <header className="profile-page-header">
                    <h1 id="profile-title">Profil</h1>
                    <p>Kelola informasi akun dan keamanan Anda.</p>
                </header>
                <div className="profile-sections">
                    <div className="profile-section">
                        <UpdateProfileInformationForm
                            mustVerifyEmail={mustVerifyEmail}
                            status={status}
                            className="profile-form"
                        />
                    </div>

                    <div className="profile-section">
                        <UpdatePasswordForm className="profile-form" />
                    </div>

                    <div className="profile-section profile-section-danger">
                        <DeleteUserForm className="profile-form" />
                    </div>
                </div>
            </section>
        </AuthenticatedLayout>
    );
}
