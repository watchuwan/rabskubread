<?php

namespace App\Http\Controllers\Customer\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerifyEmailController extends Controller
{
    /**
     * Mark the logged-in customer's email as verified (route is protected by `signed`).
     */
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse
    {
        $customer = $request->user('customer');

        if (! hash_equals((string) $customer->getKey(), $id)
            || ! hash_equals(sha1($customer->getEmailForVerification()), $hash)) {
            abort(403, 'Link verifikasi tidak valid.');
        }

        if (! $customer->hasVerifiedEmail()) {
            $customer->markEmailAsVerified();
            event(new Verified($customer));
        }

        return redirect()->route('home')->with('success', 'Email Anda berhasil diverifikasi. Selamat berbelanja!');
    }
}
