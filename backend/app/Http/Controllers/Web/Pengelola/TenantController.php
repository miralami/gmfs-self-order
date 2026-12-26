<?php

namespace App\Http\Controllers\Web\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Pengelola: gerai and their accounts. Gerai are deactivated, never deleted,
 * so past orders and the recap stay intact. Changing whether revenue sharing
 * applies only affects payments confirmed afterwards (splits are stored).
 */
class TenantController extends Controller
{
    public function index(): View
    {
        return view('staf.pengelola.gerai', [
            'tenants' => Tenant::query()
                ->with(['users' => fn ($query) => $query->where('role', 'tenant_manager')->orderBy('name')])
                ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('tenants', 'name')],
            'revenue_share_applies' => ['nullable', 'boolean'],
            'account_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', Password::min(8)],
        ], [
            'name.unique' => 'Gerai dengan nama itu sudah ada.',
            'email.unique' => 'Email itu sudah dipakai akun lain.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $tenant = DB::transaction(function () use ($data): Tenant {
            $slug = Str::slug($data['name']);
            $base = $slug;
            $n = 2;

            while (Tenant::query()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$n++;
            }

            $tenant = Tenant::query()->create([
                'name' => $data['name'],
                'slug' => $slug,
                'is_active' => true,
                'revenue_share_applies' => (bool) ($data['revenue_share_applies'] ?? false),
            ]);

            Outlet::query()->create(['tenant_id' => $tenant->id, 'name' => 'Outlet utama', 'is_active' => true]);

            User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $data['account_name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'tenant_manager',
            ]);

            return $tenant;
        });

        return redirect()->to(route('pengelola.gerai.index').'#gerai-'.$tenant->id)->with('buka', $tenant->id)->with('status', "Gerai {$data['name']} dan akunnya dibuat. Gerai bisa mulai mengisi menu dan bahan.");
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('tenants', 'name')->ignore($tenant->id)],
            'is_active' => ['nullable', 'boolean'],
            'revenue_share_applies' => ['nullable', 'boolean'],
        ]);

        $tenant->update([
            'name' => $data['name'],
            'is_active' => (bool) ($data['is_active'] ?? false),
            'revenue_share_applies' => (bool) ($data['revenue_share_applies'] ?? false),
        ]);

        return $this->backTo($tenant)->with('status', "Gerai {$tenant->name} disimpan. Perubahan bagi hasil berlaku untuk pembayaran berikutnya.");
    }

    /** Back to the list with this gerai still open. */
    private function backTo(Tenant $tenant): RedirectResponse
    {
        return redirect()->to(route('pengelola.gerai.index').'#gerai-'.$tenant->id)->with('buka', $tenant->id);
    }

    public function storeAccount(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'account_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', Password::min(8)],
        ], [
            'email.unique' => 'Email itu sudah dipakai akun lain.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        User::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $data['account_name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => 'tenant_manager',
        ]);

        return $this->backTo($tenant)->with('status', "Akun {$data['email']} ditambahkan ke {$tenant->name}.");
    }
}
