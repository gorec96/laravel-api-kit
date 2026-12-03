---
paths:
  - 'app/Features/**'
  - 'tests/Feature/Features/**'
---

### Features

- Everything optional lives in `app/Features/{Name}`, a self-contained folder that a new project keeps or deletes with `php artisan features:select`. Registration, login, profile and tokens are the core and stay outside.
- A feature folder mirrors `app/` (`Actions`, `Concerns`, `Enums`, `Http/Controllers`, `Http/Requests`, `Http/Resources`, `Models`, `Factories`, `Mcp/Tools`) and adds `routes.php`, `migrations/`, `lang/` and `feature.json`. Every convention of the core applies inside it, and `tests/Unit/ArchTest.php` enforces them.
- `routes.php` is loaded like `routes/api.php` (`/api/v1` prefix, `api` middleware), `migrations/` and the JSON translations in `lang/` are loaded by `AppServiceProvider`: there is nothing to register.
- `feature.json` holds the `description` shown by `features:select`, the Composer `packages` only this feature needs, the `files` it keeps outside its folder (`config/blog.php`) and the other features it `requires`.
- A feature touches files outside its folder only with single lines ending in `// feature:{Name}`: a trait on `User`, an enum case, an MCP tool in `AppServer`, a seeder call, a scheduled command in `routes/console.php`. In `.env.example` the tag is `# feature:{Name}`. Those lines are deleted with the feature, so each must be removable on its own: never tag an import (Pint drops the ones left unused) and never tag one line of a multi-line statement.
- Code that has to run at boot (Artisan commands, event listeners, rate limiters, bindings) goes in the feature's own service provider, registered in `bootstrap/providers.php` on a tagged line. Laravel only discovers commands and listeners in `app/Console/Commands` and `app/Listeners`.
- The core never references a feature anywhere else. A feature may depend on another one it lists in `requires`: the permissions of every feature are tagged cases of `App\Features\Roles\Enums\Permission`, checked in form requests with `$user->checkPermissionTo()`, and the MCP tools of every feature are tagged lines in `App\Features\Mcp\Mcp\Servers\AppServer`.
- The models of a feature keep their factory in `app/Features/{Name}/Factories` and name it with `#[UseFactory]`. `database/factories` belongs to the core.
- Whatever a feature stores about a user is erased with the account, through a cascading foreign key or a model event, and a test in the feature's own tests proves it.
- Tests live in `tests/Feature/Features/{Name}` and share setup through `beforeEach`, never through a global function: every test file is loaded together, and two features declaring the same function is a fatal error.
- The `features` job in `.github/workflows/tests.yml` deletes each feature in turn, then all of them, and runs `composer test` every time. A feature that can not be deleted cleanly fails there.
