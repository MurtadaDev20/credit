<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function tenant(): RedirectResponse
    {
        return $this->logoutAndRedirectHome();
    }

    public function portal(): RedirectResponse
    {
        session()->forget(['portal_picker_user_ids', 'portal_picker_remember']);

        return $this->logoutAndRedirectHome();
    }

    protected function logoutAndRedirectHome(): RedirectResponse
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()
            ->route('welcome')
            ->withHeaders([
                'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ]);
    }
}
