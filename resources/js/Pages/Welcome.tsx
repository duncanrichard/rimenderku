import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

type WelcomeProps = { auth: { user: unknown } };

const ArrowUpRight = () => <span aria-hidden="true">↗</span>;

export default function Welcome({ auth }: WelcomeProps) {
    const [menuOpen, setMenuOpen] = useState(false);

    return (
        <>
            <Head title="Ruang Kerja" />
            <div className="site-shell">
                <header className="site-header">
                    <a className="brand" href="#beranda" aria-label="Ruang Kerja — beranda">
                        <span className="brand-mark" aria-hidden="true">R</span><span>ruang kerja</span>
                    </a>
                    <button className="menu-toggle" type="button" aria-expanded={menuOpen} aria-controls="site-nav" onClick={() => setMenuOpen(!menuOpen)}>
                        {menuOpen ? 'Tutup' : 'Menu'}
                    </button>
                    <nav className={menuOpen ? 'site-nav is-open' : 'site-nav'} id="site-nav" aria-label="Navigasi utama">
                        <a href="#cara-kerja" onClick={() => setMenuOpen(false)}>Cara kerja</a>
                        <a href="#fitur" onClick={() => setMenuOpen(false)}>Fitur</a>
                        <a href="#cerita" onClick={() => setMenuOpen(false)}>Cerita</a>
                        <Link className="nav-action" href={route(auth.user ? 'dashboard' : 'login')}>
                            Masuk <ArrowUpRight />
                        </Link>
                    </nav>
                </header>

                <main id="beranda">
                    <section className="hero" aria-labelledby="hero-title">
                        <div className="hero-copy">
                            <p className="eyebrow">Ruang untuk kerja yang berarti</p>
                            <h1 id="hero-title">Buat hari kerja terasa <em>lebih lapang.</em></h1>
                            <p className="hero-description">Satu ruang tenang untuk menyusun prioritas, menjaga percakapan tetap jelas, dan menyelesaikan pekerjaan bersama.</p>
                            <div className="hero-actions">
                                <Link className="button button-primary" href={auth.user ? route('dashboard') : route('register')}>Mulai ruang Anda <ArrowUpRight /></Link>
                                <a className="text-link" href="#cara-kerja">Lihat cara kerjanya <span aria-hidden="true">↓</span></a>
                            </div>
                        </div>
                        <div className="hero-art" aria-label="Ilustrasi papan prioritas" role="img">
                            <div className="sun-disc" /><div className="paper-stack paper-back" /><div className="paper-stack paper-mid" />
                            <article className="priority-card">
                                <div className="priority-card-top"><span>Hari ini</span><span>03</span></div>
                                <div className="priority-line priority-line-long" /><div className="priority-line priority-line-short" />
                                <div className="priority-items"><span><i className="dot dot-coral" />Rencanakan</span><span><i className="dot dot-blue" />Selaraskan</span><span><i className="dot dot-green" />Selesaikan</span></div>
                                <div className="priority-card-bottom"><span>Prioritas, bukan kebisingan.</span><b>→</b></div>
                            </article>
                            <div className="scribble">Beri ruang<br />untuk fokus</div>
                        </div>
                    </section>

                    <section className="intro-grid" id="cara-kerja" aria-labelledby="intro-title">
                        <p className="section-number">01 / Pendekatan</p>
                        <div><h2 id="intro-title">Pekerjaan yang baik dimulai dari kejernihan.</h2><p>Kami percaya alat kerja seharusnya membantu tim menentukan langkah berikutnya, bukan menambah tab dan notifikasi. Ruang Kerja menyatukan yang penting dalam satu alur yang mudah dipahami.</p></div>
                        <a className="circle-link" href="#fitur" aria-label="Jelajahi fitur">↘</a>
                    </section>

                    <section className="method-section" aria-label="Tiga tahap kerja">
                        <article className="method-card method-plan"><p>01</p><h3>Mulai dari<br /><em>yang penting.</em></h3><div className="method-visual plan-visual" aria-hidden="true"><span /><span /><span /></div><p className="method-text">Jadikan arah kerja terlihat sebelum hari dimulai.</p></article>
                        <article className="method-card method-share"><p>02</p><h3>Bagikan<br /><em>dengan jelas.</em></h3><div className="method-visual share-visual" aria-hidden="true"><i /><i /><i /><b /></div><p className="method-text">Konteks yang tepat, untuk orang yang tepat.</p></article>
                        <article className="method-card method-finish"><p>03</p><h3>Tutup dengan<br /><em>tuntas.</em></h3><div className="method-visual finish-visual" aria-hidden="true"><span>✓</span></div><p className="method-text">Rayakan progres tanpa mengejar status terus-menerus.</p></article>
                    </section>

                    <section className="features" id="fitur" aria-labelledby="features-title">
                        <div className="features-heading"><p className="eyebrow">Dibuat untuk ritme tim</p><h2 id="features-title">Hal yang perlu hadir, tanpa mengambil alih hari Anda.</h2></div>
                        <div className="feature-list">
                            <article><span>01</span><div><h3>Prioritas bersama</h3><p>Satukan fokus tim dalam daftar yang ringkas dan selalu dapat ditindaklanjuti.</p></div><b>↘</b></article>
                            <article><span>02</span><div><h3>Ruang percakapan</h3><p>Simpan keputusan dekat dengan pekerjaan yang sedang dikerjakan.</p></div><b>↘</b></article>
                            <article><span>03</span><div><h3>Progres yang terasa</h3><p>Lihat gerak pekerjaan tanpa mengubahnya menjadi sekadar angka.</p></div><b>↘</b></article>
                        </div>
                    </section>

                    <section className="quote-section" id="cerita" aria-labelledby="quote-title">
                        <div className="quote-mark" aria-hidden="true">“</div>
                        <div><p className="eyebrow">Ritme yang lebih manusiawi</p><h2 id="quote-title">Tidak semua yang penting harus terasa mendesak.</h2><p className="quote-copy">Bangun kebiasaan kerja yang menjaga ruang untuk berpikir, berkolaborasi, dan pulang dengan kepala yang lebih ringan.</p><Link className="button button-dark" href={auth.user ? route('dashboard') : route('register')}>Buat ruang pertama Anda <ArrowUpRight /></Link></div>
                    </section>
                </main>

                <footer className="site-footer"><a className="brand" href="#beranda"><span className="brand-mark" aria-hidden="true">R</span><span>ruang kerja</span></a><p>Untuk tim yang ingin bekerja dengan lebih jernih.</p><a href="#beranda">Kembali ke atas ↑</a></footer>
            </div>
        </>
    );
}
