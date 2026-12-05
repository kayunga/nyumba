<?php

namespace App\Http\Controllers\Verification;

use App\Http\Controllers\Controller;
use App\Models\VerificationRequest;
use App\Services\Verification\VerificationDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerificationDocumentController extends Controller
{
    /** Landlord (owner) or staff uploads a document to their own request. */
    public function store(Request $request, VerificationRequest $verification, VerificationDocuments $documents): RedirectResponse
    {
        $user = $request->user();
        $isStaff = $user->isVerifier();

        abort_unless($isStaff || $verification->user_id === $user->id, 403);
        abort_unless($verification->status->isOpen(), 422, 'This request is no longer accepting documents.');

        $validated = $request->validate([
            'document' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
            'kind' => ['required', 'in:'.implode(',', VerificationDocuments::KINDS)],
        ]);

        $documents->store($verification, $validated['document'], $validated['kind'], $user->id);

        return back();
    }

    /** Signed, time-limited download. Never public. */
    public function download(Request $request, string $document): StreamedResponse
    {
        $user = $request->user();
        $path = base64_decode($document, true);

        abort_if($path === false || ! str_starts_with($path, 'verification-documents/'), 404);

        $requestId = (int) explode('/', $path)[1];
        $verification = VerificationRequest::findOrFail($requestId);

        $isStaff = $user?->isVerifier() ?? false;
        abort_unless($isStaff || $verification->user_id === $user?->id, 403);

        abort_unless(Storage::disk(VerificationDocuments::disk())->exists($path), 404);

        // The route runs behind the `signed` middleware; reject anything that lost it.
        abort_unless($request->hasValidSignature(), 403);

        return Storage::disk(VerificationDocuments::disk())->download($path);
    }
}
