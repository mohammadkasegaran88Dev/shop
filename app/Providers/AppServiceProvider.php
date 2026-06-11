<?php

namespace App\Providers;

use App\Models\Address;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Observers\CategoryObserver;
use App\Observers\ProductObserver;
use App\Policies\AddressPolicy;
use App\Policies\OrderPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

use App\Contracts\PaymentGateway;
use App\Services\Payment\ZarinPalGateway;

class AppServiceProvider extends ServiceProvider
{

    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, ZarinPalGateway::class);
    }

    public function boot(): void
    {
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Address::class, AddressPolicy::class);

        Product::observe(ProductObserver::class);
        Category::observe(CategoryObserver::class);
    }
    // /**
    //  * Register any application services.
    //  */

    // protected $policies = [
    //     Order::class => OrderPolicy::class,
    //     Address::class => AddressPolicy::class,

    // ];

    // public function register(): void
    // {
    //     $this->app->bind(PaymentGateway::class, ZarinPalGateway::class);

    // }

    // /**
    //  * Bootstrap any application services.
    //  */
    // public function boot(): void
    // {
    //     //
    // }
}
