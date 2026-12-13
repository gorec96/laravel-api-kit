<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * "two_factor_secret" is the TOTP secret the codes are computed from, so
     * it is the one secret kept in a way that can be read back: encrypted,
     * hidden, seen by nobody once it is confirmed. "two_factor_confirmed_at"
     * tells two-factor authentication is on, and only the user sees it. Both
     * are cleared when it is turned off, and deleted with the account.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
        });
    }
};
