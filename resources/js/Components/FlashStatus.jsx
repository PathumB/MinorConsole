import { usePage } from '@inertiajs/react';
import { CheckCircle2 } from 'lucide-react';

export default function FlashStatus() {
    const { flash } = usePage().props;

    if (!flash?.status) return null;

    return (
        <div className="flex items-center gap-2 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-800" role="status">
            <CheckCircle2 className="h-5 w-5 shrink-0" aria-hidden="true" />
            {flash.status}
        </div>
    );
}
