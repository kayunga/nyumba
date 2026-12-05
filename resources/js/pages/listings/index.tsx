import { Head, router } from '@inertiajs/react';
import { LayoutGrid, List } from 'lucide-react';
import { useEffect, useState } from 'react';
import BackButton from '@/components/back-button';
import ListingCard from '@/components/listing-card';
import { ListingCardSkeleton } from '@/components/listing-card-skeleton';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type {
    ListingFilters,
    PropertyTypeOption,
    PublicListing,
} from '@/types';

type Paginated = {
    data: PublicListing[];
    current_page: number;
    last_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
};

type Props = {
    listings: Paginated;
    filters: ListingFilters;
    cities: string[];
    propertyTypes: PropertyTypeOption[];
    favouriteIds: number[];
};

const selectClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';

const EMPTY: ListingFilters = { sort: 'recommended' };

export default function ListingsIndex({
    listings,
    filters,
    cities,
    propertyTypes,
    favouriteIds,
}: Props) {
    const [form, setForm] = useState<ListingFilters>({
        ...EMPTY,
        ...filters,
        verified:
            filters.verified === true || filters.verified === undefined
                ? filters.verified
                : Boolean(filters.verified),
    });

    const [filtersOpen, setFiltersOpen] = useState(false);
    const [isUpdating, setIsUpdating] = useState(false);
    const [viewMode, setViewMode] = useState<'list' | 'grid'>('list');
    const listingGridClass =
        viewMode === 'grid'
            ? 'grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4'
            : 'grid grid-cols-1 gap-3';

    // Apply filter changes to the URL (server-side filtering, no page reload state loss).
    useEffect(() => {
        const handle = setTimeout(() => {
            const current = new URLSearchParams(
                window.location.search,
            ).toString();
            const params = Object.fromEntries(
                Object.entries(form).filter(
                    ([, value]) =>
                        value !== undefined &&
                        value !== null &&
                        value !== '' &&
                        value !== false,
                ),
            );
            if (
                new URLSearchParams(
                    params as Record<string, string>,
                ).toString() === current
            ) {
                return;
            }
            router.get('/listings', params, {
                preserveState: true,
                preserveScroll: true,
                replace: true,
                only: ['listings', 'filters'],
                onStart: () => setIsUpdating(true),
                onFinish: () => setIsUpdating(false),
            });
        }, 300);
        return () => clearTimeout(handle);
    }, [form]);

    function update<K extends keyof ListingFilters>(
        key: K,
        value: ListingFilters[K] | '',
    ) {
        setForm((previous) => ({
            ...previous,
            [key]: value === '' ? undefined : value,
        }));
    }

    function goToPage(page: number) {
        router.get(
            withPage(page),
            {},
            {
                preserveState: true,
                only: ['listings', 'filters'],
                onStart: () => setIsUpdating(true),
                onFinish: () => setIsUpdating(false),
            },
        );
    }

    return (
        <>
            <Head title="Rentals in Lusaka & Ndola">
                <meta
                    name="description"
                    content="Browse verified and unverified rental properties in Lusaka and Ndola. No agents, no commission."
                />
            </Head>

            <h1 className="sr-only">Rental properties in Lusaka &amp; Ndola</h1>

            <div className="mb-3 flex items-center justify-between gap-3">
                <BackButton />
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() =>
                        setViewMode((current) =>
                            current === 'grid' ? 'list' : 'grid',
                        )
                    }
                    aria-label={`Switch to ${viewMode === 'grid' ? 'list' : 'grid'} view`}
                    aria-pressed={viewMode === 'grid'}
                >
                    {viewMode === 'grid' ? (
                        <List className="size-4" />
                    ) : (
                        <LayoutGrid className="size-4" />
                    )}
                    {viewMode === 'grid' ? 'List view' : 'Grid view'}
                </Button>
            </div>

            <div className="lg:grid lg:grid-cols-[240px_1fr] lg:gap-6">
                <aside
                    className="mb-4 rounded-xl border p-4 lg:sticky lg:top-18 lg:mb-0 lg:self-start"
                    aria-label="Filters"
                >
                    <div className="flex items-center justify-between lg:hidden">
                        <h2 className="font-semibold">Filters</h2>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setFiltersOpen((o) => !o)}
                            aria-expanded={filtersOpen}
                        >
                            {filtersOpen ? 'Hide' : 'Show filters'}
                        </Button>
                    </div>
                    <div
                        className={
                            filtersOpen
                                ? 'mt-3 space-y-4'
                                : 'mt-3 hidden space-y-4 lg:block'
                        }
                    >
                        <div className="flex justify-end">
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={() => setForm(EMPTY)}
                            >
                                Clear
                            </Button>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="q">Search</Label>
                            <Input
                                id="q"
                                value={form.q ?? ''}
                                onChange={(e) => update('q', e.target.value)}
                                placeholder="Area, e.g. Kabulonga"
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="city">City</Label>
                            <select
                                id="city"
                                className={selectClass}
                                value={form.city ?? ''}
                                onChange={(e) => update('city', e.target.value)}
                            >
                                <option value="">Any</option>
                                {cities.map((city) => (
                                    <option key={city} value={city}>
                                        {city}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="grid grid-cols-2 gap-2">
                            <div className="grid gap-2">
                                <Label htmlFor="min_price">Min K</Label>
                                <Input
                                    id="min_price"
                                    type="number"
                                    min={0}
                                    value={form.min_price ?? ''}
                                    onChange={(e) =>
                                        update(
                                            'min_price',
                                            e.target.value
                                                ? Number(e.target.value)
                                                : '',
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="max_price">Max K</Label>
                                <Input
                                    id="max_price"
                                    type="number"
                                    min={0}
                                    value={form.max_price ?? ''}
                                    onChange={(e) =>
                                        update(
                                            'max_price',
                                            e.target.value
                                                ? Number(e.target.value)
                                                : '',
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="bedrooms">Bedrooms</Label>
                            <select
                                id="bedrooms"
                                className={selectClass}
                                value={form.bedrooms ?? ''}
                                onChange={(e) =>
                                    update(
                                        'bedrooms',
                                        e.target.value
                                            ? Number(e.target.value)
                                            : '',
                                    )
                                }
                            >
                                <option value="">Any</option>
                                {[1, 2, 3, 4].map((n) => (
                                    <option key={n} value={n}>
                                        {n}+
                                    </option>
                                ))}
                            </select>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="property_type">Type</Label>
                            <select
                                id="property_type"
                                className={selectClass}
                                value={form.property_type ?? ''}
                                onChange={(e) =>
                                    update('property_type', e.target.value)
                                }
                            >
                                <option value="">Any</option>
                                {propertyTypes.map((type) => (
                                    <option key={type.value} value={type.value}>
                                        {type.label}
                                    </option>
                                ))}
                            </select>
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={form.verified === true}
                                onChange={(e) =>
                                    update('verified', e.target.checked)
                                }
                            />
                            Verified only
                        </label>
                    </div>
                </aside>

                <section aria-busy={isUpdating}>
                    <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <p
                            className="flex items-center gap-2 text-sm text-muted-foreground"
                            aria-live="polite"
                        >
                            <span>
                                {listings.total} listing
                                {listings.total === 1 ? '' : 's'}
                            </span>
                            {isUpdating && (
                                <span className="inline-flex items-center gap-1 rounded-full bg-muted px-2 py-0.5 text-xs font-medium text-foreground">
                                    <Spinner className="size-3" /> Updating...
                                </span>
                            )}
                        </p>
                        <select
                            className={`${selectClass} w-44`}
                            aria-label="Sort"
                            value={form.sort ?? 'recommended'}
                            onChange={(e) => update('sort', e.target.value)}
                        >
                            <option value="recommended">Recommended</option>
                            <option value="newest">Newest</option>
                            <option value="price_asc">
                                Price: low to high
                            </option>
                            <option value="price_desc">
                                Price: high to low
                            </option>
                        </select>
                    </div>

                    {isUpdating && listings.data.length === 0 ? (
                        <div className={listingGridClass}>
                            {Array.from({ length: 6 }).map((_, index) => (
                                <ListingCardSkeleton key={index} />
                            ))}
                        </div>
                    ) : listings.data.length === 0 ? (
                        <div className="rounded-xl border border-dashed p-12 text-center">
                            <p className="font-medium">No listings match</p>
                            <p className="text-sm text-muted-foreground">
                                Try clearing filters or widening your price
                                range.
                            </p>
                        </div>
                    ) : (
                        <div
                            className={`${listingGridClass} transition-opacity duration-150 ${isUpdating ? 'pointer-events-none opacity-60' : ''}`}
                        >
                            {listings.data.map((listing) => (
                                <ListingCard
                                    key={listing.id}
                                    listing={listing}
                                    isFavourite={favouriteIds.includes(
                                        listing.id,
                                    )}
                                    viewMode={viewMode}
                                />
                            ))}
                        </div>
                    )}

                    {listings.last_page > 1 && (
                        <nav
                            className="mt-6 flex flex-wrap items-center justify-center gap-2"
                            aria-label="Pages"
                        >
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={
                                    isUpdating || listings.current_page <= 1
                                }
                                onClick={() =>
                                    goToPage(listings.current_page - 1)
                                }
                            >
                                {isUpdating && <Spinner className="size-3.5" />}
                                Previous
                            </Button>
                            <span className="text-sm text-muted-foreground">
                                Page {listings.current_page} of{' '}
                                {listings.last_page}
                            </span>
                            <Button
                                variant="outline"
                                size="sm"
                                disabled={
                                    isUpdating ||
                                    listings.current_page >= listings.last_page
                                }
                                onClick={() =>
                                    goToPage(listings.current_page + 1)
                                }
                            >
                                Next
                                {isUpdating && <Spinner className="size-3.5" />}
                            </Button>
                        </nav>
                    )}
                </section>
            </div>
        </>
    );

    function withPage(page: number): string {
        const params = new URLSearchParams(window.location.search);
        params.set('page', String(page));
        return `/listings?${params.toString()}`;
    }
}
