<?php

use App\Enums\Role;
use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\FavouriteController;
use App\Http\Controllers\Landlord\DashboardController;
use App\Http\Controllers\Landlord\ListingController;
use App\Http\Controllers\Landlord\ListingPhotoController;
use App\Http\Controllers\Landlord\ListingPublishController;
use App\Http\Controllers\Landlord\PaymentReceiptController;
use App\Http\Controllers\Public\ListingContactController;
use App\Http\Controllers\Public\ListingSearchController;
use App\Http\Controllers\Public\ListingShowController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Verification\VerificationController;
use App\Http\Controllers\Verification\VerificationDocumentController;
use App\Http\Controllers\Webhooks\PaymentWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

Route::get('/', [ListingSearchController::class, 'index'])->name('home');
Route::get('listings', [ListingSearchController::class, 'index'])->middleware('throttle:120,1')->name('listings.index');
Route::get('listings/{listing:slug}', ListingShowController::class)->name('listings.show');
Route::post('listings/{listing:slug}/report', [ReportController::class, 'store'])
    ->middleware(['auth', 'verified', 'throttle:5,10'])
    ->name('listings.report');
Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

Route::middleware('guest')->prefix('auth/google')->group(function () {
    Route::get('redirect', [SocialLoginController::class, 'redirect'])->name('social.redirect');
    Route::get('callback', [SocialLoginController::class, 'callback'])->name('social.callback');
});

Route::middleware('auth')->group(function () {
    Route::post('listings/{listing:slug}/contact', ListingContactController::class)
        ->middleware('throttle:20,1')
        ->name('listings.contact');
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', function (Request $request): InertiaResponse|SymfonyResponse {
        if ($request->user()?->role === Role::Admin) {
            return Inertia::location(route('filament.admin.pages.dashboard'));
        }

        return to_route('listings.index', ['sort' => 'recommended']);
    })->name('dashboard');

    Route::get('favourites', [FavouriteController::class, 'index'])->name('favourites.index');
    Route::post('listings/{listing:slug}/favourite', [FavouriteController::class, 'store'])->middleware('throttle:60,1')->name('favourites.store');
    Route::delete('listings/{listing:slug}/favourite', [FavouriteController::class, 'destroy'])->name('favourites.destroy');
    Route::get('settings/phone', [PhoneVerificationController::class, 'edit'])->name('phone.edit');
    Route::post('settings/phone/send', [PhoneVerificationController::class, 'send'])
        ->middleware('throttle:5,10')
        ->name('phone.send');
    Route::post('settings/phone/verify', [PhoneVerificationController::class, 'verify'])
        ->middleware('throttle:10,10')
        ->name('phone.verify');

    Route::get('landlord/payments/{payment}/receipt', PaymentReceiptController::class)->name('landlord.payments.receipt');

    Route::prefix('landlord')->name('landlord.')->scopeBindings()->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::resource('listings', ListingController::class)->except('show');

        Route::post('listings/{listing}/publish', [ListingPublishController::class, 'store'])->name('listings.publish');
        Route::delete('listings/{listing}/publish', [ListingPublishController::class, 'destroy'])->name('listings.unpublish');
        Route::post('listings/{listing}/rented', [ListingPublishController::class, 'rented'])->name('listings.rented');

        Route::post('listings/{listing}/photos', [ListingPhotoController::class, 'store'])
            ->middleware('throttle:30,1')
            ->name('listings.photos.store');
        Route::delete('listings/{listing}/photos/{photo}', [ListingPhotoController::class, 'destroy'])->name('listings.photos.destroy');
    });
});

Route::post('webhooks/payments/{provider}', PaymentWebhookController::class)->name('webhooks.payments');

Route::middleware(['auth', 'verified'])->prefix('landlord')->name('landlord.')->group(function () {
    Route::get('listings/{listing}/verification', [VerificationController::class, 'show'])->name('verification.show');
    Route::post('listings/{listing}/verification', [VerificationController::class, 'store'])->name('verification.store');
    Route::post('listings/{listing}/verification/pay', [VerificationController::class, 'pay'])->name('verification.pay');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('verification/{verification}/documents', [VerificationDocumentController::class, 'store'])->name('verification.documents.store');
    Route::get('verification-documents/{document}', [VerificationDocumentController::class, 'download'])
        ->middleware('signed')
        ->name('verification.documents.download');
});

require __DIR__.'/settings.php';
