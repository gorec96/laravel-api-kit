<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\VerifyEmailController;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;

arch()->preset()->php();

// The email verification link carries sha1(email) like Laravel's own, its signature is what protects it...
arch()->preset()->security()->ignoring([
    VerifyEmailController::class,
    AppServiceProvider::class,
]);

arch('form requests reject unknown fields')
    ->expect('App\Http\Requests')
    ->toHaveAttribute(FailOnUnknownFields::class);
