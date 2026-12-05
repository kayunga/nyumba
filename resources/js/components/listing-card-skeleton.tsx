import { Skeleton } from '@/components/ui/skeleton';

export function ListingCardSkeleton() {
    return (
        <div
            aria-hidden="true"
            className="flex flex-col overflow-hidden rounded-xl border bg-card shadow-xs"
        >
            <Skeleton className="aspect-[4/3] w-full rounded-none" />
            <div className="space-y-2 p-3">
                <div className="flex items-center justify-between gap-2">
                    <Skeleton className="h-4 w-3/5" />
                    <Skeleton className="h-4 w-16 rounded-full" />
                </div>
                <Skeleton className="h-3 w-2/3" />
                <Skeleton className="h-4 w-1/3" />
                <Skeleton className="h-3 w-1/2" />
            </div>
        </div>
    );
}
