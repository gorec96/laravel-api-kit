@scoped(['app/**'])
### Actions

- Business logic that writes lives in `app/Actions`: one `final readonly` class per operation, with a single `handle()` method, named after what it does, with no suffix. Controllers, MCP tools, jobs, commands and seeders all call the same actions.
- Create them with `php artisan make:class Actions/{Name} --no-interaction`. Dependencies (usually other actions) are injected through the constructor as private promoted properties.
- Wrap work that touches more than one model in `DB::transaction()`.
- Actions never authorize or validate anything: that lives in the form request of the endpoint calling them.
- A one-line framework call used in one place (`$token->delete()`, `Password::sendResetLink()`) stays in the controller. Anything longer, or needed in more than one place, becomes an action.

#### CRUD by design

- Every action name starts with `Create`, `Update`, or `Delete`. Never with any other verb: no `Register`, `Reset`, `Verify`, `Revoke`, `Send`, `Notify`, `Sync`, `Store`, `Save`.
- Name the rest after the model, relationship, or attribute being changed, and pass the new value as an argument, so one action covers every value:
  - `ResetPassword` → `CreatePasswordReset`.
  - `VerifyEmail` → `CreateEmailVerification`.
  - `ChangePassword` → `UpdateUserPassword::handle($user, $password, $currentToken)`.
  - `RegisterUser` → `CreateUser`.
- Code that only reads is not an action: database reads worth reusing go in `app/Queries`, and pure parsing or computing goes in `app/Services`.
- `tests/Unit/ArchTest.php` enforces this.

@boostsnippet('Example action', 'php')
<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;

final readonly class CreatePasswordReset
{
    public function __construct(private UpdateUserPassword $updateUserPassword)
    {
        //
    }

    /**
     * Reset the user's password, signing out every device.
     */
    public function handle(User $user, string $password): void
    {
        $this->updateUserPassword->handle($user, $password);

        event(new PasswordReset($user));
    }
}
@endboostsnippet
@endscoped
