<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * This is used by Laravel authentication to redirect users after login.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by(optional($request->user())->id ?: $request->ip());
        });

        RateLimiter::for('chatbot', function (Request $request) {
            return Limit::perMinute(60)->by('chatbot:' . $request->ip());
        });

        RateLimiter::for('chatbot-code', function (Request $request) {
            // Digits only, so "PSW-2495", "psw 2495" and "2495" share one limit
            $order = preg_replace('/\D/', '', is_string($request->input('order_number')) ? $request->input('order_number') : '');

            return [
                Limit::perHour(10)->by('chatbot-code-ip:' . $request->ip()),
                Limit::perHour(5)->by('chatbot-code-order:' . sha1($order)),
            ];
        });

        RateLimiter::for('chatbot-verify', function (Request $request) {
            return Limit::perHour(30)->by('chatbot-verify:' . $request->ip());
        });

        RateLimiter::for('chatbot-contact', function (Request $request) {
            return Limit::perHour(5)->by('chatbot-contact:' . $request->ip());
        });
    }
}
