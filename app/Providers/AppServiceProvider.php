<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Outlet;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use App\Observers\CustomerObserver;
use App\Observers\ExpenseObserver;
use App\Observers\OutletObserver;
use App\Observers\RoleObserver;
use App\Observers\ServiceCategoryObserver;
use App\Observers\ServiceObserver;
use App\Observers\UserObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->daftarkanGatePermission();
        $this->konfigurasiRateLimitLogin();
        $this->konfigurasiAturanPassword();
        $this->daftarkanObserver();
    }

    /**
     * Observer mencatat perubahan master data ke activity_logs secara
     * otomatis — controller tidak perlu menulis log sendiri.
     */
    private function daftarkanObserver(): void
    {
        Service::observe(ServiceObserver::class);
        ServiceCategory::observe(ServiceCategoryObserver::class);
        Customer::observe(CustomerObserver::class);
        User::observe(UserObserver::class);
        Expense::observe(ExpenseObserver::class);
        Outlet::observe(OutletObserver::class);
        Role::observe(RoleObserver::class);
    }

    /**
     * Admin selalu lolos (Gate::before), sisanya dicek dari permission
     * yang menempel pada role user.
     */
    private function daftarkanGatePermission(): void
    {
        Gate::before(function (User $user) {
            return $user->isAdmin() ? true : null;
        });

        // Gate didaftarkan untuk setiap slug permission di database.
        // Kalau tabel belum ada (mis. saat migrate:fresh pertama kali),
        // lewati supaya aplikasi tetap bisa boot.
        try {
            Permission::query()->pluck('slug')->each(function (string $slug) {
                Gate::define($slug, fn (User $user) => $user->hasPermission($slug));
            });
        } catch (\Throwable) {
            // Tabel permission belum tersedia — tidak masalah.
        }
    }

    /** Batasi percobaan login: 5 kali per menit per kombinasi username + IP. */
    private function konfigurasiRateLimitLogin(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $kunci = mb_strtolower((string) $request->input('username')).'|'.$request->ip();

            return Limit::perMinute(5)->by($kunci)->response(function () {
                return back()->withErrors([
                    'username' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam satu menit.',
                ])->onlyInput('username');
            });
        });
    }

    private function konfigurasiAturanPassword(): void
    {
        Password::defaults(fn () => Password::min(8));
    }
}
