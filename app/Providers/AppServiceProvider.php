```php
<?php

namespace App\Providers;

use App\Models\Notifikasi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::createAssetPathsUsing(
            fn (string $path, ?bool $secure): string => '/'.ltrim($path, '/')
        );

        View::composer('components.app-layout', function (ViewInstance $view): void {
            $user = Auth::user();
            $unreadCount = $user
                ? Notifikasi::query()
                    ->where('id_pengguna', $user->id_pengguna)
                    ->belumDibaca()
                    ->count()
                : 0;

            $view->with('notificationUnreadCount', $unreadCount);
        });
    }
}
```