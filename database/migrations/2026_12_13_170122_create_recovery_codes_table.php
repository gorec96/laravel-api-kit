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
     * The single-use codes that sign a user in without their authenticator
     * app, one row each so using one is a single delete. Only their SHA-256
     * hash is kept and nobody sees it. They are replaced when new ones are
     * made, deleted when two-factor authentication is turned off, and cascade
     * with the account.
     */
    public function up(): void
    {
        Schema::create('recovery_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('hash', 64);

            $table->unique(['user_id', 'hash']);
        });
    }
};
