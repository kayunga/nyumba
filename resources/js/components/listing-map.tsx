import { lazy, Suspense, useEffect, useState } from 'react';

const LeafletMap = lazy(() => import('@/components/leaflet-map'));

type Props = { latitude: number; longitude: number; label?: string };

/** Code-split and SSR-safe wrapper: Leaflet needs `window`, which SSR doesn't have. */
export default function ListingMap(props: Props) {
    const [mounted, setMounted] = useState(false);
    useEffect(() => setMounted(true), []);

    if (!mounted) {
        return <div className="h-[280px] w-full animate-pulse rounded-xl bg-muted" />;
    }

    return (
        <Suspense fallback={<div className="h-[280px] w-full animate-pulse rounded-xl bg-muted" />}>
            <LeafletMap {...props} />
        </Suspense>
    );
}
