import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import {
    Heart,
    MapPin,
    MessageCircle,
    Phone,
    Share2,
    ShieldCheck,
} from 'lucide-react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import ListingMap from '@/components/listing-map';
import { UnverifiedBadge, VerifiedBadge } from '@/components/verified-badge';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { notice as emailVerificationNotice } from '@/routes/verification';
import type { Auth, PublicListing } from '@/types';

type Seo = {
    title: string;
    description: string;
    image: string | null;
    url: string;
};
type Contact = {
    name: string;
    phone: string;
    whatsapp_url: string;
    address_line: string | null;
};
type Props = {
    listing: PublicListing;
    isFavourite?: boolean;
    canContact?: boolean;
    seo?: Seo;
};

export default function ListingShow({
    listing,
    isFavourite = false,
    canContact = true,
    seo,
}: Props) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const [activePhoto, setActivePhoto] = useState(0);
    const [contact, setContact] = useState<Contact | null>(null);
    const [contactState, setContactState] = useState<
        'idle' | 'loading' | 'error'
    >('idle');
    const [reporting, setReporting] = useState(false);

    const isHydrating = !seo;
    const photos = listing.photos ?? [];
    const hero =
        photos[activePhoto]?.url ?? photos[0]?.url ?? listing.cover_url ?? null;
    const shareUrl =
        seo?.url ?? (typeof window !== 'undefined' ? window.location.href : '');
    const seoTitle = seo?.title ?? listing.title;
    const seoDescription =
        seo?.description ??
        `${listing.property_type_label} in ${listing.neighbourhood}, ${listing.city}`;

    async function revealContact() {
        if (!auth.user) {
            router.visit(login());
            return;
        }

        setContactState('loading');
        const token = decodeURIComponent(
            document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/)?.[1] ?? '',
        );

        try {
            const response = await fetch(`/listings/${listing.slug}/contact`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-XSRF-TOKEN': token,
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error(String(response.status));
            }

            setContact(await response.json());
            setContactState('idle');
        } catch {
            setContactState('error');
        }
    }

    function share() {
        const text = `${listing.title} - K${listing.rent_amount.toLocaleString()}/month in ${listing.neighbourhood}, ${listing.city}`;
        if (navigator.share) {
            void navigator.share({ title: listing.title, text, url: shareUrl });
        } else {
            void navigator.clipboard?.writeText(`${text} ${shareUrl}`);
            toast.success('Link copied to clipboard');
        }
    }

    const whatsappShareUrl = `https://wa.me/?text=${encodeURIComponent(`${listing.title} ${shareUrl}`)}`;

    function reportListing() {
        if (!auth.user) {
            router.visit(login());
            return;
        }

        if (auth.user.email_verified_at === null) {
            router.visit(emailVerificationNotice().url);
            return;
        }

        const reason = window.prompt(
            'Why are you reporting this listing? (misleading, scam, duplicate, wrong_location, offensive, already_rented, other)',
            'scam',
        );
        if (!reason) {
            return;
        }

        router.post(
            `/listings/${listing.slug}/report`,
            { reason, details: window.prompt('Any details? (optional)') ?? '' },
            {
                preserveScroll: true,
                onStart: () => setReporting(true),
                onFinish: () => setReporting(false),
            },
        );
    }

    function toggleFavourite() {
        if (!auth.user) {
            router.visit(login());
            return;
        }

        router
            .optimistic((props: { isFavourite?: boolean }) => ({
                isFavourite: !props.isFavourite,
            }))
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
        <>
            <Head title={seoTitle}>
                <meta name="description" content={seoDescription} />
                {seo?.url && <link rel="canonical" href={seo.url} />}
                <meta property="og:title" content={seoTitle} />
                <meta property="og:description" content={seoDescription} />
                <meta property="og:type" content="website" />
                {seo?.url && <meta property="og:url" content={seo.url} />}
                {seo?.image && <meta property="og:image" content={seo.image} />}
                <meta name="twitter:card" content="summary_large_image" />
                <meta name="twitter:title" content={seoTitle} />
                <meta name="twitter:description" content={seoDescription} />
                {seo?.image && (
                    <meta name="twitter:image" content={seo.image} />
                )}
            </Head>

            <div className="mx-auto max-w-3xl space-y-5 pb-20">
                <div className="overflow-hidden rounded-xl border bg-muted">
                    {hero ? (
                        <img
                            src={hero}
                            alt={listing.title}
                            className="max-h-[480px] w-full object-cover"
                        />
                    ) : (
                        <div className="flex h-64 items-center justify-center text-sm text-muted-foreground">
                            No photo
                        </div>
                    )}
                </div>

                {photos.length > 1 && (
                    <div
                        className="flex gap-2 overflow-x-auto pb-1"
                        role="list"
                    >
                        {photos.map((photo, index) => (
                            <button
                                key={photo.id}
                                type="button"
                                onClick={() => setActivePhoto(index)}
                                className={`size-16 shrink-0 overflow-hidden rounded-lg border-2 ${index === activePhoto ? 'border-primary' : 'border-transparent'}`}
                            >
                                <img
                                    src={photo.thumbnail_url}
                                    alt=""
                                    loading="lazy"
                                    className="size-full object-cover"
                                />
                            </button>
                        ))}
                    </div>
                )}

                <div className="space-y-2">
                    <div className="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h1 className="text-xl font-semibold">
                                {listing.title}
                            </h1>
                            <p className="flex items-center gap-1 text-sm text-muted-foreground">
                                <MapPin className="size-3.5" />{' '}
                                {listing.neighbourhood}, {listing.city}
                            </p>
                        </div>
                        {listing.is_verified ? (
                            <VerifiedBadge />
                        ) : (
                            <UnverifiedBadge />
                        )}
                    </div>
                    {!listing.is_verified && (
                        <p className="rounded-lg bg-amber-50 p-2 text-xs text-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                            This listing hasn't been physically inspected by us.
                            Always visit the property before paying a deposit.
                        </p>
                    )}
                </div>

                <div className="rounded-xl border p-4">
                    <p className="text-2xl font-bold">
                        K{listing.rent_amount.toLocaleString()}
                        <span className="text-sm font-normal text-muted-foreground">
                            /month
                        </span>
                    </p>
                    <div className="mt-2 grid grid-cols-2 gap-x-4 gap-y-1 text-sm text-muted-foreground sm:grid-cols-3">
                        <span>{listing.bedrooms} bedroom(s)</span>
                        <span>{listing.bathrooms} bathroom(s)</span>
                        <span>{listing.property_type_label}</span>
                        <span>
                            {listing.is_furnished ? 'Furnished' : 'Unfurnished'}
                        </span>
                        <span>
                            {listing.utilities_included
                                ? 'Utilities included'
                                : 'Utilities not included'}
                        </span>
                        {listing.deposit_amount !== null && (
                            <span>
                                Deposit K
                                {listing.deposit_amount.toLocaleString()}
                            </span>
                        )}
                        {listing.available_from && (
                            <span>Available {listing.available_from}</span>
                        )}
                        {listing.gender_preference &&
                            listing.gender_preference !== 'any' && (
                                <span>
                                    {listing.gender_preference === 'male'
                                        ? 'Male'
                                        : 'Female'}{' '}
                                    preferred
                                </span>
                            )}
                        {listing.campus_note && (
                            <span className="col-span-full">
                                {listing.campus_note}
                            </span>
                        )}
                    </div>

                    <div className="mt-4 space-y-2 border-t pt-3">
                        {isHydrating ? (
                            <div className="space-y-2">
                                <Skeleton className="h-9 w-full" />
                                <Skeleton className="mx-auto h-3 w-48" />
                            </div>
                        ) : !contact ? (
                            <>
                                <Button
                                    className="w-full"
                                    onClick={revealContact}
                                    disabled={
                                        !canContact ||
                                        contactState === 'loading'
                                    }
                                >
                                    {contactState === 'loading' ? (
                                        <Spinner />
                                    ) : (
                                        <Phone className="size-4" />
                                    )}
                                    {contactState === 'loading'
                                        ? 'Loading contact...'
                                        : 'Show contact details'}
                                </Button>
                                <p className="text-center text-xs text-muted-foreground">
                                    Free. Available to signed-in users. No
                                    agents, no commission.
                                </p>
                                {contactState === 'error' && (
                                    <InputError message="Couldn't load contact details. Please try again." />
                                )}
                            </>
                        ) : (
                            <div className="space-y-2 text-sm">
                                <p className="font-medium">{contact.name}</p>
                                <p className="flex items-center gap-1.5">
                                    <Phone className="size-4" />{' '}
                                    <a
                                        className="underline"
                                        href={`tel:${contact.phone}`}
                                    >
                                        {contact.phone}
                                    </a>
                                </p>
                                <Button className="w-full" asChild>
                                    <a
                                        href={contact.whatsapp_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        <MessageCircle className="size-4" />{' '}
                                        Chat on WhatsApp
                                    </a>
                                </Button>
                                {contact.address_line && (
                                    <p className="text-xs text-muted-foreground">
                                        <MapPin className="size-3.5" />{' '}
                                        {contact.address_line}
                                    </p>
                                )}
                            </div>
                        )}
                    </div>
                </div>

                {(listing.latitude ?? 0) !== 0 &&
                    listing.latitude !== null &&
                    listing.longitude !== null && (
                        <ListingMap
                            latitude={listing.latitude}
                            longitude={listing.longitude}
                            label={`${listing.neighbourhood}, ${listing.city}`}
                        />
                    )}

                {isHydrating ? (
                    <section className="space-y-2">
                        <Skeleton className="h-5 w-24" />
                        <div className="flex gap-2">
                            <Skeleton className="h-7 w-20 rounded-full" />
                            <Skeleton className="h-7 w-24 rounded-full" />
                            <Skeleton className="h-7 w-16 rounded-full" />
                        </div>
                    </section>
                ) : (
                    (listing.amenities?.length ?? 0) > 0 && (
                        <section>
                            <h2 className="mb-2 font-semibold">Amenities</h2>
                            <ul className="flex flex-wrap gap-2">
                                {listing.amenities?.map((amenity) => (
                                    <li
                                        key={amenity}
                                        className="flex items-center gap-1 rounded-full border px-3 py-1 text-xs"
                                    >
                                        <ShieldCheck className="size-3.5 text-emerald-600" />{' '}
                                        {amenity}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    )
                )}

                <section>
                    <h2 className="mb-2 font-semibold">Description</h2>
                    {isHydrating && !listing.description ? (
                        <div className="space-y-2">
                            <Skeleton className="h-4 w-full" />
                            <Skeleton className="h-4 w-5/6" />
                            <Skeleton className="h-4 w-2/3" />
                        </div>
                    ) : (
                        <p className="text-sm whitespace-pre-line text-muted-foreground">
                            {listing.description}
                        </p>
                    )}
                </section>

                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" onClick={share}>
                        <Share2 className="size-4" /> Share
                    </Button>
                    <Button variant="outline" size="sm" asChild>
                        <a
                            href={whatsappShareUrl}
                            target="_blank"
                            rel="noopener noreferrer"
                        >
                            <MessageCircle className="size-4" /> WhatsApp
                        </a>
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        disabled={reporting}
                        onClick={reportListing}
                    >
                        {reporting && <Spinner />}
                        {reporting ? 'Reporting...' : 'Report'}
                    </Button>
                    <Button
                        variant="outline"
                        size="sm"
                        onClick={toggleFavourite}
                        aria-pressed={isFavourite}
                    >
                        <Heart
                            className={`size-4 transition-colors ${isFavourite ? 'fill-red-500 text-red-500' : ''}`}
                        />{' '}
                        {isFavourite ? 'Saved' : 'Save'}
                    </Button>
                </div>
            </div>
        </>
    );
}
