<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPhoneOtpRequest;
use App\Http\Requests\Auth\VerifyPhoneOtpRequest;
use App\Services\Sms\PhoneOtpService;
use App\Support\ZambianPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PhoneVerificationController extends Controller
{
    public function __construct(private readonly PhoneOtpService $otp) {}

    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/phone', [
            'phone' => $user->phone,
            'maskedPhone' => $user->phone ? ZambianPhone::mask($user->phone) : null,
            'isVerified' => $user->hasVerifiedPhone(),
            'codeSent' => $request->session()->get('phone_code_sent', false),
            'pendingPhone' => $request->session()->get('phone_pending'),
        ]);
    }

    public function send(SendPhoneOtpRequest $request): RedirectResponse
    {
        $this->otp->send($request->user(), $request->validated('phone'));

        return back()->with([
            'phone_code_sent' => true,
            'phone_pending' => $request->validated('phone'),
        ]);
    }

    public function verify(VerifyPhoneOtpRequest $request): RedirectResponse
    {
        $this->otp->verify($request->user(), $request->validated('code'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Phone number verified.')]);

        return to_route('phone.edit');
    }
}
