import * as React from 'react';
import { SidebarInset } from '@/components/ui/sidebar';
import { useNavigationStatus } from '@/hooks/use-navigation-status';
import { cn } from '@/lib/utils';
import type { AppVariant } from '@/types';

type Props = React.ComponentProps<'main'> & {
    variant?: AppVariant;
};

export function AppContent({
    variant = 'sidebar',
    children,
    className,
    ...props
}: Props) {
    const { isNavigating } = useNavigationStatus();

    if (variant === 'sidebar') {
        return (
            <SidebarInset
                className={cn(
                    'transition-opacity duration-150',
                    isNavigating && 'opacity-75',
                    className,
                )}
                aria-busy={isNavigating}
                {...props}
            >
                {children}
            </SidebarInset>
        );
    }

    return (
        <main
            className={cn(
                'mx-auto flex h-full w-full max-w-7xl flex-1 flex-col gap-4 rounded-xl transition-opacity duration-150',
                isNavigating && 'opacity-75',
                className,
            )}
            aria-busy={isNavigating}
            {...props}
        >
            {children}
        </main>
    );
}
