<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pengelola: staff accounts (kasir, pengelola) and password resets for every
 * account. An account is deactivated, never deleted. The pengelola cannot lock
 * themself out, and the last active pengelola cannot be deactivated.
 */
class AccountController extends Controller
{
    public function index(): View
    {
        return view('staf.pengelola.akun', [
            'accounts' => User::query()
                ->whereIn('role', ['cashier', 'operator'])
                ->orderBy('role')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['cashier', 'operator'])],
            'password' => ['required', Password::min(8)],
        ], [
            'email.unique' => 'Email itu sudah dipakai akun lain.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        User::query()->create($data);

        return back()->with('status', "Akun {$data['email']} dibuat.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', Password::min(8)],
        ], [
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $user->update(['password' => $data['password']]);

        return back()->with('status', "Kata sandi {$user->email} diganti. Sampaikan kata sandi baru secara langsung.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('warning', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }

        $lastOperator = $user->isOperator()
            && $user->is_active
            && User::query()->where('role', 'operator')->where('is_active', true)->count() <= 1;

        if ($lastOperator) {
            return back()->with('warning', 'Harus ada minimal satu akun pengelola yang aktif.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('status', $user->is_active ? "Akun {$user->email} aktif lagi." : "Akun {$user->email} dinonaktifkan dan tidak bisa masuk.");
    }
}
