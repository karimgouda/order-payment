<?php

namespace App\Providers;

use App\Services\Payments\Gateways\CreditCardGateway;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentGatewayManager::class, function ($app) {
            return new PaymentGatewayManager;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $manager = $this->app->make(PaymentGatewayManager::class);

        $manager->registerGateway('credit_card', new CreditCardGateway(
            config('services.stripe.secret') ?: env('STRIPE_SECRET')
        ));
    }
}
