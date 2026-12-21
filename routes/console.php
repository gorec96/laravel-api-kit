<?php

declare(strict_types=1);

use App\Actions\DeleteUnverifiedUsers;
use Illuminate\Support\Facades\Schedule;

Schedule::command('sanctum:prune-expired --hours=24')->daily();

Schedule::call(function (DeleteUnverifiedUsers $deleteUnverifiedUsers): void {
    $deleteUnverifiedUsers->handle();
})->name('delete-unverified-users')->daily()->onOneServer();
