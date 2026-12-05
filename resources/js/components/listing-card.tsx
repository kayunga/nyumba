import { Link, router, usePage } from '@inertiajs/react';
import { Heart } from 'lucide-react';
import { toast } from 'sonner';
import { UnverifiedBadge, VerifiedBadge } from '@/components/verified-badge';
import type { Auth, PublicListing } from '@/types';

export default function ListingCard({
    listing,
    isFavourite = false,
    viewMode = 'grid',
}: {
    listing: PublicListing;
    isFavourite?: boolean;
    viewMode?: 'list' | 'grid';
}) {
    const { auth } = usePage<{ auth: Auth }>().props;

    function toggleFavourite() {
        if (!auth.user) {
            router.visit('/login');
            return;
        }

        const nextFavourite = !isFavourite;

        router
            .optimistic(
                (props: { favouriteIds?: number[]; listings?: unknown }) => {
                    const currentIds = Array.isArray(props.favouriteIds)
                        ? props.favouriteIds
                        : [];
                    const updatedIds = nextFavourite
                        ? Array.from(new Set([...currentIds, listing.id]))
                        : currentIds.filter((id) => id !== listing.id);

                    if (Array.isArray(props.listings) && !nextFavourite) {
                        return {
                            favouriteIds: updatedIds,
                            listings: (
                                props.listings as PublicListing[]
                            ).filter((item) => item.id !== listing.id),
                        };
                    }

                    return { favouriteIds: updatedIds };
                },
            )
            .visit(`/listings/${listing.slug}/favourite`, {
                method: isFavourite ? 'delete' : 'post',
                preserveScroll: true,
                preserveState: true,
                showProgress: false,
                onError: () =>
                    toast.error(
                        "Couldn't update saved listings. Please try again.",
                    ),
            });
    }

    return (
        <article
            className={`group relative flex overflow-hidden rounded-xl border bg-card shadow-xs transition-transform active:scale-[0.99] ${viewMode === 'list' ? 'min-h-32 flex-row' : 'flex-col'}`}
        >
            <Link
                href={`/listings/${listing.slug}`}
                prefetch
                component="listings/show"
                pageProps={(_, sharedProps) => ({
                    ...sharedProps,
                    listing,
                    isFavourite,
                    canContact: true,
                })}
                className={
                    viewMode === 'list' ? 'flex min-w-0 flex-1' : 'block'
                }
            >
                <div
                    className={
                        viewMode === 'list'
                            ? 'min-h-32 w-2/5 min-w-28 shrink-0 overflow-hidden bg-muted'
                            : 'aspect-[4/3] overflow-hidden bg-muted'
                    }
                >
                    {listing.cover_url ? (
                        <img
                            src={listing.cover_url}
                            alt={listing.title}
                            loading="lazy"
                            decoding="async"
                            className="size-full object-cover transition-transform group-hover:scale-105"
                        />
                    ) : (
                        <div className="flex size-full items-center justify-center text-xs text-muted-foreground">
                            No photo
                        </div>
                    )}
                </div>
                <div
                    className={`space-y-1.5 p-3 pb-2 ${viewMode === 'list' ? 'min-w-0 flex-1 pr-10' : ''}`}
                >
                    <div className="flex items-start justify-between gap-2">
                        <p className="min-w-0 truncate font-medium">
                            {listing.title}
                        </p>
                        {listing.is_verified ? (
                            <VerifiedBadge />
                        ) : (
                            <UnverifiedBadge />
                        )}
                    </div>
                    <p className="truncate text-xs text-muted-foreground">
                        {listing.neighbourhood}, {listing.city} ·{' '}
                        {listing.property_type_label}
                    </p>
                    <p className="text-sm font-semibold">
                        K{listing.rent_amount.toLocaleString()}
                        <span className="text-xs font-normal text-muted-foreground">
                            /month
                        </span>
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {listing.bedrooms} bed · {listing.bathrooms} bath
                        {listing.is_furnished ? ' · Furnished' : ''}
                    </p>
                </div>
            </Link>
            <button
                type="button"
                onClick={toggleFavourite}
                aria-label={isFavourite ? 'Remove from saved' : 'Save'}
                aria-pressed={isFavourite}
                className="absolute top-2 right-2 rounded-full bg-white/90 p-1.5 shadow-sm transition-transform hover:bg-white active:scale-125 dark:bg-black/70 dark:hover:bg-black"
            >
                <Heart
                    className={`size-4 transition-colors ${isFavourite ? 'fill-red-500 text-red-500' : 'text-muted-foreground'}`}
                />
            </button>
        </article>
    );
}
