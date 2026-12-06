import InputError from '@/Components/InputError';
import PrimaryButton from '@/Components/PrimaryButton';
import SecondaryButton from '@/Components/SecondaryButton';
import { router, useForm, usePage } from '@inertiajs/react';
import { Upload } from 'lucide-react';

export default function UpdateAvatarForm({ avatarVersion, className = '' }) {
    const { setData, post, processing, errors, progress, reset } = useForm({ avatar: null });
    const user = usePage().props.auth.user;
    const initials = user.name.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase();

    const submit = (e) => {
        e.preventDefault();
        post(route('avatar.update'), { forceFormData: true, onSuccess: () => reset() });
    };

    return (
        <section className={className}>
            <div className="flex flex-col items-start gap-5 sm:flex-row sm:items-center">
                {avatarVersion ? (
                    <img src={`${route('avatar.show')}?v=${avatarVersion}`} alt="Your avatar" className="h-24 w-24 shrink-0 rounded-full object-cover ring-4 ring-brand-100" />
                ) : (
                    <div className="flex h-24 w-24 shrink-0 items-center justify-center rounded-full bg-brand text-2xl font-bold text-white ring-4 ring-brand-100">{initials}</div>
                )}

                <form onSubmit={submit} className="w-full space-y-3">
                    <input type="file" accept="image/png,image/jpeg"
                        onChange={(e) => setData('avatar', e.target.files[0])}
                        className="block w-full text-sm text-mute file:mr-3 file:rounded-lg file:border-0 file:bg-brand-100 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-brand hover:file:bg-brand-200" />
                    <p className="text-xs text-mute">JPG or PNG, up to 2 MB. The image is re-encoded on the server; the original is never stored.</p>
                    <InputError message={errors.avatar} />
                    {progress && <progress value={progress.percentage} max="100" className="w-full" />}
                    <div className="flex flex-wrap gap-2">
                        <PrimaryButton disabled={processing}><Upload className="h-4 w-4" aria-hidden="true" /> Upload</PrimaryButton>
                        {avatarVersion && <SecondaryButton onClick={() => router.delete(route('avatar.destroy'))}>Remove</SecondaryButton>}
                    </div>
                </form>
            </div>
        </section>
    );
}
