<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The languages a user may receive emails in. Errors and other developer
 * facing messages stay in English.
 */
enum Language: string
{
    case English = 'en';
    case Italian = 'it';
}
