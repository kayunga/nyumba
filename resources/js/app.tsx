import { createInertiaApp } from '@inertiajs/react';
import { NavigationFeedback } from '@/components/navigation-feedback';
import { Toaster } from '@/components/ui/sonner';
import { TooltipProvider } from '@/components/ui/tooltip';
import { initializeTheme } from '@/hooks/use-appearance';
import { resolveLayout } from '@/layouts/resolve-layout';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: resolveLayout,
    strictMode: true,
    withApp(app) {
        return (
            <TooltipProvider delayDuration={0}>
                <NavigationFeedback />
                {app}
                <Toaster />
            </TooltipProvider>
        );
    },
    progress: {
        delay: 100,
        color: '#10b981',
        includeCSS: true,
        showSpinner: false,
    },
});

// This will set light / dark mode on load...
initializeTheme();
