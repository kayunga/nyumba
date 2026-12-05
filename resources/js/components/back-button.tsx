import { router, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { home } from '@/routes';

export default function BackButton() {
    const { url } = usePage();

    if (url.split('?')[0] === '/') {
        return null;
    }

    function goBack() {
        if (window.history.length > 1) {
            window.history.back();
            return;
        }

        router.visit(home());
    }

    return (
        <Button
            type="button"
            variant="ghost"
            size="sm"
            onClick={goBack}
            aria-label="Go back"
        >
            <ArrowLeft />
            Back
        </Button>
    );
}
