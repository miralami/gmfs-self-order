<?php

namespace App\Providers;

use App\Models\TenantOrder;
use App\Models\User;
use App\Policies\TenantOrderPolicy;
use App\Services\MidtransGateway;
use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MidtransGateway::class, fn (): MidtransGateway => new MidtransGateway(
            (string) config('services.midtrans.server_key'),
            (string) config('services.midtrans.base_url'),
            (int) config('services.midtrans.timeout', 15),
            config('services.midtrans.ca_bundle'),
        ));
    }

    public function boot(): void
    {
        Gate::policy(TenantOrder::class, TenantOrderPolicy::class);

        // Menu, add-ons and ingredients belong to one gerai; only that gerai's
        // account may change them (the pengelola only views, decision 11 Dec 2026).
        Gate::define('kelola-gerai', fn (User $user, Model $item): bool => $user->isTenantManager()
            && $user->tenant_id !== null
            && (int) $user->tenant_id === (int) $item->getAttribute('tenant_id'));

        // The UI is Indonesian: dates like "11 Des 2026", money like "Rp12.345".
        Carbon::setLocale('id');
        Blade::directive('rupiah', fn (string $expression): string => '<?php echo e('.Rupiah::class.'::format('.$expression.')); ?>');
        Blade::directive('jam', fn (string $expression): string => '<?php echo e(('.$expression.')?->timezone(\'Asia/Jakarta\')->format(\'H.i\').\' WIB\'); ?>');
    }
}
