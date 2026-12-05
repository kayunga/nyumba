import { BadgeCheck } from 'lucide-react';

export function VerifiedBadge({ className = '' }: { className?: string }) {
    return (
        <span
            className={`inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300 ${className}`}
        >
            <BadgeCheck className="size-3.5" /> Verified
        </span>
    );
}

export function UnverifiedBadge() {
    return (
        <span className="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-300">
            Unverified
        </span>
    );
}
