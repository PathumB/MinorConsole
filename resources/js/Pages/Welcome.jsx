import { Brand } from '@/Components/ApplicationLogo';
import PrimaryButton from '@/Components/PrimaryButton';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, Fingerprint, ImageOff, ScrollText, ShieldCheck, Smartphone, Zap } from 'lucide-react';

const features = [
    { icon: ShieldCheck, title: 'Owner-only control', text: 'Policies make sure nobody can change a miner that is not theirs.' },
    { icon: Fingerprint, title: 'Real 2FA (TOTP)', text: 'Works with Google Authenticator, Authy and 1Password, with recovery codes.' },
    { icon: ScrollText, title: 'Full audit trail', text: 'Every pool change is logged with user, time, old value, new value and IP.' },
    { icon: ImageOff, title: 'Safe uploads', text: 'Images are re-encoded and stored outside the web root, so disguised PHP files cannot run.' },
    { icon: Zap, title: 'Rate limited', text: 'Sensitive actions are throttled and need password confirmation.' },
    { icon: Smartphone, title: 'Mobile ready', text: 'Responsive web app plus a token API for the mobile app.' },
];

export default function Welcome({ auth }) {
    return (
        <>
            <Head title="Welcome" />
            <div className="min-h-screen bg-soft">
                <section className="relative overflow-hidden bg-navy text-white">
                    <div className="pointer-events-none absolute -right-32 -top-32 h-[28rem] w-[28rem] rounded-full bg-brand/30 blur-3xl" />
                    <div className="pointer-events-none absolute -bottom-40 left-1/3 h-96 w-96 rounded-full bg-brand-bright/10 blur-3xl" />

                    <header className="relative mx-auto flex max-w-6xl items-center justify-between px-4 py-5 sm:px-6 lg:px-8">
                        <Brand light />
                        <nav className="flex items-center gap-2 text-sm font-semibold">
                            {auth.user ? (
                                <Link href={route('miners.index')} className="rounded-lg bg-white/10 px-4 py-2 hover:bg-white/20">Open console</Link>
                            ) : (
                                <>
                                    <Link href={route('login')} className="rounded-lg px-4 py-2 text-white/80 hover:text-white">Log in</Link>
                                    <Link href={route('register')} className="rounded-lg bg-brand px-4 py-2 hover:bg-brand-deep">Register</Link>
                                </>
                            )}
                        </nav>
                    </header>

                    <div className="relative mx-auto max-w-6xl px-4 pb-24 pt-14 sm:px-6 sm:pt-20 lg:px-8">
                        <p className="mb-4 inline-block rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-widest text-brand-bright">
                            ASIC miner management
                        </p>
                        <h1 className="max-w-3xl text-4xl font-bold leading-[1.1] tracking-tight sm:text-6xl">
                            Your miners. <span className="text-brand-bright">Your pool.</span> Nobody else&rsquo;s.
                        </h1>
                        <p className="mt-6 max-w-2xl text-lg text-white/70">
                            Add your machines, switch pools safely and keep a tamper-proof history of every change.
                        </p>
                        <div className="mt-8 flex flex-wrap gap-3">
                            <Link href={auth.user ? route('miners.index') : route('register')}>
                                <PrimaryButton className="px-6 py-3 text-base">
                                    {auth.user ? 'Open console' : 'Get started'} <ArrowRight className="h-5 w-5" aria-hidden="true" />
                                </PrimaryButton>
                            </Link>
                            {!auth.user && (
                                <Link href={route('login')} className="inline-flex items-center rounded-lg border border-white/20 px-6 py-3 text-base font-semibold text-white hover:bg-white/10">
                                    Log in
                                </Link>
                            )}
                        </div>
                    </div>
                </section>

                <section className="relative mx-auto -mt-10 max-w-6xl px-4 pb-16 sm:px-6 lg:px-8">
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {features.map(({ icon: Icon, title, text }) => (
                            <div key={title} className="rounded-2xl border border-line bg-white p-6 shadow-card">
                                <span className="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-brand-100 text-brand">
                                    <Icon className="h-6 w-6" aria-hidden="true" />
                                </span>
                                <h3 className="font-semibold text-ink">{title}</h3>
                                <p className="mt-1 text-sm text-mute">{text}</p>
                            </div>
                        ))}
                    </div>
                </section>

                <footer className="border-t border-line py-8 text-center text-sm text-mute">
                    Assessment project. Demo data only.
                </footer>
            </div>
        </>
    );
}
