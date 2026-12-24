<?php

namespace App\Providers;

use App\Support\ApiDocumentation;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Scramble::configure()
            ->withOperationTransformers(ApiDocumentation::describeSecurity(...))
            ->withDocumentTransformers(function (OpenApi $document) {
                $document->components->securitySchemes['session'] = SecurityScheme::apiKey('cookie', config('session.cookie'))
                    ->setDescription('Sanctum SPA session. Call GET /sanctum/csrf-cookie first and send the X-XSRF-TOKEN header on writes.');
            });

        Model::shouldBeStrict(! $this->app->isProduction());
        DB::prohibitDestructiveCommands($this->app->isProduction());
        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(240)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('auth', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id));
        RateLimiter::for('reports', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id));
    }
}
