<?php

namespace App\Providers;

use App\Models\User;
use App\Services\DatabaseUpdate;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::define('admin', fn (User $user) => $user->is_admin);
        View::composer('components.layout', fn (ViewContract $view) => $view->with('databaseIsBehind', Auth::user()?->is_admin && app(DatabaseUpdate::class)->isPending()));
        Model::preventLazyLoading(! $this->app->isProduction());
    }
}
