import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type Props = {
    stats: {
        listings_total: number; listings_live: number; listings_verified: number; views_total: number;
        enquiries_total: number; favourites_total: number; verification_pending: number;
        revenue_kwacha: number; revenue_refunded_kwacha: number;
    };
    recentEnquiries: { id: number; listing_title: string; listing_slug: string; at: string }[];
    listings: { id: number; title: string; slug: string; status: string; views_count: number }[];
};

export default function LandlordDashboard({ stats, recentEnquiries, listings }: Props) {
    const tiles = [
        ['Live listings', stats.listings_live], ['Verified', stats.listings_verified], ['Views', stats.views_total],
        ['Enquiries', stats.enquiries_total], ['Saved by tenants', stats.favourites_total], ['Verification pending', stats.verification_pending],
        ['Paid (K)', stats.revenue_kwacha], ['Refunded (K)', stats.revenue_refunded_kwacha],
    ];

    return (
        <>
            <Head title="Landlord dashboard" />
            <div className="mx-auto max-w-4xl space-y-6 p-4">
                <Heading title="Landlord dashboard" description="Your listings, interest and payments." />
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    {tiles.map(([label, value]) => (
                        <Card key={label as string}>
                            <CardHeader className="pb-1"><CardTitle className="text-xs font-medium text-muted-foreground">{label}</CardTitle></CardHeader>
                            <CardContent><p className="text-2xl font-bold">{(value as number).toLocaleString()}</p></CardContent>
                        </Card>
                    ))}
                </div>

                <section className="rounded-xl border p-4">
                    <h2 className="mb-2 font-semibold">Recent enquiries</h2>
                    {recentEnquiries.length === 0 ? <p className="text-sm text-muted-foreground">No enquiries yet.</p> : (
                        <ul className="space-y-1 text-sm">
                            {recentEnquiries.map((e) => <li key={e.id}><Link className="underline" href={`/listings/${e.listing_slug}`}>{e.listing_title}</Link> · {new Date(e.at).toLocaleDateString()}</li>)}
                        </ul>
                    )}
                </section>

                <section className="rounded-xl border p-4">
                    <h2 className="mb-2 font-semibold">Your listings</h2>
                    <ul className="space-y-1 text-sm">
                        {listings.map((l) => <li key={l.id} className="flex justify-between"><Link className="underline" href={`/landlord/listings/${l.id}/edit`}>{l.title}</Link><span className="text-muted-foreground">{l.status} · {l.views_count} views</span></li>)}
                    </ul>
                </section>
            </div>
        </>
    );
}
