import { Form, Head, router } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { UnverifiedBadge, VerifiedBadge } from '@/components/verified-badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

type Doc = { kind: string; original_name: string; url: string };
type Request = {
    id: number;
    status: string;
    status_label: string;
    assigned_verifier: string | null;
    checklist: Record<string, boolean> | null;
    documents: Doc[];
    notes: string | null;
    rejection_reason: string | null;
    verified_from: string | null;
    verified_until: string | null;
};
type Props = {
    listing: {
        id: number;
        title: string;
        slug: string;
        status: string;
        verified_until: string | null;
    };
    request: Request | null;
    payment: {
        receipt_number: string;
        amount: number;
        status: string;
        provider_reference: string;
    } | null;
    fee: number;
    renewalFee: number;
    validityDays: number;
    checklistItems: Record<string, string>;
};

const OPEN = ['pending_payment', 'paid', 'assigned', 'in_review'];

export default function Verification({
    listing,
    request,
    payment,
    fee,
    validityDays,
    checklistItems,
}: Props) {
    const [pendingAction, setPendingAction] = useState<
        'pay' | 'request' | 'renew' | null
    >(null);
    const verified = listing.status === 'verified';
    const expired = listing.status === 'expired';
    const open = request ? OPEN.includes(request.status) : false;
    const busy = pendingAction !== null;

    return (
        <>
            <Head title={`Verification: ${listing.title}`} />
            <div className="mx-auto max-w-2xl space-y-6 p-4">
                <Heading
                    title="Verified badge"
                    description="A field check confirms ownership and the property details."
                />
                <div className="flex items-center justify-between rounded-xl border p-4">
                    <div>
                        <p className="font-medium">{listing.title}</p>
                        <p className="text-sm text-muted-foreground">
                            Valid {validityDays} days after approval, then
                            renewed.
                        </p>
                    </div>
                    {verified ? <VerifiedBadge /> : <UnverifiedBadge />}
                </div>

                {verified && listing.verified_until && (
                    <p className="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
                        Verified until{' '}
                        {new Date(listing.verified_until).toDateString()}.
                    </p>
                )}
                {expired && (
                    <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                        Your verification has expired. Renew to restore the
                        badge.
                    </p>
                )}

                {request && (
                    <section className="space-y-3 rounded-xl border p-4">
                        <h2 className="font-semibold">Verification request</h2>
                        <p className="text-sm">
                            Status:{' '}
                            <span className="font-medium">
                                {request.status_label}
                            </span>
                            {request.assigned_verifier &&
                                ` · Verifier: ${request.assigned_verifier}`}
                        </p>
                        {request.status === 'rejected' &&
                            request.rejection_reason && (
                                <p className="rounded-lg bg-red-50 p-2 text-sm text-red-800">
                                    Reason: {request.rejection_reason}
                                </p>
                            )}
                        {payment && (
                            <p className="text-sm text-muted-foreground">
                                Payment K{payment.amount}: {payment.status} ·
                                Receipt {payment.receipt_number}
                            </p>
                        )}

                        {request.status === 'pending_payment' && (
                            <Button
                                disabled={busy}
                                onClick={() =>
                                    router.post(
                                        `/landlord/listings/${listing.id}/verification/pay`,
                                        {},
                                        {
                                            onStart: () =>
                                                setPendingAction('pay'),
                                            onFinish: () =>
                                                setPendingAction(null),
                                        },
                                    )
                                }
                            >
                                {pendingAction === 'pay' && <Spinner />}
                                {pendingAction === 'pay'
                                    ? 'Processing payment...'
                                    : `Pay K${fee} verification fee`}
                            </Button>
                        )}

                        {open && request.status !== 'pending_payment' && (
                            <div className="space-y-2 border-t pt-3">
                                <p className="text-sm font-medium">Documents</p>
                                <p className="text-xs text-muted-foreground">
                                    Stored privately; only you, assigned
                                    verifiers and admins can open them via a
                                    time-limited link.
                                </p>
                                <Form
                                    action={`/verification/${request.id}/documents`}
                                    method="post"
                                    resetOnSuccess
                                    className="grid gap-2 sm:grid-cols-[1fr_auto_auto]"
                                >
                                    {({ processing, progress }) => (
                                        <>
                                            <select
                                                name="kind"
                                                className="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                            >
                                                <option value="ownership_proof">
                                                    Ownership proof
                                                </option>
                                                <option value="landlord_id">
                                                    Landlord ID
                                                </option>
                                                <option value="geotagged_photo">
                                                    Geotagged photo
                                                </option>
                                                <option value="other">
                                                    Other
                                                </option>
                                            </select>
                                            <Input
                                                type="file"
                                                name="document"
                                                accept="image/*,application/pdf"
                                                required
                                                className="h-9"
                                            />
                                            <Button
                                                type="submit"
                                                variant="outline"
                                                disabled={processing}
                                            >
                                                {processing && <Spinner />}
                                                {processing
                                                    ? progress?.percentage
                                                        ? `Uploading ${Math.round(progress.percentage)}%`
                                                        : 'Uploading...'
                                                    : 'Upload'}
                                            </Button>
                                        </>
                                    )}
                                </Form>
                                <ul className="space-y-1 text-sm">
                                    {request.documents.map((doc, i) => (
                                        <li
                                            key={i}
                                            className="flex items-center justify-between"
                                        >
                                            <span>
                                                {doc.original_name}{' '}
                                                <span className="text-muted-foreground">
                                                    ({doc.kind})
                                                </span>
                                            </span>
                                            <a
                                                className="underline"
                                                href={doc.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                Open
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        )}

                        {request.checklist &&
                            Object.keys(request.checklist).length > 0 && (
                                <ul className="space-y-1 border-t pt-3 text-sm">
                                    {Object.entries(checklistItems).map(
                                        ([key, label]) => (
                                            <li
                                                key={key}
                                                className="flex items-center gap-2"
                                            >
                                                <span
                                                    className={
                                                        request.checklist?.[key]
                                                            ? 'text-emerald-600'
                                                            : 'text-muted-foreground'
                                                    }
                                                >
                                                    {request.checklist?.[key]
                                                        ? '✓'
                                                        : '○'}
                                                </span>
                                                {label}
                                            </li>
                                        ),
                                    )}
                                </ul>
                            )}
                    </section>
                )}

                {!open && !verified && (
                    <div className="space-y-2">
                        <Button
                            disabled={busy}
                            onClick={() =>
                                router.post(
                                    `/landlord/listings/${listing.id}/verification`,
                                    { renewal: expired },
                                    {
                                        onStart: () =>
                                            setPendingAction('request'),
                                        onFinish: () => setPendingAction(null),
                                    },
                                )
                            }
                        >
                            {pendingAction === 'request' && <Spinner />}
                            {pendingAction === 'request'
                                ? 'Submitting...'
                                : expired
                                  ? `Renew verification · K${fee}`
                                  : `Request verification · K${fee}`}
                        </Button>
                        <p className="text-xs text-muted-foreground">
                            Paid upfront. Refunded automatically if our checks
                            fail. No commission on your tenancy.
                        </p>
                    </div>
                )}
                {(verified || expired) && !open && (
                    <Button
                        variant="outline"
                        disabled={busy}
                        onClick={() =>
                            router.post(
                                `/landlord/listings/${listing.id}/verification`,
                                { renewal: true },
                                {
                                    onStart: () => setPendingAction('renew'),
                                    onFinish: () => setPendingAction(null),
                                },
                            )
                        }
                    >
                        {pendingAction === 'renew' && <Spinner />}
                        {pendingAction === 'renew'
                            ? 'Submitting...'
                            : `Renew verification · K${fee}`}
                    </Button>
                )}
            </div>
        </>
    );
}
