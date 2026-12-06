import { Link } from '@inertiajs/react';

export default function NavLink({
    active = false,
    className = '',
    children,
    ...props
}) {
    return (
        <Link
            {...props}
            className={
                'inline-flex items-center border-b-2 px-1 pt-1 text-sm font-semibold leading-5 transition focus:outline-none ' +
                (active
                    ? 'border-brand text-brand'
                    : 'border-transparent text-mute hover:border-line hover:text-ink') +
                ' ' + className
            }
        >
            {children}
        </Link>
    );
}
