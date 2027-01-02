<?php

declare(strict_types=1);

namespace JGelon\TestDataTool\Laravel;

use Illuminate\Support\ServiceProvider;
use JGelon\TestDataTool\TestDataTool;

final class TestDataToolServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/testdatatool.php', 'testdatatool');

        $this->app->singleton(TestDataTool::class, function ($app): TestDataTool {
            $config = $app['config']->get('testdatatool');

            return new TestDataTool(
                (string) ($config['url'] ?? ''),
                (string) ($config['api_key'] ?? ''),
                (float) ($config['timeout'] ?? 30),
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../../config/testdatatool.php' => config_path('testdatatool.php')], 'testdatatool-config');
        }
    }
}
