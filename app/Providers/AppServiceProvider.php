<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use LogicException;

final class AppServiceProvider extends ServiceProvider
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
        $this->configureDefaults();
        $this->configureFeatures();
        $this->configureRateLimiting();
        $this->configureUrls();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    private function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Model::shouldBeStrict(
            ! app()->isProduction(),
        );

        Model::automaticallyEagerLoadRelationships();

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Load the migrations and translations each feature in app/Features brings with it.
     */
    private function configureFeatures(): void
    {
        $this->loadMigrationsFrom(File::glob(app_path('Features/*/migrations')));

        foreach (array_filter(File::glob(app_path('Features/*/lang')), is_string(...)) as $path) {
            $this->loadJsonTranslationsFrom($path);
        }
    }

    /**
     * Configure the application's rate limiters.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()->id ?? $request->ip()));

        RateLimiter::for('login', function (Request $request): Limit {
            $throttleKey = Str::transliterate(Str::lower($request->string('email')->toString()).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        // The throttle runs before the abilities check, so only full tokens are counted: a limited one can not use up its owner's attempts...
        RateLimiter::for('current-password', fn (Request $request): Limit => $request->user()?->tokenCan('*') === true
            ? Limit::perMinute(5)->by((string) $request->user()->id)
            : Limit::none());
    }

    /**
     * Configure the URLs sent to users, which point at the frontend.
     */
    private function configureUrls(): void
    {
        ResetPassword::createUrlUsing(function (mixed $user, string $token): string {
            if (! $user instanceof User) {
                throw new LogicException('Only users can reset their password.');
            }

            return config()->string('app.frontend_url').'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        // The frontend calls the signed API path it receives as "url" to verify the email...
        VerifyEmail::createUrlUsing(function (User $user): string {
            $path = URL::temporarySignedRoute('verification.verify', now()->addMinutes(config()->integer('auth.verification.expire', 60)), [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ], absolute: false);

            return config()->string('app.frontend_url').'/verify-email?'.http_build_query(['url' => $path]);
        });
    }
}
