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
     * One row per user, pointing at the re-encoded picture under its random
     * name. Nobody sees "path": the picture is served by an endpoint that
     * checks who asks. The row cascades with the account and the feature
     * deletes the file from a "deleting" event.
     */
    public function up(): void
    {
        Schema::create('avatars', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('path');
        });
    }
};
