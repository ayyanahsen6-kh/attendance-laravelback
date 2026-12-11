<?php

namespace App\Providers;

use App\Models\Employee;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

            // Signed links and cookies must use https in production
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        $tooManyLogins = fn () => response()->json(['message' => 'Too many attempts. Please try again in 15 minutes.'], 429);

        // Password login: limited per username + IP (stops guessing one account),
        // plus a roomy per-IP limit (the whole office shares one public IP, so it must not be tiny)
        RateLimiter::for('login', function (Request $request) use ($tooManyLogins) {
            $ip = $request->ip();
            $username = $request->string('username')->lower()->value();

            return [
                Limit::perMinutes(15, 8)->by('user:'.$username.'|'.$ip)->response($tooManyLogins),
                Limit::perMinutes(15, 200)->by('ip:'.$ip)->response($tooManyLogins),
            ];
        });

        // Fingerprint login: the 64-char token cannot be guessed, this limit is only to stop spam
        RateLimiter::for('biometric', fn (Request $request) => Limit::perMinutes(15, 100)
            ->by('bio:'.$request->ip())
            ->response($tooManyLogins));

                    // Change password: only 5 tries per 15 minutes per account
        RateLimiter::for('change-password', fn (Request $request) => Limit::perMinutes(15, 5)
            ->by('pw:'.($request->user()?->id ?: $request->ip()))
            ->response($tooManyLogins));
            
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip())
            ->response(fn () => response()->json(['message' => 'Too many requests. Please slow down.'], 429)));

        // API docs: "Authorize" button for the Bearer token
        Scramble::configure()
            ->withDocumentTransformers(function (OpenApi $openApi) {
                $openApi->secure(SecurityScheme::http('bearer'));
            });

        // Docs only in local environment, or for a logged-in admin
        Gate::define('viewApiDocs', fn (?Employee $user) => app()->environment('local') || $user?->isAdmin());
    }
}