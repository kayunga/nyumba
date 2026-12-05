import { Head } from '@inertiajs/react';
import ListingController from '@/actions/App/Http/Controllers/Landlord/ListingController';
import Heading from '@/components/heading';
import ListingForm from '@/components/listing-form';
import type { ListingFormOptions } from '@/types';

export default function CreateListing(options: ListingFormOptions) {
    return (
        <>
            <Head title="New listing" />
            <div className="mx-auto w-full max-w-2xl space-y-6 p-4">
                <Heading
                    title="New listing"
                    description="Fill in the details. You'll add photos and publish on the next step."
                />
                <ListingForm
                    {...options}
                    form={ListingController.store.form()}
                    submitLabel="Save and continue"
                />
            </div>
        </>
    );
}
