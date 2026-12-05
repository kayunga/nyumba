import { usePage } from '@inertiajs/react';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import BackButton from '@/components/back-button';
import { Breadcrumbs } from '@/components/breadcrumbs';
import UserNavbar from '@/components/user-navbar';
import type { AppLayoutProps, Auth } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    const { auth } = usePage<{ auth: Auth }>().props;

    if (auth.user?.role !== 'admin') {
        return (
            <div className="flex min-h-screen flex-col bg-background text-foreground">
                <UserNavbar />
                {breadcrumbs.length > 0 && (
                    <div className="mx-auto w-full max-w-7xl px-4 pt-3">
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    </div>
                )}
                <main className="mx-auto flex w-full max-w-7xl flex-1 flex-col gap-4 px-4 py-4">
                    <BackButton />
                    {children}
                </main>
            </div>
        );
    }

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <div className="px-4 pt-3">
                    <BackButton />
                </div>
                {children}
            </AppContent>
        </AppShell>
    );
}
