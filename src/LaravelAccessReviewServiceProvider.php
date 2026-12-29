<?php

namespace Bernskiold\LaravelAccessReview;

use Bernskiold\LaravelAccessReview\Console\SendAccessReviewCommand;
use Bernskiold\LaravelAccessReview\Enums\Frequency;
use Composer\InstalledVersions;
use DateTimeZone;
use Exception;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\ServiceProvider;

class LaravelAccessReviewServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/access-review.php', 'access-review'
        );

        $this->app->singleton(AccessReviewManager::class, fn ($app) => new AccessReviewManager($app));
    }

    public function boot(): void
    {
        AboutCommand::add('Laravel Access Review', fn () => [
            'Version' => InstalledVersions::getPrettyVersion('bernskiold/laravel-access-review'),
            'Driver' => config('access-review.driver'),
            'Frequency' => config('access-review.frequency') ?: 'not scheduled',
        ]);

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'access-review');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'access-review');

        if ($this->app->runningInConsole()) {
            $this->commands([SendAccessReviewCommand::class]);

            $this->callAfterResolving(Schedule::class, $this->schedule(...));

            $this->registerPublishing();
        }
    }

    /**
     * A mistake in the configuration must not stop the other scheduled tasks
     * of the application. So the package reports it, and does not schedule
     * the review.
     */
    protected function schedule(Schedule $schedule): void
    {
        $frequency = config('access-review.frequency');

        if (blank($frequency)) {
            return;
        }

        try {
            $cron = Frequency::toCron($frequency, config('access-review.time'));
            $timezone = new DateTimeZone(config('access-review.timezone') ?? config('app.timezone'));
        } catch (Exception $exception) {
            report($exception);

            return;
        }

        $schedule->command(SendAccessReviewCommand::class)
            ->cron($cron)
            ->timezone($timezone)
            ->onOneServer();
    }

    protected function registerPublishing(): void
    {
        $this->publishes([
            __DIR__.'/../config/access-review.php' => config_path('access-review.php'),
        ], 'access-review-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/access-review'),
        ], 'access-review-views');

        $this->publishes([
            __DIR__.'/../lang' => $this->app->langPath('vendor/access-review'),
        ], 'access-review-translations');
    }
}
