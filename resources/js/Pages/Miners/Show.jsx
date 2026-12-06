import Card from '@/Components/Card';
import FlashStatus from '@/Components/FlashStatus';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, Globe, History, Info, Network, User } from 'lucide-react';

export default function Show({ miner, logs }) {
    const { data, setData, patch, processing, errors } = useForm({ pool_url: miner.pool_url });

    const submit = (e) => {
        e.preventDefault();
        patch(route('miners.pool.update', miner.id));
    };

    return (
        <AuthenticatedLayout
            header={
                <div>
                    <Link href={route('miners.index')} className="mb-2 inline-flex items-center gap-1 text-sm font-medium text-brand hover:underline">
                        <ArrowLeft className="h-4 w-4" aria-hidden="true" /> All miners
                    </Link>
                    <h1 className="text-2xl font-bold tracking-tight text-ink">{miner.name}</h1>
                </div>
            }
        >
            <Head title={miner.name} />

            <div className="space-y-6">
                <FlashStatus />

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card title="Details" icon={Info}>
                        <dl className="space-y-3 text-sm">
                            <div><dt className="text-mute">IP address</dt><dd className="font-semibold text-ink">{miner.ip_address}</dd></div>
                            <div><dt className="text-mute">Worker</dt><dd className="font-semibold text-ink">{miner.worker}</dd></div>
                            <div><dt className="text-mute">Current pool</dt><dd className="break-all rounded-lg bg-soft px-2 py-1.5 font-mono text-xs text-ink">{miner.pool_url}</dd></div>
                        </dl>
                    </Card>

                    <Card title="Change pool" description="This redirects your hashrate. You may be asked for your password." icon={Network} className="lg:col-span-2">
                        <form onSubmit={submit} className="space-y-3">
                            <InputLabel htmlFor="pool_url" value="Pool URL" />
                            <TextInput id="pool_url" className="block w-full font-mono text-sm" value={data.pool_url}
                                onChange={(e) => setData('pool_url', e.target.value)} />
                            <InputError message={errors.pool_url} />
                            <p className="text-xs text-mute">Format: stratum+tcp://host:port or stratum+ssl://host:port</p>
                            <PrimaryButton disabled={processing} className="w-full sm:w-auto">Update pool</PrimaryButton>
                        </form>
                    </Card>
                </div>

                <Card title="Pool change history" description="Append-only audit log: who, when, what and from where." icon={History}>
                    {logs.length === 0 ? (
                        <div className="rounded-xl border border-dashed border-line py-8 text-center text-sm text-mute">No changes yet.</div>
                    ) : (
                        <ol className="relative space-y-5 border-l-2 border-brand-100 pl-5">
                            {logs.map((l) => (
                                <li key={l.id} className="relative">
                                    <span className="absolute -left-[27px] top-1 h-3 w-3 rounded-full border-2 border-white bg-brand" />
                                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-mute">
                                        <time>{l.created_at}</time>
                                        <span className="inline-flex items-center gap-1"><User className="h-3.5 w-3.5" aria-hidden="true" />{l.user}</span>
                                        <span className="inline-flex items-center gap-1"><Globe className="h-3.5 w-3.5" aria-hidden="true" />{l.ip_address}</span>
                                    </div>
                                    <div className="mt-1.5 flex flex-col gap-1.5 text-xs sm:flex-row sm:items-center">
                                        <code className="break-all rounded-lg bg-red-50 px-2 py-1 text-red-800">{l.old_pool_url}</code>
                                        <ArrowRight className="hidden h-4 w-4 shrink-0 text-mute sm:block" aria-hidden="true" />
                                        <code className="break-all rounded-lg bg-green-50 px-2 py-1 text-green-800">{l.new_pool_url}</code>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    )}
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
