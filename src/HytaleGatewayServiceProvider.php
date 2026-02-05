<?php
namespace Bukxy\HytaleGateway;

use Illuminate\Support\ServiceProvider;

class HytaleGatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/hytale-gateway.php',
            'hytale-gateway'
        );

    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/hytale-gateway.php' => config_path('hytale-gateway.php'),
        ], 'hytale-gateway-config');
    }
}
