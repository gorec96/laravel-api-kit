<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

test('a fresh install creates no sessions table', function (): void {
    expect(Schema::hasTable('sessions'))->toBeFalse();
});
