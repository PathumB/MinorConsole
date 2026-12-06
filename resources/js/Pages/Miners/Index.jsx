import Card from '@/Components/Card';
import FlashStatus from '@/Components/FlashStatus';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import Stat from '@/Components/Stat';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ChevronRight, Cpu, Globe, Network, Plus, ShieldCheck } from 'lucide-react';

export default function Index({ miners, twoFactorEnabled }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '', ip_address: '', pool_url: 'stratum+tcp://', worker: '',
    });

    const submit = (e) => {
        e.preventDefault();
        post(route('miners.store'), { onSuccess: () => reset() });
    };

    const pools = new Set(miners.map((m) => m.pool_url)).size;

    const field = (id, label, placeholder, mono = false) => (
        <div>
            <InputLabel htmlFor={id} value={label} />
            <TextInput id={id} className={'block w-full ' + (mono ? 'font-mono text-sm' : '')} value={data[id]}
                placeholder={placeholder} onChange={(e) => setData(id, e.target.value)} />
            <InputError message={errors[id]} />
        </div>
    );

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-ink">My miners</h1>
                    <p className="text-sm text-mute">Manage your machines and the pools they mine on.</p>
                </div>
            }
        >
            <Head title="Miners" />

            <div className="space-y-6">
                <FlashStatus />

                <div className="grid grid-cols-3 gap-3 sm:gap-4">
                    <Stat icon={Cpu} label="Miners" value={miners.length} />
                    <Stat icon={Network} label="Pools in use" value={pools} />
                    <Stat icon={ShieldCheck} label="2FA" value={twoFactorEnabled ? 'Enabled' : 'Off'} tone={twoFactorEnabled ? 'green' : 'amber'} />
                </div>

                <Card title="Your miners" icon={Cpu}>
                    {miners.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-line py-10 text-center text-sm text-mute">
                            No miners yet. Add your first one below.
                        </div>
                    ) : (
                        <>
                            <div className="hidden overflow-x-auto md:block">
                                <table className="min-w-full text-sm">
                                    <thead>
                                        <tr className="border-b border-line text-left text-xs uppercase tracking-wide text-mute">
                                            <th className="pb-3 pr-4 font-medium">Name</th>
                                            <th className="pb-3 pr-4 font-medium">IP</th>
                                            <th className="pb-3 pr-4 font-medium">Pool</th>
                                            <th className="pb-3 pr-4 font-medium">Worker</th>
                                            <th />
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-line">
                                        {miners.map((m) => (
                                            <tr key={m.id} className="hover:bg-soft/60">
                                                <td className="py-3 pr-4 font-semibold text-ink">{m.name}</td>
                                                <td className="py-3 pr-4 text-mute">{m.ip_address}</td>
                                                <td className="py-3 pr-4 font-mono text-xs text-ink">{m.pool_url}</td>
                                                <td className="py-3 pr-4 text-mute">{m.worker}</td>
                                                <td className="py-3 text-right">
                                                    <Link href={route('miners.show', m.id)} className="inline-flex items-center gap-1 font-semibold text-brand hover:underline">
                                                        Manage <ChevronRight className="h-4 w-4" aria-hidden="true" />
                                                    </Link>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>

                            <ul className="space-y-3 md:hidden">
                                {miners.map((m) => (
                                    <li key={m.id}>
                                        <Link href={route('miners.show', m.id)} className="block rounded-xl border border-line p-4 transition hover:border-brand">
                                            <div className="flex items-center justify-between">
                                                <p className="font-semibold text-ink">{m.name}</p>
                                                <ChevronRight className="h-5 w-5 text-mute" aria-hidden="true" />
                                            </div>
                                            <p className="mt-1 flex items-center gap-1.5 text-sm text-mute"><Globe className="h-4 w-4" aria-hidden="true" />{m.ip_address} &middot; {m.worker}</p>
                                            <p className="mt-2 break-all rounded-lg bg-soft px-2 py-1.5 font-mono text-xs text-ink">{m.pool_url}</p>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </>
                    )}
                </Card>

                <Card title="Add a miner" description="IP can be a private LAN address." icon={Plus}>
                    <form onSubmit={submit} className="grid gap-4 md:grid-cols-2">
                        {field('name', 'Name', 'Antminer S19 #1')}
                        {field('ip_address', 'IP address', '192.168.1.50')}
                        {field('pool_url', 'Pool URL', 'stratum+tcp://pool.example.com:3333', true)}
                        {field('worker', 'Worker name', 'account.rig01')}
                        <div className="md:col-span-2">
                            <PrimaryButton disabled={processing} className="w-full sm:w-auto"><Plus className="h-4 w-4" aria-hidden="true" /> Add miner</PrimaryButton>
                        </div>
                    </form>
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
