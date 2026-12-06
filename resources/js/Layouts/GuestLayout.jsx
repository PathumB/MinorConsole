import { Brand } from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';
import { Lock, ScrollText, ShieldCheck } from 'lucide-react';

const points = [
    { icon: ShieldCheck, text: 'Two-factor authentication on every account' },
    { icon: ScrollText, text: 'Every pool change written to an audit log' },
    { icon: Lock, text: 'Only you can change your own miners' },
];

export default function GuestLayout({ children }) {
    return (
        <div className="grid min-h-screen lg:grid-cols-2">
            <aside className="relative hidden overflow-hidden bg-navy p-12 text-white lg:flex lg:flex-col lg:justify-between">
                <div className="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-brand/30 blur-3xl" />
                <div className="pointer-events-none absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-brand-bright/10 blur-3xl" />
                <Link href="/" className="relative"><Brand light /></Link>

                <div className="relative max-w-md">
                    <h1 className="text-4xl font-bold leading-tight tracking-tight">Control your miners, securely.</h1>
                    <p className="mt-4 text-lg text-white/70">One dashboard for your hosted ASIC miners, built with security first.</p>
                    <ul className="mt-8 space-y-4">
                        {points.map(({ icon: Icon, text }) => (
                            <li key={text} className="flex items-center gap-3 text-white/85">
                                <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-white/10"><Icon className="h-5 w-5 text-brand-bright" aria-hidden="true" /></span>
                                {text}
                            </li>
                        ))}
                    </ul>
                </div>

                <p className="relative text-sm text-white/50">Assessment project, demo data only.</p>
            </aside>

            <main className="flex flex-col justify-center bg-soft px-5 py-10 sm:px-10">
                <Link href="/" className="mb-8 self-center lg:hidden"><Brand /></Link>
                <div className="mx-auto w-full max-w-md rounded-2xl border border-line bg-white p-6 shadow-card sm:p-8">
                    {children}
                </div>
            </main>
        </div>
    );
}
