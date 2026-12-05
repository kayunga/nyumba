import { usePage } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import BackButton from '@/components/back-button';
import UserNavbar from '@/components/user-navbar';
import { useNavigationStatus } from '@/hooks/use-navigation-status';

export default function PublicLayout({ children }: PropsWithChildren) {
    const { isNavigating } = useNavigationStatus();
    const { url } = usePage();
    const isListingBrowsePage = url.split('?')[0] === '/listings';

    return (
        <div className="flex min-h-screen flex-col bg-background text-foreground">
            <UserNavbar />

            <main
                className={`mx-auto w-full max-w-6xl flex-1 px-4 py-4 transition-opacity duration-150 ${isNavigating ? 'opacity-75' : 'opacity-100'}`}
                aria-busy={isNavigating}
            >
                {!isListingBrowsePage && (
                    <div className="mb-2">
                        <BackButton />
                    </div>
                )}
                {children}
            </main>

            <footer className="mt-8 border-t py-6 text-center text-xs text-muted-foreground">
                Unverified listings are posted by landlords and are not checked
                by us. Verified listings were physically inspected. Always visit
                the property before paying a deposit.
            </footer>
        </div>
    );
}
