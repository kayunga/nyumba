import { Form, Head } from '@inertiajs/react';
import PhoneVerificationController from '@/actions/App/Http/Controllers/Auth/PhoneVerificationController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { edit } from '@/routes/phone';

type Props = {
    phone: string | null;
    maskedPhone: string | null;
    isVerified: boolean;
    codeSent: boolean;
    pendingPhone: string | null;
};

export default function Phone({
    maskedPhone,
    isVerified,
    codeSent,
    pendingPhone,
}: Props) {
    return (
        <>
            <Head title="Phone verification" />
            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Phone number"
                    description="A verified phone number lets you publish listings."
                />

                {isVerified && (
                    <p className="text-sm font-medium text-green-600">
                        Verified: {maskedPhone}
                    </p>
                )}

                {codeSent ? (
                    <Form
                        {...PhoneVerificationController.verify.form()}
                        className="space-y-4"
                        resetOnSuccess
                    >
                        {({ errors, processing }) => (
                            <>
                                <p className="text-sm text-muted-foreground">
                                    We sent a 6-digit code to {pendingPhone}.
                                </p>
                                <div className="grid gap-2">
                                    <Label htmlFor="code">
                                        Verification code
                                    </Label>
                                    <Input
                                        id="code"
                                        name="code"
                                        inputMode="numeric"
                                        autoComplete="one-time-code"
                                        maxLength={6}
                                        required
                                        autoFocus
                                    />
                                    <InputError message={errors.code} />
                                </div>
                                <Button
                                    disabled={processing}
                                    data-test="verify-phone-button"
                                >
                                    {processing && <Spinner />}
                                    {processing ? 'Verifying...' : 'Verify'}
                                </Button>
                            </>
                        )}
                    </Form>
                ) : (
                    <Form
                        {...PhoneVerificationController.send.form()}
                        className="space-y-4"
                    >
                        {({ errors, processing }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="phone">
                                        {isVerified
                                            ? 'Change number'
                                            : 'Mobile number'}
                                    </Label>
                                    <Input
                                        id="phone"
                                        name="phone"
                                        type="tel"
                                        inputMode="tel"
                                        autoComplete="tel"
                                        placeholder="0977 123 456"
                                        required
                                    />
                                    <InputError message={errors.phone} />
                                </div>
                                <Button
                                    disabled={processing}
                                    data-test="send-code-button"
                                >
                                    {processing && <Spinner />}
                                    {processing ? 'Sending...' : 'Send code'}
                                </Button>
                            </>
                        )}
                    </Form>
                )}
            </div>
        </>
    );
}

Phone.layout = {
    breadcrumbs: [{ title: 'Phone verification', href: edit() }],
};
