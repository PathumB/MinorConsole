export default function Stat({ icon: Icon, label, value, tone = 'brand' }) {
    const tones = { brand: 'bg-brand-100 text-brand', green: 'bg-green-100 text-green-700', amber: 'bg-amber-100 text-amber-700' };

    return (
        <div className="flex flex-col items-start gap-2 rounded-2xl border border-line bg-white p-3 shadow-card sm:flex-row sm:items-center sm:gap-4 sm:p-4">
            <span className={'flex h-9 w-9 shrink-0 items-center justify-center rounded-xl sm:h-11 sm:w-11 ' + tones[tone]}>
                <Icon className="h-6 w-6" aria-hidden="true" />
            </span>
            <div>
                <p className="text-[10px] font-medium uppercase tracking-wide text-mute sm:text-xs">{label}</p>
                <p className="text-lg font-bold text-ink sm:text-xl">{value}</p>
            </div>
        </div>
    );
}
