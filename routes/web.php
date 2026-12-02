<?php

use App\Http\Controllers\CheckInController;
use App\Http\Controllers\ContactCardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\RsvpController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/events');

Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

Route::get('/events/{event}/rsvp', [RsvpController::class, 'create'])->name('events.rsvp');
Route::post('/events/{event}/rsvp', [RsvpController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('events.rsvp.store');
Route::get('/events/{event}/rsvp/{reference}', [RsvpController::class, 'confirmation'])
    ->name('events.rsvp.confirmation');

/*
|--------------------------------------------------------------------------
| Contact card — what a badge QR opens when another attendee scans it
|--------------------------------------------------------------------------
*/
Route::get('/c/{token}', [ContactCardController::class, 'show'])->name('contact-card.show');
Route::get('/c/{token}/vcard', [ContactCardController::class, 'vcard'])->name('contact-card.vcard');

/*
|--------------------------------------------------------------------------
| Check-in — the QR printed in the confirmation email
|--------------------------------------------------------------------------
| Opened by a phone camera or any generic scanner app. Staff only: the page
| shows who it is and which day, and check-in happens on the POST.
*/
Route::middleware('auth')->group(function () {
    Route::get('/check-in/{token}', [CheckInController::class, 'show'])->name('check-in.show');
    Route::post('/check-in/{token}', [CheckInController::class, 'store'])->name('check-in.store');
});
