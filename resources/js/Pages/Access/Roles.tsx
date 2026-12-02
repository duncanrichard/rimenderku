import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

type Permission = { id: string; label: string };
type Role = { id: string; name: string; permission_ids: string[]; is_super_admin: boolean };

function RolePermissionsForm({ role, permissions }: { role: Role; permissions: Permission[] }) {
    const form = useForm({ permissions: role.permission_ids });

    function togglePermission(permissionId: string): void {
        form.setData('permissions', form.data.permissions.includes(permissionId)
            ? form.data.permissions.filter((id) => id !== permissionId)
            : [...form.data.permissions, permissionId]);
    }

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        form.put(route('access.roles.permissions.update', role.id), { preserveScroll: true });
    }

    return <article className="access-role-card">
        <header><div><h2>{role.name}</h2><p>{role.is_super_admin ? 'Akses penuh selalu aktif untuk Super Admin.' : 'Pilih izin yang berlaku untuk role ini.'}</p></div>{role.is_super_admin && <span>Semua akses</span>}</header>
        <form onSubmit={submit}>
            <fieldset disabled={role.is_super_admin || form.processing}>
                <legend className="sr-only">Permission untuk {role.name}</legend>
                <div className="access-permission-grid">
                    {permissions.map((permission) => <label key={permission.id}><input type="checkbox" checked={role.is_super_admin || form.data.permissions.includes(permission.id)} onChange={() => togglePermission(permission.id)} />{permission.label}</label>)}
                </div>
            </fieldset>
            {!role.is_super_admin && <button type="submit" disabled={form.processing}>Simpan permission</button>}
        </form>
    </article>;
}

export default function Roles({ permissions, roles, status }: { permissions: Permission[]; roles: Role[]; status?: string }) {
    const form = useForm({ name: '' });

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        form.post(route('access.roles.store'), { preserveScroll: true, onSuccess: () => form.reset() });
    }

    return <AuthenticatedLayout><Head title="Hak Akses" /><section className="access-roles-page" aria-labelledby="access-roles-title"><header className="access-roles-header"><p className="rimender-kicker">Pengaturan workspace</p><h1 id="access-roles-title">Hak akses</h1><p>Atur izin yang dimiliki setiap role di Rimender.</p></header>{status && <p className="rimender-status" role="status">{status}</p>}<form className="access-role-create" onSubmit={submit}><label htmlFor="role-name">Role baru<input id="role-name" value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} /></label><button type="submit" disabled={form.processing}>Buat role</button>{form.errors.name && <p role="alert">{form.errors.name}</p>}</form><div className="access-role-list">{roles.map((role) => <RolePermissionsForm key={role.id} role={role} permissions={permissions} />)}</div></section></AuthenticatedLayout>;
}
