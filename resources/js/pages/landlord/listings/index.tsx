import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import ListingController from '@/actions/App/Http/Controllers/Landlord/ListingController';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { Listing } from '@/types';

type Props = { listings: Listing[]; maxLiveUnverified: number };

export default function ListingsIndex({ listings, maxLiveUnverified }: Props) {
    return (
        <>
            <Head title="My listings" />
            <div className="mx-auto w-full max-w-3xl space-y-6 p-4">
                <div className="flex items-center justify-between gap-3">
                    <Heading
                        title="My listings"
                        description={`Up to ${maxLiveUnverified} unverified listings can be live at once.`}
                    />
                    <Button asChild>
                        <Link href={ListingController.create()} prefetch>
                            <Plus /> New listing
                        </Link>
                    </Button>
                </div>

                {listings.length === 0 && (
                    <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                        You haven't created a listing yet.
                    </div>
                )}

                <ul className="space-y-3">
                    {listings.map((listing) => (
                        <li key={listing.id}>
                            <Link
                                href={ListingController.edit(listing.id)}
                                prefetch
                                className="flex gap-3 rounded-xl border p-3 transition-colors hover:bg-muted/50"
                            >
                                <div className="size-20 shrink-0 overflow-hidden rounded-lg bg-muted">
                                    {listing.cover_url && (
                                        <img
                                            src={listing.cover_url}
                                            alt=""
                                            loading="lazy"
                                            className="size-full object-cover"
                                        />
                                    )}
                                </div>
                                <div className="min-w-0 flex-1">
                                    <div className="flex items-start justify-between gap-2">
                                        <p className="truncate font-medium">
                                            {listing.title}
                                        </p>
                                        <Badge
                                            variant={
                                                listing.status === 'verified'
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {listing.status === 'unverified'
                                                ? 'Live · Unverified'
                                                : listing.status_label}
                                        </Badge>
                                    </div>
                                    <p className="text-sm text-muted-foreground">
                                        {listing.neighbourhood}, {listing.city}{' '}
                                        · K
                                        {listing.rent_amount.toLocaleString()}
                                        /month
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        {listing.photos_count} photo(s) ·{' '}
                                        {listing.views_count} views
                                    </p>
                                </div>
                            </Link>
                        </li>
                    ))}
                </ul>
            </div>
        </>
    );
}
