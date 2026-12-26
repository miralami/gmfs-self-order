<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Session login for the three staff roles: kasir, gerai, pengelola.
 * Customers never log in.
 */
class AuthController extends Controller
{
    public function create(): View
    {
        return view('staf.masuk');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true])) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah, atau akun dinonaktifkan.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        // The remembered address may belong to the previous person on this device: follow it
        // only when it is one of this role's own pages, otherwise the login ends in a 403.
        $home = $this->homeFor($request->user());
        $intended = (string) $request->session()->pull('url.intended', $home);

        return redirect()->to(str_starts_with($intended.'/', $home.'/') || str_starts_with($intended, $home.'?') ? $intended : $home);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }

    public static function homeFor(?User $user): string
    {
        return match ($user?->role) {
            'cashier' => route('kasir.index'),
            'tenant_manager' => route('gerai.index'),
            'operator' => route('pengelola.index'),
            default => route('beranda'),
        };
    }
}
