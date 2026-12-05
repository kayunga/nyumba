import AppLayout from '@/layouts/app-layout';
import AuthLayout from '@/layouts/auth-layout';
import PublicLayout from '@/layouts/public-layout';
import SettingsLayout from '@/layouts/settings/layout';

/** Shared between client (app.tsx) and server (ssr.tsx). */
export function resolveLayout(name: string) {
    switch (true) {
        case name.startsWith('auth/'):
            return AuthLayout;
        case name.startsWith('settings/'):
            return [AppLayout, SettingsLayout];
        case name.startsWith('listings/') || name === 'listings' || name === 'favourites' || name === 'dashboard':
            return PublicLayout;
        default:
            return AppLayout;
    }
}
