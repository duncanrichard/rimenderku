import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function WorkspacePlaceholder({ title, description }: { title: string; description: string }) {
    return <AuthenticatedLayout><Head title={title} /><section className="rimender-page rimender-placeholder" aria-labelledby="placeholder-title"><p className="rimender-kicker">Rimender</p><h1 id="placeholder-title">{title}</h1><p>{description}</p></section></AuthenticatedLayout>;
}
