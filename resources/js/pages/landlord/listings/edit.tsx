import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import ListingController from '@/actions/App/Http/Controllers/Landlord/ListingController';
import ListingPhotoController from '@/actions/App/Http/Controllers/Landlord/ListingPhotoController';
import ListingPublishController from '@/actions/App/Http/Controllers/Landlord/ListingPublishController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import ListingForm from '@/components/listing-form';
import PhotoUploader from '@/components/photo-uploader';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import TextLink from '@/components/text-link';
import { edit as editPhone } from '@/routes/phone';
import { notice as emailVerificationNotice } from '@/routes/verification';
import type { Auth, Listing, ListingFormOptions } from '@/types';

type Props = ListingFormOptions & { listing: Listing; maxPhotos: number };
type PendingAction = 'publish' | 'unpublish' | 'rented' | 'delete' | null;

export default function EditListing({ listing, maxPhotos, ...options }: Props) {
    const { auth, errors } = usePage<{
        auth: Auth;
        errors: Record<string, string>;
    }>().props;
    const [pendingAction, setPendingAction] = useState<PendingAction>(null);
    const isLive = ['unverified', 'pending_verification', 'verified'].includes(
        listing.status,
    );
    const canPublish =
        auth.user.email_verified_at !== null &&
        auth.user.phone_verified_at !== null;
    const busy = pendingAction !== null;

    return (
        <>
            <Head title={`Edit: ${listing.title}`} />
            <div className="mx-auto w-full max-w-2xl space-y-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <Heading
                        title={listing.title}
                        description="Edit your listing"
                    />
                    <Badge
                        variant={
                            listing.status === 'verified'
                                ? 'default'
                                : 'secondary'
                        }
                    >
                        {listing.status === 'unverified'
                            ? 'Live · Unverified'
                            : listing.status_label}
                    </Badge>
                </div>

                <section className="space-y-3 rounded-xl border p-4">
                    <h2 className="font-semibold">Publishing</h2>
                    {auth.user.email_verified_at === null && (
                        <p className="text-sm text-muted-foreground">
                            Verify your email address to publish.{' '}
                            <TextLink href={emailVerificationNotice().url}>
                                Verify your email
                            </TextLink>
                        </p>
                    )}
                    {auth.user.phone_verified_at === null && (
                        <p className="text-sm text-muted-foreground">
                            You need a verified phone number to publish.{' '}
                            <TextLink href={editPhone()}>
                                Verify your phone
                            </TextLink>
                        </p>
                    )}
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link
                                href={`/landlord/listings/${listing.id}/verification`}
                                prefetch
                            >
                                Verification
                            </Link>
                        </Button>
                        {!isLive && (
                            <Button
                                disabled={busy || !canPublish}
                                onClick={() =>
                                    router.post(
                                        ListingPublishController.store.url(
                                            listing.id,
                                        ),
                                        {},
                                        {
                                            preserveScroll: true,
                                            onStart: () =>
                                                setPendingAction('publish'),
                                            onFinish: () =>
                                                setPendingAction(null),
                                        },
                                    )
                                }
                            >
                                {pendingAction === 'publish' && <Spinner />}
                                {pendingAction === 'publish'
                                    ? 'Publishing...'
                                    : 'Publish (unverified)'}
                            </Button>
                        )}
                        {listing.status === 'unverified' && (
                            <Button
                                variant="outline"
                                disabled={busy}
                                onClick={() =>
                                    router.delete(
                                        ListingPublishController.destroy.url(
                                            listing.id,
                                        ),
                                        {
                                            preserveScroll: true,
                                            onStart: () =>
                                                setPendingAction('unpublish'),
                                            onFinish: () =>
                                                setPendingAction(null),
                                        },
                                    )
                                }
                            >
                                {pendingAction === 'unpublish' && <Spinner />}
                                {pendingAction === 'unpublish'
                                    ? 'Unpublishing...'
                                    : 'Unpublish'}
                            </Button>
                        )}
                        {isLive && (
                            <Button
                                variant="outline"
                                disabled={busy}
                                onClick={() =>
                                    router.post(
                                        ListingPublishController.rented.url(
                                            listing.id,
                                        ),
                                        {},
                                        {
                                            preserveScroll: true,
                                            onStart: () =>
                                                setPendingAction('rented'),
                                            onFinish: () =>
                                                setPendingAction(null),
                                        },
                                    )
                                }
                            >
                                {pendingAction === 'rented' && <Spinner />}
                                {pendingAction === 'rented'
                                    ? 'Updating...'
                                    : 'Mark as rented'}
                            </Button>
                        )}
                    </div>
                    <InputError message={errors.publish} />
                </section>

                <section className="space-y-3">
                    <h2 className="font-semibold">
                        Photos ({listing.photos?.length ?? 0}/{maxPhotos})
                    </h2>
                    <PhotoUploader
                        photos={listing.photos ?? []}
                        uploadUrl={ListingPhotoController.store.url(listing.id)}
                        deleteUrl={(photoId) =>
                            ListingPhotoController.destroy.url({
                                listing: listing.id,
                                photo: photoId,
                            })
                        }
                        remaining={maxPhotos - (listing.photos?.length ?? 0)}
                        error={errors.photos ?? errors['photos.0']}
                    />
                </section>

                <section className="space-y-3">
                    <h2 className="font-semibold">Details</h2>
                    <ListingForm
                        {...options}
                        listing={listing}
                        form={ListingController.update.form(listing.id)}
                        submitLabel="Save changes"
                    />
                </section>

                <section>
                    <Button
                        variant="destructive"
                        disabled={busy}
                        onClick={() => {
                            if (
                                confirm(
                                    'Delete this listing and its photos? This cannot be undone.',
                                )
                            ) {
                                router.delete(
                                    ListingController.destroy.url(listing.id),
                                    {
                                        onStart: () =>
                                            setPendingAction('delete'),
                                        onFinish: () => setPendingAction(null),
                                    },
                                );
                            }
                        }}
                    >
                        {pendingAction === 'delete' && <Spinner />}
                        {pendingAction === 'delete'
                            ? 'Deleting...'
                            : 'Delete listing'}
                    </Button>
                </section>
            </div>
        </>
    );
}
