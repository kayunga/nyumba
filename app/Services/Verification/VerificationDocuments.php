<?php

namespace App\Services\Verification;

use App\Models\VerificationRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class VerificationDocuments
{
    public static function disk(): string
    {
        return config('verification.document_disk', 'private');
    }

    public const KINDS = ['ownership_proof', 'landlord_id', 'geotagged_photo', 'other'];

    /**
     * Store an uploaded document on the PRIVATE disk. Never in a public bucket.
     */
    /**
     * @return array<string, mixed>
     */
    public function store(VerificationRequest $request, UploadedFile $file, string $kind, ?int $by = null): array
    {
        $path = $file->storeAs(
            "verification-documents/{$request->id}",
            Str::uuid().'.'.strtolower($file->extension()),
            ['disk' => self::disk()],
        );

        $documents = $request->documents ?? [];
        $documents[] = [
            'kind' => in_array($kind, self::KINDS, true) ? $kind : 'other',
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
            'uploaded_by' => $by,
            'uploaded_at' => now()->toIso8601String(),
        ];

        $request->forceFill(['documents' => array_values($documents)])->save();

        return end($documents);
    }

    /**
     * Temporary signed URL. Valid 10 minutes.
     */
    public static function signedUrl(string $documentPath): string
    {
        return URL::temporarySignedRoute(
            'verification.documents.download',
            now()->addMinutes(10),
            ['document' => base64_encode($documentPath)],
        );
    }

    public static function read(string $documentPath): ?string
    {
        return Storage::disk(self::disk())->get($documentPath);
    }
}
