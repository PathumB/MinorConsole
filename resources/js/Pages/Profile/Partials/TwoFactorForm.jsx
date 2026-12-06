import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import TextInput from '@/Components/TextInput';
import { router, useForm } from '@inertiajs/react';
import { QRCodeSVG } from 'qrcode.react';

export default function TwoFactorForm({ twoFactor, className = '' }) {
    const confirm = useForm({ code: '' });
    const manage = useForm({ password: '' });

    return (
        <section className={className}>

            {twoFactor.recoveryCodes && (
                <div className="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                    <p className="font-semibold text-amber-800">Save these recovery codes now. They are shown only once.</p>
                    <ul className="mt-2 grid grid-cols-2 gap-1 font-mono">
                        {twoFactor.recoveryCodes.map((c) => <li key={c}>{c}</li>)}
                    </ul>
                </div>
            )}

            {!twoFactor.enabled && !twoFactor.pending && (
                <div className="mt-4">
                    <PrimaryButton onClick={() => router.post(route('two-factor.enable'))}>Enable 2FA</PrimaryButton>
                </div>
            )}

            {twoFactor.pending && (
                <div className="mt-4 space-y-3">
                    <p className="text-sm text-ink">1. Scan this QR code with your authenticator app:</p>
                    <QRCodeSVG value={twoFactor.otpauthUri} size={160} />
                    <p className="text-xs text-mute">Or enter this key manually: <span className="font-mono">{twoFactor.secret}</span></p>
                    <form
                        onSubmit={(e) => { e.preventDefault(); confirm.post(route('two-factor.confirm'), { onSuccess: () => confirm.reset() }); }}
                        className="max-w-xs space-y-2"
                    >
                        <InputLabel htmlFor="code" value="2. Enter the 6-digit code to confirm" />
                        <TextInput id="code" inputMode="numeric" className="block w-full" value={confirm.data.code}
                            onChange={(e) => confirm.setData('code', e.target.value)} autoComplete="one-time-code" />
                        <InputError message={confirm.errors.code} />
                        <PrimaryButton disabled={confirm.processing}>Confirm and activate</PrimaryButton>
                    </form>
                </div>
            )}

            {twoFactor.enabled && (
                <form className="mt-4 max-w-xs space-y-2" onSubmit={(e) => e.preventDefault()}>
                    <p className="inline-flex items-center gap-1.5 rounded-full bg-green-100 px-3 py-1 text-sm font-semibold text-green-800">2FA is enabled</p>
                    <InputLabel htmlFor="tf_password" value="Current password (required to change 2FA)" />
                    <TextInput id="tf_password" type="password" className="block w-full" value={manage.data.password}
                        onChange={(e) => manage.setData('password', e.target.value)} />
                    <InputError message={manage.errors.password} />
                    <div className="flex gap-2">
                        <SecondaryButton type="button" onClick={() => manage.post(route('two-factor.codes'), { onSuccess: () => manage.reset() })}>
                            New recovery codes
                        </SecondaryButton>
                        <DangerButton type="button" onClick={() => manage.delete(route('two-factor.disable'), { onSuccess: () => manage.reset() })}>
                            Disable 2FA
                        </DangerButton>
                    </div>
                </form>
            )}
        </section>
    );
}
