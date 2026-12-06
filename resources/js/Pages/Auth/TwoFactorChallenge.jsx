import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function TwoFactorChallenge() {
    const [useRecovery, setUseRecovery] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({ code: '', recovery_code: '' });

    const submit = (e) => {
        e.preventDefault();
        post(route('two-factor.verify'), { onFinish: () => reset() });
    };

    return (
        <GuestLayout>
            <Head title="Two-factor authentication" />

            <p className="mb-4 text-sm text-mute">
                {useRecovery
                    ? 'Enter one of your recovery codes. Each code works once.'
                    : 'Enter the 6-digit code from your authenticator app.'}
            </p>

            <form onSubmit={submit}>
                {useRecovery ? (
                    <div>
                        <InputLabel htmlFor="recovery_code" value="Recovery code" />
                        <TextInput
                            id="recovery_code"
                            className="mt-1 block w-full"
                            value={data.recovery_code}
                            onChange={(e) => setData('recovery_code', e.target.value)}
                            autoComplete="one-time-code"
                            isFocused
                        />
                    </div>
                ) : (
                    <div>
                        <InputLabel htmlFor="code" value="Authentication code" />
                        <TextInput
                            id="code"
                            inputMode="numeric"
                            className="mt-1 block w-full"
                            value={data.code}
                            onChange={(e) => setData('code', e.target.value)}
                            autoComplete="one-time-code"
                            isFocused
                        />
                    </div>
                )}
                <InputError message={errors.code} className="mt-2" />

                <div className="mt-4 flex items-center justify-between">
                    <button type="button" className="text-sm text-mute underline" onClick={() => setUseRecovery(!useRecovery)}>
                        {useRecovery ? 'Use authenticator code' : 'Use a recovery code'}
                    </button>
                    <div className="flex items-center gap-4">
                        <Link href={route('logout')} method="post" as="button" className="text-sm text-mute underline">
                            Log out
                        </Link>
                        <PrimaryButton disabled={processing}>Verify</PrimaryButton>
                    </div>
                </div>
            </form>
        </GuestLayout>
    );
}
