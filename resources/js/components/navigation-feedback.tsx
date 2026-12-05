import { Spinner } from '@/components/ui/spinner';
import { useNavigationStatus } from '@/hooks/use-navigation-status';

/**
 * High-visibility loading bar and mobile-friendly status pill for Inertia navigation & form submits.
 */
export function NavigationFeedback() {
    const { isNavigating, showBusyIndicator, progress, label } =
        useNavigationStatus();

    if (!isNavigating) {
        return null;
    }

    return (
        <>
            {/* Top high-contrast progress track visible even on small mobile screens */}
            <div
                aria-hidden="true"
                className="pointer-events-none fixed inset-x-0 top-0 z-50 h-1 overflow-hidden bg-emerald-500/20"
            >
                {progress !== null ? (
                    <div
                        className="h-full bg-emerald-500 transition-[width] duration-150 ease-out"
                        style={{
                            width: `${Math.min(100, Math.max(5, progress))}%`,
                        }}
                    />
                ) : (
                    <div className="h-full w-2/5 animate-[nyumba-indeterminate_1.1s_ease-in-out_infinite] rounded-full bg-emerald-500 shadow-[0_0_8px_#10b981]" />
                )}
            </div>

            {/* Floating status pill for slower requests & form submissions */}
            {showBusyIndicator && (
                <div
                    role="status"
                    aria-live="polite"
                    className="pointer-events-none fixed bottom-5 left-1/2 z-50 flex -translate-x-1/2 animate-in items-center gap-2 rounded-full border border-border/80 bg-foreground/95 px-4 py-2 text-xs font-medium text-background shadow-lg backdrop-blur-sm duration-150 fade-in slide-in-from-bottom-2"
                >
                    <Spinner className="size-3.5 text-emerald-400" />
                    <span>{label}</span>
                </div>
            )}
        </>
    );
}
