export default function Card({ title, description, icon: Icon, action, children, className = '' }) {
    return (
        <section className={'rounded-2xl border border-line bg-white p-5 shadow-card sm:p-7 ' + className}>
            {(title || action) && (
                <header className="mb-5 flex items-start justify-between gap-4">
                    <div className="flex items-start gap-3">
                        {Icon && (
                            <span className="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-brand-100 text-brand">
                                <Icon className="h-5 w-5" aria-hidden="true" />
                            </span>
                        )}
                        <div>
                            <h3 className="text-base font-semibold text-ink">{title}</h3>
                            {description && <p className="mt-0.5 text-sm text-mute">{description}</p>}
                        </div>
                    </div>
                    {action}
                </header>
            )}
            {children}
        </section>
    );
}
