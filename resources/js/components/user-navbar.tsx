import { Link, router, usePage } from '@inertiajs/react';
import { Heart, LayoutGrid, LogOut, Menu } from 'lucide-react';
import { useState } from 'react';
import ListingController from '@/actions/App/Http/Controllers/Landlord/ListingController';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import UserSideNavigation from '@/components/user-side-navigation';
import { dashboard, home, logout } from '@/routes';
import { login, register } from '@/routes';
import favourites from '@/routes/favourites';
import filament from '@/routes/filament';
import { edit } from '@/routes/profile';
import type { Auth } from '@/types';

const adminNavigationItems = [
    { title: 'Admin Dashboard', href: filament.admin.pages.dashboard.url() },
    {
        title: 'Audit Logs',
        href: filament.admin.resources.auditLogs.index.url(),
    },
    { title: 'Listings', href: filament.admin.resources.listings.index.url() },
    { title: 'Payments', href: filament.admin.resources.payments.index.url() },
    { title: 'Reports', href: filament.admin.resources.reports.index.url() },
    { title: 'Users', href: filament.admin.resources.users.index.url() },
    {
        title: 'Verification queue',
        href: filament.admin.resources.verificationRequests.index.url(),
    },
];

export default function UserNavbar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const user = auth.user;
    const isAdmin = user?.role === 'admin';
    const isVerifier = user?.is_verifier === true;
    const [guestMenuOpen, setGuestMenuOpen] = useState(false);
    const [adminMenuOpen, setAdminMenuOpen] = useState(false);
    const [loggingOut, setLoggingOut] = useState(false);

    const logoutNow = () => {
        setLoggingOut(true);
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
        <header className="sticky top-0 z-40 border-b bg-background/95 backdrop-blur">
            <div className="mx-auto flex h-14 w-full max-w-6xl items-center gap-3 px-4">
                <Link
                    href={home()}
                    prefetch
                    className="flex items-center gap-2 font-semibold"
                >
                    <AppLogo />
                </Link>

                <nav
                    aria-label="Primary navigation"
                    className="hidden items-center gap-3 lg:flex"
                >
                    <Link
                        href={home()}
                        prefetch
                        className="flex items-center gap-1.5 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <LayoutGrid className="size-4" />
                        Browse
                    </Link>
                </nav>

                {isAdmin && (
                    <nav
                        aria-label="Admin navigation"
                        className="hidden items-center gap-0.5 xl:flex"
                    >
                        {adminNavigationItems.map((item) => (
                            <a
                                key={item.title}
                                href={item.href}
                                className="rounded-md px-1.5 py-1 text-xs whitespace-nowrap text-muted-foreground hover:bg-muted hover:text-foreground"
                            >
                                {item.title}
                            </a>
                        ))}
                    </nav>
                )}

                <div className="flex-1" />

                {user && (
                    <Link
                        href={favourites.index()}
                        prefetch
                        className="rounded-full p-2 hover:bg-muted"
                        aria-label="Saved"
                    >
                        <Heart className="size-4" />
                    </Link>
                )}

                <div className="hidden items-center gap-2 lg:flex">
                    {user ? (
                        <>
                            <Button variant="outline" size="sm" asChild>
                                <Link href={ListingController.index()} prefetch>
                                    My listings
                                </Link>
                            </Button>
                            {isAdmin && (
                                <Button
                                    variant="outline"
                                    size="sm"
                                    asChild
                                    className="xl:hidden"
                                >
                                    <a href={adminNavigationItems[0].href}>
                                        Admin Dashboard
                                    </a>
                                </Button>
                            )}
                            {!isAdmin && (
                                <>
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={dashboard()} prefetch>
                                            Dashboard
                                        </Link>
                                    </Button>
                                    <Button variant="outline" size="sm" asChild>
                                        <Link href={edit()} prefetch>
                                            Profile &amp; settings
                                        </Link>
                                    </Button>
                                </>
                            )}
                            {isVerifier && !isAdmin && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href="/verifier" prefetch>
                                        Verifier
                                    </Link>
                                </Button>
                            )}
                            <Button
                                variant="ghost"
                                size="sm"
                                disabled={loggingOut}
                                onClick={logoutNow}
                                data-test="logout-button"
                            >
                                {loggingOut ? (
                                    <Spinner className="size-4" />
                                ) : (
                                    <LogOut className="size-4" />
                                )}
                                {loggingOut ? 'Logging out...' : 'Log out'}
                            </Button>
                        </>
                    ) : (
                        <>
                            <Button variant="ghost" size="sm" asChild>
                                <Link href={login()} prefetch>
                                    Log in
                                </Link>
                            </Button>
                            <Button size="sm" asChild>
                                <Link href={register()} prefetch>
                                    Sign up
                                </Link>
                            </Button>
                        </>
                    )}
                </div>

                {user && !isAdmin ? (
                    <UserSideNavigation />
                ) : (
                    <Sheet
                        open={isAdmin ? adminMenuOpen : guestMenuOpen}
                        onOpenChange={
                            isAdmin ? setAdminMenuOpen : setGuestMenuOpen
                        }
                    >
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
                            <SheetTitle className="sr-only">
                                {isAdmin ? 'Admin menu' : 'Menu'}
                            </SheetTitle>
                            <nav className="mt-6 flex flex-col gap-1">
                                {isAdmin ? (
                                    adminNavigationItems.map((item) => (
                                        <a
                                            key={item.title}
                                            href={item.href}
                                            onClick={() =>
                                                setAdminMenuOpen(false)
                                            }
                                            className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                                        >
                                            {item.title}
                                        </a>
                                    ))
                                ) : (
                                    <>
                                        <Link
                                            href={home()}
                                            onClick={() =>
                                                setGuestMenuOpen(false)
                                            }
                                            className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                                        >
                                            Browse
                                        </Link>
                                        <Link
                                            href={login()}
                                            onClick={() =>
                                                setGuestMenuOpen(false)
                                            }
                                            className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                                        >
                                            Log in
                                        </Link>
                                        <Link
                                            href={register()}
                                            onClick={() =>
                                                setGuestMenuOpen(false)
                                            }
                                            className="rounded-md px-3 py-2 text-sm hover:bg-muted"
                                        >
                                            Sign up
                                        </Link>
                                    </>
                                )}
                            </nav>
                        </SheetContent>
                    </Sheet>
                )}
            </div>
        </header>
    );
}
