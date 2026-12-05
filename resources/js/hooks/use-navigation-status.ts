import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

export type NavigationStatus = {
    isNavigating: boolean;
    isMutating: boolean;
    showBusyIndicator: boolean;
    progress: number | null;
    label: string;
};

type ActiveVisitMeta = {
    isMutation: boolean;
};

const INITIAL_STATUS: NavigationStatus = {
    isNavigating: false,
    isMutating: false,
    showBusyIndicator: false,
    progress: null,
    label: 'Loading...',
};

/**
 * Tracks active non-prefetch Inertia visits so layouts and global UI can show
 * immediate feedback on slow mobile connections without flickering on instant visits.
 */
export function useNavigationStatus(): NavigationStatus {
    const [status, setStatus] = useState<NavigationStatus>(INITIAL_STATUS);
    const activeCountRef = useRef(0);
    const mutationCountRef = useRef(0);
    const delayTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const visitMapRef = useRef(new WeakMap<object, ActiveVisitMeta>());

    useEffect(() => {
        const clearDelayTimer = () => {
            if (delayTimerRef.current !== null) {
                clearTimeout(delayTimerRef.current);
                delayTimerRef.current = null;
            }
        };

        const syncState = (progress: number | null, immediateBusy: boolean) => {
            const isNavigating = activeCountRef.current > 0;
            const isMutating = mutationCountRef.current > 0;

            if (!isNavigating) {
                clearDelayTimer();
                setStatus(INITIAL_STATUS);
                return;
            }

            const label =
                progress !== null
                    ? `Uploading ${Math.round(progress)}%...`
                    : isMutating
                      ? 'Saving...'
                      : 'Loading...';

            setStatus((prev) => ({
                isNavigating: true,
                isMutating,
                showBusyIndicator: prev.showBusyIndicator || immediateBusy,
                progress,
                label,
            }));

            if (!immediateBusy && delayTimerRef.current === null) {
                delayTimerRef.current = setTimeout(() => {
                    delayTimerRef.current = null;
                    if (activeCountRef.current > 0) {
                        setStatus((prev) => ({
                            ...prev,
                            showBusyIndicator: true,
                        }));
                    }
                }, 140);
            }
        };

        const offStart = router.on('start', (event) => {
            const visit = (event as CustomEvent).detail?.visit;
            if (!visit || visit.prefetch || visit.showProgress === false) {
                return;
            }

            const isMutation =
                typeof visit.method === 'string' &&
                visit.method.toLowerCase() !== 'get';

            if (typeof visit === 'object') {
                visitMapRef.current.set(visit, { isMutation });
            }

            activeCountRef.current += 1;
            if (isMutation) {
                mutationCountRef.current += 1;
            }

            syncState(null, isMutation);
        });

        const offProgress = router.on('progress', (event) => {
            if (activeCountRef.current <= 0) {
                return;
            }
            const progress = (event as CustomEvent).detail?.progress;
            const percentage =
                typeof progress?.percentage === 'number'
                    ? progress.percentage
                    : null;
            if (percentage !== null) {
                syncState(percentage, true);
            }
        });

        const offFinish = router.on('finish', (event) => {
            const visit = (event as CustomEvent).detail?.visit;
            if (!visit || visit.prefetch || visit.showProgress === false) {
                return;
            }

            const meta =
                typeof visit === 'object'
                    ? visitMapRef.current.get(visit)
                    : undefined;
            const wasMutation =
                meta?.isMutation ??
                (typeof visit.method === 'string' &&
                    visit.method.toLowerCase() !== 'get');

            activeCountRef.current = Math.max(0, activeCountRef.current - 1);
            if (wasMutation) {
                mutationCountRef.current = Math.max(
                    0,
                    mutationCountRef.current - 1,
                );
            }

            syncState(null, false);
        });

        return () => {
            clearDelayTimer();
            offStart();
            offProgress();
            offFinish();
        };
    }, []);

    return status;
}
