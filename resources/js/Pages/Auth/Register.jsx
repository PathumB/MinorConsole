import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm({ name: '', email: '', password: '', password_confirmation: '' });

    const submit = (e) => {
        e.preventDefault();
        post(route('register'), { onFinish: () => reset('password', 'password_confirmation') });
    };

    const field = (id, label, type = 'text', auto) => (
        <div>
            <InputLabel htmlFor={id} value={label} />
            <TextInput id={id} type={type} name={id} value={data[id]} className="block w-full" autoComplete={auto}
                isFocused={id === 'name'} onChange={(e) => setData(id, e.target.value)} required />
            <InputError message={errors[id]} />
        </div>
    );

    return (
        <GuestLayout>
            <Head title="Register" />

            <h2 className="text-2xl font-bold tracking-tight text-ink">Create your account</h2>
            <p className="mb-6 mt-1 text-sm text-mute">Start managing your miners in a minute.</p>

            <form onSubmit={submit} className="space-y-4">
                {field('name', 'Name', 'text', 'name')}
                {field('email', 'Email', 'email', 'username')}
                {field('password', 'Password', 'password', 'new-password')}
                {field('password_confirmation', 'Confirm password', 'password', 'new-password')}
                <PrimaryButton className="w-full" disabled={processing}>Create account</PrimaryButton>
            </form>

            <p className="mt-6 text-center text-sm text-mute">
                Already registered? <Link href={route('login')} className="font-semibold text-brand hover:underline">Log in</Link>
            </p>
        </GuestLayout>
    );
}
