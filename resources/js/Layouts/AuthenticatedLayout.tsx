import { Link, router, usePage } from '@inertiajs/react';
import { PropsWithChildren, ReactNode, useState } from 'react';

import NotificationBell from '@/Components/NotificationBell';

const navigation = [
    { label: 'Beranda', route: 'dashboard' },
    { label: 'Jadwal', route: 'schedules.index' },
    { label: 'Catatan', route: 'notes.index' },
];

export default function AuthenticatedLayout({ children, header }: PropsWithChildren<{ header?: ReactNode }>) {
    const { auth } = usePage().props;
    const [isMenuOpen, setIsMenuOpen] = useState(false);
    const closeMenu = () => setIsMenuOpen(false);

    function logout() {
        router.post(route('logout'));
    }

    return (
        <div className="rimender-shell">
            <aside id="workspace-menu" className={isMenuOpen ? 'rimender-sidebar is-open' : 'rimender-sidebar'} aria-label="Navigasi workspace">
                <div className="rimender-sidebar-top">
                    <Link className="rimender-brand" href={route('dashboard')} onClick={closeMenu}><span aria-hidden="true">R</span> Rimender</Link>
                </div>
                <nav className="rimender-nav" aria-label="Menu utama">
                    {navigation.map((item) => <Link className="rimender-nav-link" href={route(item.route)} key={item.route} aria-current={route().current(item.route) ? 'page' : undefined} onClick={closeMenu}>{item.label}</Link>)}
                    {auth.can_manage_access && <Link className="rimender-nav-link" href={route('access.roles.index')} aria-current={route().current('access.roles.*') ? 'page' : undefined} onClick={closeMenu}>Hak akses</Link>}
                </nav>
                <div className="rimender-sidebar-footer">
                    <Link className="rimender-nav-link" href={route('profile.edit')} aria-current={route().current('profile.*') ? 'page' : undefined} onClick={closeMenu}>Profil</Link>
                    <button className="rimender-logout" type="button" onClick={logout}>Keluar</button>
                </div>
            </aside>
            {isMenuOpen && <button className="rimender-menu-backdrop" type="button" aria-label="Tutup menu" onClick={closeMenu} />}
            <div className="rimender-content-shell">
                <div className="rimender-desktop-utility">
                    <NotificationBell compact />
                </div>
                <header className="rimender-mobile-header">
                    <Link className="rimender-brand" href={route('dashboard')}><span aria-hidden="true">R</span> Rimender</Link>
                    <div className="rimender-mobile-actions">
                        <NotificationBell compact />
                        <button type="button" className="rimender-menu-button" aria-expanded={isMenuOpen} aria-controls="workspace-menu" onClick={() => setIsMenuOpen((value) => !value)}>Menu</button>
                    </div>
                </header>
                <main id="workspace-content" className="rimender-main">{header}{children}</main>
            </div>
        </div>
    );
}
