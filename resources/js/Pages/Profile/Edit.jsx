import Card from '@/Components/Card';
import FlashStatus from '@/Components/FlashStatus';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';
import { Camera, KeyRound, ShieldCheck, Trash2, UserRound } from 'lucide-react';
import DeleteUserForm from './Partials/DeleteUserForm';
import TwoFactorForm from './Partials/TwoFactorForm';
import UpdateAvatarForm from './Partials/UpdateAvatarForm';
import UpdatePasswordForm from './Partials/UpdatePasswordForm';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm';

export default function Edit({ mustVerifyEmail, status, twoFactor, avatarVersion }) {
    return (
        <AuthenticatedLayout
            header={
                <div>
                    <h1 className="text-2xl font-bold tracking-tight text-ink">Account &amp; security</h1>
                    <p className="text-sm text-mute">Your profile, two-factor authentication and password.</p>
                </div>
            }
        >
            <Head title="Account & security" />

            <div className="space-y-6">
                <FlashStatus />

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card title="Profile picture" icon={Camera}>
                        <UpdateAvatarForm avatarVersion={avatarVersion} />
                    </Card>

                    <Card title="Two-factor authentication" description="Protect your account with a time-based code from an authenticator app." icon={ShieldCheck}>
                        <TwoFactorForm twoFactor={twoFactor} />
                    </Card>

                    <Card title="Profile information" icon={UserRound}>
                        <UpdateProfileInformationForm mustVerifyEmail={mustVerifyEmail} status={status} />
                    </Card>

                    <Card title="Password" icon={KeyRound}>
                        <UpdatePasswordForm />
                    </Card>
                </div>

                <Card title="Delete account" icon={Trash2}>
                    <DeleteUserForm />
                </Card>
            </div>
        </AuthenticatedLayout>
    );
}
