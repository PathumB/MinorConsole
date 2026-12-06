export default function ApplicationLogo({ className = 'h-9 w-9', ...props }) {
    return (
        <svg {...props} className={className} viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <rect width="32" height="32" rx="8" fill="#0066cc" />
            <path d="M8 21V11l8 5 8-5v10" fill="none" stroke="#fff" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

export function Brand({ light = false }) {
    return (
        <span className="inline-flex items-center gap-2.5">
            <ApplicationLogo />
            <span className={`text-lg font-bold tracking-tight ${light ? 'text-white' : 'text-ink'}`}>
                Miner<span className="text-brand-bright">Console</span>
            </span>
        </span>
    );
}
