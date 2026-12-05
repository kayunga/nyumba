import { Link, usePage } from '@inertiajs/react';
import { BadgeCheck, Home, LayoutGrid, Search } from 'lucide-react';
import ListingController from '@/actions/App/Http/Controllers/Landlord/ListingController';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import publicListings from '@/routes/listings';
import type { Auth, NavItem } from '@/types';

const browseNavItem: NavItem = {
    title: 'Browse listings',
    href: publicListings.index({ query: { sort: 'recommended' } }),
    icon: Search,
};

const adminNavItems: NavItem[] = [
    {
        title: 'Admin Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const role = auth.user.role;
    const navItems: NavItem[] =
        role === 'admin'
            ? adminNavItems
            : [
                  browseNavItem,
                  {
                      title: 'My listings',
                      href: ListingController.index(),
                      icon: Home,
                  },
                  ...(auth.user.is_verifier
                      ? [
                            {
                                title: 'Verifier queue',
                                href: '/verifier',
                                icon: BadgeCheck,
                            },
                        ]
                      : []),
              ];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
