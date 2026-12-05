import { Head, Link } from '@inertiajs/react';
import ListingCard from '@/components/listing-card';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';
import type { PublicListing } from '@/types';

export default function Favourites({ listings, favouriteIds }: { listings: PublicListing[]; favouriteIds: number[] }) {
    return (
        <>
            <Head title="Saved listings" />
            <h1 className="mb-4 text-xl font-semibold">Saved listings</h1>
            {listings.length === 0 ? (
                <div className="rounded-xl border border-dashed p-12 text-center">
                    <p className="font-medium">Nothing saved yet</p>
                    <p className="mb-3 text-sm text-muted-foreground">Tap the heart on any listing to save it.</p>
                    <Button asChild variant="outline"><Link href={home()}>Browse listings</Link></Button>
                </div>
            ) : (
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    {listings.map((listing) => <ListingCard key={listing.id} listing={listing} isFavourite={favouriteIds.includes(listing.id)} />)}
                </div>
            )}
        </>
    );
}
