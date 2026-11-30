import { router } from '@inertiajs/react';
import { useCallback, useEffect, useState } from 'react';

type Notification = {
    id: string;
    title: string;
    message: string;
    url: string;
};

type NotificationSummary = {
    total_count: number;
    notifications: Notification[];
};

function csrfToken(): string {
    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

export default function NotificationBell({ compact = false }: { compact?: boolean }) {
    const [isOpen, setIsOpen] = useState(false);
    const [summary, setSummary] = useState<NotificationSummary>({ total_count: 0, notifications: [] });

    const loadNotifications = useCallback(async () => {
        try {
            const response = await fetch(route('notifications.summary'), {
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });

            if (response.ok) {
                setSummary(await response.json() as NotificationSummary);
            }
        } catch {}
    }, []);

    useEffect(() => {
        void loadNotifications();
        const interval = window.setInterval(() => void loadNotifications(), 30_000);

        return () => window.clearInterval(interval);
    }, [loadNotifications]);

    async function openNotification(notification: Notification): Promise<void> {
        await fetch(route('notifications.mark-read'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
            },
            body: JSON.stringify({ id: notification.id }),
        });

        router.visit(notification.url);
    }

    const buttonClassName = compact ? 'rimender-notification-button is-compact' : 'rimender-notification-button';

    return (
        <div className="rimender-notification-wrap">
            <button
                type="button"
                className={buttonClassName}
                aria-expanded={isOpen}
                aria-haspopup="dialog"
                aria-label={summary.total_count > 0 ? `${summary.total_count} notifikasi belum dibaca` : 'Notifikasi'}
                onClick={() => setIsOpen((value) => !value)}
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                    <path d="M10 21h4" />
                </svg>
                {!compact && <span>Notifikasi</span>}
                {summary.total_count > 0 && <span className="rimender-notification-count">{summary.total_count > 99 ? '99+' : summary.total_count}</span>}
            </button>
            {isOpen && (
                <section className="rimender-notification-menu" aria-label="Notifikasi belum dibaca">
                    <div className="rimender-notification-menu-heading">
                        <div>
                            <p>Rimender</p>
                            <strong>Notifikasi</strong>
                        </div>
                        {summary.total_count > 0 && <span className="rimender-notification-new-count">{summary.total_count} baru</span>}
                    </div>
                    {summary.notifications.length === 0 ? (
                        <p className="rimender-notification-empty">Belum ada pengingat baru.</p>
                    ) : (
                        <div className="rimender-notification-list">
                            {summary.notifications.map((notification) => (
                                <button type="button" key={notification.id} onClick={() => void openNotification(notification)}>
                                    <span className="rimender-notification-item-mark" aria-hidden="true" />
                                    <span className="rimender-notification-item-copy">
                                        <strong>{notification.title}</strong>
                                        <span>{notification.message}</span>
                                    </span>
                                    <span className="rimender-notification-item-arrow" aria-hidden="true">→</span>
                                </button>
                            ))}
                        </div>
                    )}
                </section>
            )}
        </div>
    );
}
