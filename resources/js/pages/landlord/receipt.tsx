import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';

type Props = {
    payment: {
        receipt_number: string; amount: number; currency: string; purpose: string; status: string;
        provider: string; provider_reference: string; paid_at: string | null; refunded_at: string | null;
    };
};

export default function Receipt({ payment }: Props) {
    return (
        <>
            <Head title={`Receipt ${payment.receipt_number}`} />
            <div className="mx-auto max-w-md space-y-4 p-4 print:p-0">
                <Heading title="Receipt" description={payment.receipt_number} />
                <dl className="space-y-2 rounded-xl border p-4 text-sm">
                    <Row label="Amount" value={`${payment.currency} ${payment.amount.toLocaleString()}`} />
                    <Row label="Purpose" value={payment.purpose.replace(/_/g, ' ')} />
                    <Row label="Status" value={payment.status} />
                    <Row label="Provider" value={payment.provider} />
                    <Row label="Reference" value={payment.provider_reference} />
                    <Row label="Paid at" value={payment.paid_at ? new Date(payment.paid_at).toLocaleString() : '—'} />
                    {payment.refunded_at && <Row label="Refunded at" value={new Date(payment.refunded_at).toLocaleString()} />}
                </dl>
                <p className="text-xs text-muted-foreground">Nyumba · Lusaka &amp; Ndola · no commission on tenancy.</p>
            </div>
        </>
    );
}

function Row({ label, value }: { label: string; value: string }) {
    return <div className="flex justify-between gap-4"><dt className="text-muted-foreground">{label}</dt><dd className="text-right font-medium">{value}</dd></div>;
}
