import { Brand } from '@/Components/ApplicationLogo';
import Dropdown from '@/Components/Dropdown';
import NavLink from '@/Components/NavLink';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink';
import { Link, usePage } from '@inertiajs/react';
import { ChevronDown, Cpu, LogOut, Menu, UserCog, X } from 'lucide-react';
import { useState } from 'react';

function Avatar({ user, size = 'h-9 w-9' }) {
    const { avatarVersion } = usePage().props;
    const initials = user.name.split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase();

    return (
        <span className={`${size} flex items-center justify-center overflow-hidden rounded-full bg-brand text-sm font-semibold text-white`}>
            {user.has_avatar ? <img src={`${route('avatar.show')}?v=${user.avatar_version ?? avatarVersion ?? ''}`} alt="" className="h-full w-full object-cover" /> : initials}
        </span>
    );
}

export default function AuthenticatedLayout({ header, children }) {
    const user = usePage().props.auth.user;
    const [open, setOpen] = useState(false);

    return (
        <div className="min-h-screen bg-soft">
            <nav className="sticky top-0 z-30 border-b border-line bg-white/90 backdrop-blur">
                <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-10">
                        <Link href={route('miners.index')}><Brand /></Link>
                        <div className="hidden h-16 gap-6 sm:flex">
                            <NavLink href={route('miners.index')} active={route().current('miners.*')}>
                                <Cpu className="mr-1.5 h-4 w-4" aria-hidden="true" /> Miners
                            </NavLink>
                            <NavLink href={route('profile.edit')} active={route().current('profile.*')}>
                                <UserCog className="mr-1.5 h-4 w-4" aria-hidden="true" /> Account &amp; security
                            </NavLink>
                        </div>
                    </div>

                    <div className="hidden sm:block">
                        <Dropdown>
                            <Dropdown.Trigger>
                                <button type="button" className="flex items-center gap-2 rounded-full py-1 pl-1 pr-3 text-sm font-medium text-ink transition hover:bg-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                    <Avatar user={user} />
                                    {user.name}
                                    <ChevronDown className="h-4 w-4 text-mute" aria-hidden="true" />
                                </button>
                            </Dropdown.Trigger>
                            <Dropdown.Content>
                                <Dropdown.Link href={route('profile.edit')}>Account &amp; security</Dropdown.Link>
                                <Dropdown.Link href={route('logout')} method="post" as="button">Log out</Dropdown.Link>
                            </Dropdown.Content>
                        </Dropdown>
                    </div>

                    <button
                        onClick={() => setOpen((o) => !o)}
                        className="rounded-lg p-2 text-mute hover:bg-soft hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-brand sm:hidden"
                        aria-label="Toggle navigation" aria-expanded={open}
                    >
                        {open ? <X className="h-6 w-6" /> : <Menu className="h-6 w-6" />}
                    </button>
                </div>

                {open && (
                    <div className="border-t border-line bg-white sm:hidden">
                        <div className="space-y-1 py-2">
                            <ResponsiveNavLink href={route('miners.index')} active={route().current('miners.*')}>Miners</ResponsiveNavLink>
                            <ResponsiveNavLink href={route('profile.edit')} active={route().current('profile.*')}>Account &amp; security</ResponsiveNavLink>
                        </div>
                        <div className="border-t border-line px-4 py-3">
                            <div className="flex items-center gap-3">
                                <Avatar user={user} size="h-10 w-10" />
                                <div>
                                    <p className="text-sm font-semibold text-ink">{user.name}</p>
                                    <p className="text-xs text-mute">{user.email}</p>
                                </div>
                            </div>
                            <Link href={route('logout')} method="post" as="button" className="mt-3 flex w-full items-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50">
                                <LogOut className="h-4 w-4" aria-hidden="true" /> Log out
                            </Link>
                        </div>
                    </div>
                )}
            </nav>

            {header && (
                <header className="border-b border-line bg-white">
                    <div className="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">{header}</div>
                </header>
            )}

            <main className="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">{children}</main>
        </div>
    );
}
