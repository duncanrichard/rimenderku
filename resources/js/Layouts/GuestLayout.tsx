import { Link } from '@inertiajs/react';
import { PropsWithChildren } from 'react';

export default function Guest({ children }: PropsWithChildren) {
    return (
        <main className="auth-shell">
            <section className="auth-aside" aria-label="Tentang Ruang Kerja">
                <Link className="brand auth-brand" href="/">
                    <span className="brand-mark" aria-hidden="true">R</span>
                    <span>ruang kerja</span>
                </Link>
                <div className="auth-aside-copy">
                    <p className="eyebrow">Ruang yang lebih jernih</p>
                    <h1>Bekerja dengan <em>lebih tenang.</em></h1>
                    <p>Simpan fokus pada hal yang perlu diselesaikan, dengan konteks yang tetap dekat.</p>
                </div>
                <div className="auth-aside-art" aria-hidden="true"><span /><span /><span>✓</span></div>
                <p className="auth-aside-foot">Prioritas, bukan kebisingan.</p>
            </section>
            <section className="auth-main">
                <div className="auth-background-words" aria-hidden="true">
                    <span className="auth-word word-focus">fokus</span>
                    <span className="auth-word word-ideas">ide</span>
                    <span className="auth-word word-share">arah</span>
                    <span className="auth-word word-plan">rapi</span>
                    <span className="auth-word word-move">maju</span>
                    <span className="auth-word word-finish">jadi</span>
                    <span className="auth-word word-together">siap</span>
                </div>
                <Link className="brand auth-mobile-brand" href="/">
                    <span className="brand-mark" aria-hidden="true">R</span>
                    <span>ruang kerja</span>
                </Link>
                <div className="auth-content">{children}</div>
            </section>
        </main>
    );
}
