import { Link, router, usePage } from '@inertiajs/react';
import { Heart, LayoutGrid, LogOut, Menu } from 'lucide-react';
import { useState } from 'react';
import ListingController from '@/actions/App/Http/Controllers/Landlord/ListingController';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { dashboard, home, logout } from '@/routes';
import favourites from '@/routes/favourites';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';

export default function UserSideNavigation() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const user = auth.user;
    const [menuOpen, setMenuOpen] = useState(false);
    const [loggingOut, setLoggingOut] = useState(false);

    if (!user || user.role === 'admin') {
        return null;
    }

    const closeMenu = () => setMenuOpen(false);

    const logoutNow = () => {
        setLoggingOut(true);
        closeMenu();
        router.post(
            logout.url(),
            {},
            {
                onSuccess: () => router.flushAll(),
                onFinish: () => setLoggingOut(false),
            },
        );
    };

    return (
        <Sheet open={menuOpen} onOpenChange={setMenuOpen}>
            <SheetTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon"
                    className="lg:hidden"
                    aria-label="Open menu"
                    data-test="mobile-menu-button"
                >
                    <Menu className="size-5" />
                </Button>
            </SheetTrigger>
            <SheetContent side="right" className="w-72">
                <SheetTitle className="sr-only">Menu</SheetTitle>
                <nav
                    aria-label="User navigation"
                    className="mt-6 flex flex-col gap-1"
                >
                    <Link
                        href={home()}
                        prefetch
                        onClick={closeMenu}
                        className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                    >
                        <LayoutGrid className="mr-2 inline size-4" />
                        Browse
                    </Link>
                    <Link
                        href={favourites.index()}
                        prefetch
                        onClick={closeMenu}
                        className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                    >
                        <Heart className="mr-2 inline size-4" />
                        Saved
                    </Link>
                    <Link
                        href={ListingController.index()}
                        prefetch
                        onClick={closeMenu}
                        className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                    >
                        My listings
                    </Link>
                    <Link
                        href={dashboard()}
                        prefetch
                        onClick={closeMenu}
                        className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                    >
                        Dashboard
                    </Link>
                    {user.is_verifier && (
                        <Link
                            href="/verifier"
                            onClick={closeMenu}
                            className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                        >
                            Verifier
                        </Link>
                    )}
                    <Link
                        href={edit()}
                        prefetch
                        onClick={closeMenu}
                        className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                    >
                        Profile &amp; settings
                    </Link>
                    <button
                        type="button"
                        disabled={loggingOut}
                        onClick={logoutNow}
                        className="rounded-md px-3 py-2 text-left text-sm hover:bg-muted disabled:opacity-50"
                        data-test="mobile-logout-button"
                    >
                        {loggingOut ? (
                            <Spinner className="mr-2 inline size-4" />
                        ) : (
                            <LogOut className="mr-2 inline size-4" />
                        )}
                        {loggingOut ? 'Logging out...' : 'Log out'}
                    </button>
                </nav>
            </SheetContent>
        </Sheet>
    );
}
