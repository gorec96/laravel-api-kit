# Laravel API Kit

[![tests](https://github.com/gorec96/laravel-api-kit/actions/workflows/tests.yml/badge.svg)](https://github.com/gorec96/laravel-api-kit/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.4%20%7C%208.5%20%7C%208.6-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHPStan](https://img.shields.io/badge/PHPStan-level%20max-2A5EA7)
![Type coverage](https://img.shields.io/badge/type%20coverage-100%25-brightgreen)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue)](LICENSE)

**English** · [Italiano](README.it.md)

An API-only starter kit for Laravel 13: the backend I start every project from. Token authentication, JSON:API responses, a test for every endpoint, and the rules that keep it that way, written down so that both people and AI agents follow them.

No frontend, no Blade, no Vite. Everything optional (roles and permissions, an MCP server, the Laravel AI SDK) is a [feature](#features) in its own folder: a new project keeps the ones it needs and the rest is deleted cleanly.

## How it's built

Each principle points to the file or check that holds it in place:

| Principle | What it means here | Where to see it |
| --- | --- | --- |
| **Strict from the first line** | `strict_types` and final classes everywhere, Larastan at level max with strict rules, 100% type coverage, Rector and Pint in check mode | [`composer.json`](composer.json) (`composer test`), [`phpstan.neon`](phpstan.neon), [`pint.json`](pint.json) |
| **Assume the database has leaked** | Store only what a feature can't work without, never a plain-text secret, nothing exposed by default, everything erased with the account | [`.ai/guidelines/data.blade.php`](.ai/guidelines/data.blade.php), [`ProfileTest`](tests/Feature/Settings/ProfileTest.php) |
| **One way to do each thing** | Actions only `Create`, `Update` or `Delete`; controllers are CRUD or invokable; authorization and validation live only in form requests, which reject unknown fields; no policies or gates | [`tests/Unit/ArchTest.php`](tests/Unit/ArchTest.php) |
| **Start with what you need** | Optional features live in `app/Features` and are deleted, code and packages, with one command | The `features` CI job deletes each feature in turn and runs every check again |
| **CI that can only read** | Read-only permissions, no secrets, actions pinned to a commit SHA, no privileged triggers | [`.github/workflows/tests.yml`](.github/workflows/tests.yml), [`.ai/guidelines/github.blade.php`](.ai/guidelines/github.blade.php) |
| **AI-first** | Written by coding agents, held to rules committed in the repository and checked by the build | [`.ai/guidelines`](.ai/guidelines), [`.ai/rules`](.ai/rules), see [AI-first](#ai-first) |

## Requirements

- PHP 8.4+
- Composer

## Installation

```bash
git clone https://github.com/gorec96/laravel-api-kit.git my-api
cd my-api
composer setup
composer dev
```

`composer setup` installs the dependencies, creates `.env`, generates the app key, asks which [features](#features) the project keeps, migrates the SQLite database and runs `php artisan boost:install` to set up your AI agents. `composer dev` starts the server, the queue worker and the log tail together.

The API is served at `http://localhost:8000/api/v1`.

## What's Inside

| Concern | Choice |
| --- | --- |
| Framework | Laravel 13 |
| Authentication | Laravel Sanctum personal access tokens |
| Responses | First-party JSON:API resources (`JsonApiResource`) |
| AI tooling | Laravel Boost and Claude Code plugins for the agents writing the code; Laravel MCP and the AI SDK as optional features |
| Features | Optional, self-contained folders in `app/Features`, chosen when a project starts |
| Testing | Pest |
| Code style | Laravel Pint, strict preset (`strict_types`, final classes, strict comparison) |
| Static analysis | Larastan, level max + phpstan-strict-rules |
| Refactoring | Rector (type declarations, dead code, code quality) |
| Type coverage | Pest type coverage, 100% required |
| API documentation | Scramble (OpenAPI 3.1) |
| CI | GitHub Actions on PHP 8.4, 8.5 and 8.6 |

## Features

Everything beyond the core (registration, login, profile, tokens) is a feature: one self-contained folder in `app/Features`, with its own routes, migrations, tests and Composer packages. A new project keeps the ones it needs and deletes the rest:

```bash
php artisan features:select
```

`composer setup` runs it for you. After a confirmation, an unselected feature is deleted for good: its folder, its tests in `tests/Feature/Features`, every line tagged `// feature:{Name}` in the rest of the code, and its Composer packages. Without a terminal, as in CI, nothing is asked and everything is kept. Once a project has made its choice, remove the command from the `setup` script in `composer.json`.

To skip the questions, name what goes: `php artisan features:select --delete=Roles --delete=Ai`. A feature that another one requires can only be deleted together with it.

| Feature | What it adds |
| --- | --- |
| `Ai` | The [Laravel AI SDK](https://laravel.com/docs/ai-sdk), configured, with the tables for agent conversations |
| `Avatars` | [Profile pictures](#avatars), re-encoded without their metadata and served only to their owner |
| `Mcp` | An [MCP server](#mcp-server) at `/mcp`, so AI agents can use the API with the user's tokens |
| `Roles` | Roles and permissions, built on [spatie/laravel-permission](https://spatie.be/docs/laravel-permission), with the endpoints to manage them |

### Adding a feature

1. Create `app/Features/{Name}`, shaped like `app/` (`Actions`, `Http/Controllers`, `Http/Requests`, `Models`, `Factories`, ...). Its `routes.php`, its `migrations` folder and the JSON translations in its `lang` folder are loaded automatically, the routes under `/api/v1`.
2. Describe it in `app/Features/{Name}/feature.json`:
   - `description`: what `features:select` shows.
   - `packages`: the Composer packages only this feature needs.
   - `files`: what it keeps outside its folder, such as `config/blog.php`.
   - `requires`: the other features it can not work without.
3. Put its tests in `tests/Feature/Features/{Name}`.
4. Where it has to hook into code outside its folder (a trait on `User`, an enum case, an MCP tool, a scheduled command), end that line with `// feature:{Name}`, so the line leaves with the feature. In `.env.example` the tag is `# feature:{Name}`.
5. Code that runs at boot (Artisan commands, event listeners, rate limiters) goes in the feature's own service provider, registered in `bootstrap/providers.php` on a tagged line.

The conventions of the core apply to every feature, and the architecture tests check them in each folder. In CI, the `features` job deletes each feature in turn, then all of them, and runs `composer test` every time: a feature that does not leave cleanly fails there.

Coding agents get these steps as the [`creating-features`](.ai/skills/creating-features/SKILL.md) skill, which `composer setup` installs for them: ask yours to create a feature and it follows the procedure, from the manifest to a green build.

### Roles

| Method | URI | Description |
| --- | --- | --- |
| `GET` | `/roles` | List the roles with their permissions, paginated |
| `POST` | `/roles` | Create a role (`name`, `permissions`) |
| `PATCH` | `/roles/{role}` | Rename a role and replace its permissions |
| `DELETE` | `/roles/{role}` | Delete a role, taking it away from its users |
| `GET` | `/users/{user}/roles` | List the roles of a user |
| `PUT` | `/users/{user}/roles` | Replace the roles of a user (`roles`, by name) |

Every endpoint needs a full token and the `roles:manage` permission, except that users may always list their own roles. Without the permission, another user's roles answer `404`, like an account that does not exist, and so does updating or deleting a role, like a role that does not exist.

Permissions are defined in code, as the cases of `App\Features\Roles\Enums\Permission`. Add yours there and check them in the form request of the endpoint: `$user->checkPermissionTo(Permission::ManageRoles)`.

`php artisan db:seed` gives the first user an `admin` role with every permission. It only seeds in the `local` environment and does nothing anywhere else, even with `--force`: there, create the first admin from `php artisan tinker`:

```php
$admin = resolve(CreateRole::class)->handle('admin', Permission::cases());
User::firstWhere('email', 'you@example.com')->assignRole($admin);
```

### MCP Server

With the `Mcp` feature, your application is itself an MCP server. `routes/ai.php` exposes `App\Features\Mcp\Mcp\Servers\AppServer` at `/mcp`, protected by the same Sanctum tokens as the rest of the API, so an agent always acts on behalf of a real user and can never see more than that user can. Users who have not verified their email get a JSON `403` there, with the same message as when they create a token.

```bash
php artisan make:mcp-tool ListOrdersTool
php artisan mcp:inspector mcp
```

`make:mcp-tool` writes to `app/Mcp/Tools`: move the tool to `app/Features/Mcp/Mcp/Tools` and register it in `AppServer`. A tool that belongs to another feature lives in that feature's `Mcp/Tools`, is registered on a line tagged `// feature:{Name}`, and the feature lists `Mcp` in `requires`. The included `CurrentUserTool` is a small, tested example to copy from.

### AI SDK

The `Ai` feature installs and configures the [Laravel AI SDK](https://laravel.com/docs/ai-sdk) (`config/ai.php`), so building agents, embeddings or structured output is one `php artisan make:agent` away. Add a provider key to `.env` to get started.

### Avatars

| Method | URI | Description |
| --- | --- | --- |
| `GET` | `/user/avatar` | Download the avatar, a square WebP picture |
| `POST` | `/user/avatar` | Upload a JPEG, PNG or WebP picture as `avatar`, in multipart form data |
| `DELETE` | `/user/avatar` | Delete the avatar |

Downloading needs `profile:read`, changing the avatar a full token. The feature is the reference for uploads, handled as [`.ai/guidelines/data.blade.php`](.ai/guidelines/data.blade.php) asks: the picture is re-encoded with GD (turned upright, cropped to a square of at most 512 pixels, saved as WebP), so its original bytes, its EXIF metadata and its filename never reach storage. It is stored under a random name on the private `local` disk, whatever the default disk is, and only its owner can download it. Size (5 MB) and dimensions (4096 pixels) are checked before the picture is ever decoded. Deleting the account deletes the picture and its file.

The `local` disk does not serve files from `/storage` URLs (`serve` is off in `config/filesystems.php`), so an endpoint that checks who asks is the only way to a file. The feature needs PHP's `gd` extension with WebP support, and `exif` to turn photos upright.

## Endpoints

All endpoints are prefixed with `/api/v1`.

| Method | URI | Auth | Description |
| --- | --- | --- | --- |
| `POST` | `/register` | | Create an account and receive a token |
| `POST` | `/login` | | Exchange credentials for a token |
| `POST` | `/forgot-password` | | Email a password reset link |
| `POST` | `/reset-password` | | Reset the password, revoking every token |
| `GET` | `/email/verify/{id}/{hash}` | Signed URL | Verify the email address |
| `POST` | `/email/verification-notification` | Full token | Resend the verification email |
| `DELETE` | `/logout` | Token | Revoke the current token |
| `GET` | `/user` | `profile:read` | Show the authenticated user |
| `PATCH` | `/user` | Full token | Update name and language, and ask to change the email |
| `DELETE` | `/user` | Full token | Delete the account (requires `password`) |
| `PUT` | `/user/password` | Full token | Change the password, signing out other devices |
| `GET` | `/user/tokens` | Full token | List the user's tokens, paginated |
| `POST` | `/user/tokens` | Full token, verified email | Create a token limited to some abilities |
| `DELETE` | `/user/tokens/{token}` | Full token | Revoke one token |
| `POST` | `/user/two-factor` | Full token, verified email | Start setting up two-factor authentication (requires `password`) |
| `POST` | `/user/two-factor/confirmation` | Full token, verified email | Turn it on with a `code` from the app, and get the recovery codes |
| `POST` | `/user/two-factor/recovery-codes` | Full token | Replace the recovery codes (requires `password`, and `code` or `recovery_code`) |
| `DELETE` | `/user/two-factor` | Full token | Turn it off (requires `password`, and `code` or `recovery_code`) |

Plus `GET /up` for health checks, and `/mcp` for AI agents with the `Mcp` feature.

### Authenticating

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email": "taylor@laravel.com", "password": "password", "device_name": "iPhone"}'

# {"token": "1|aY7HZqcozhn1vjj7lNpS..."}

curl http://localhost:8000/api/v1/user -H "Authorization: Bearer 1|aY7HZqcozhn1vjj7lNpS..."
```

Every client gets its own named token (`device_name`), so a user can see where they are signed in and revoke a single device. Tokens expire after 30 days by default (`SANCTUM_EXPIRATION`, in minutes) and expired tokens are pruned daily by the scheduler.

### Token abilities

Tokens from `/register` and `/login` are full tokens: they carry every [ability](https://laravel.com/docs/sanctum#token-abilities). For an agent or an integration, create a token limited to what it needs:

```bash
curl -X POST http://localhost:8000/api/v1/user/tokens \
  -H "Authorization: Bearer <full token>" -H "Content-Type: application/json" \
  -d '{"name": "Claude", "abilities": ["profile:read"]}'
```

The abilities a token may be granted are the cases of `App\Enums\TokenAbility`. Add yours there and protect the routes with Sanctum's `abilities` and `ability` middleware, or check `$user->tokenCan()` in your form requests. Managing the account and its tokens always needs a full token, so a limited token can never grant itself more. With the `Mcp` feature, MCP tools follow the same rule through `shouldRegister`: an agent only sees the tools its token allows.

### Two-factor authentication

Users can protect their account with a code from an authenticator app (TOTP, RFC 6238), computed with [`pragmarx/google2fa`](https://github.com/antonioribeiro/google2fa):

1. `POST /user/two-factor` with the `password` returns a `secret` and an `otpauth_url`, which the frontend shows as a QR code. The secret waits, encrypted in the cache, for 15 minutes.
2. `POST /user/two-factor/confirmation` with a `code` from the app turns it on, revokes every other token and returns 8 recovery codes. They are shown only here and stored only as hashes.
3. From then on `/login` also needs a `code`, or a `recovery_code`, which works once. Without one it answers `422` on `code`, and only after the password is right, so a wrong password answers the same either way. Codes from one step before or after are accepted for a clock a little off, each code works only once, and failed codes are limited to 5 a minute per account, from every address together.

Turning it off and replacing the recovery codes need the `password` and a `code` or `recovery_code`, so a stolen password and token are not enough. The secret is the one stored in a way that can be read back, since codes are computed from it: it uses the `encrypted` cast, is hidden, and is erased when two-factor authentication is turned off or the account is deleted. A user who lost both the app and the recovery codes can be reset from `php artisan tinker`, after checking who they are:

```php
resolve(DeleteTwoFactorAuthentication::class)->handle(User::firstWhere('email', 'you@example.com'));
```

### Idempotent retries

A client that retries a request that changes something, with any method but `GET`, `HEAD` and `OPTIONS`, after a timeout can send an `Idempotency-Key` header, any string up to 255 characters (a UUID works). The first request with a key runs; a retry with the same key and the same body gets the stored response back with an `Idempotent-Replayed: true` header, exposed through CORS, instead of creating a second upload or sending a second email. Even a `PUT` or `DELETE` that leaves the same state would answer differently the second time: a password change retried after it succeeded would get a `422` for the old current password, a revoked token a `404`.

- Keys belong to the token that sent them: another token, even one of the same user, never gets the response.
- The same key with a different body answers `422`, and a retry while the first request is still running answers `409`.
- A response that holds a secret (a new API token, a TOTP secret, recovery codes) is marked `Cache-Control: no-store` and never kept: a retry answers `409` with `Idempotent-Replayed: true`, and creates nothing again. A client that lost such a response lists its tokens or replaces its recovery codes.
- Only successful responses are kept, for 24 hours, encrypted with a key derived from the token: once it is revoked, they can no longer be read. A failed request is retried for real.
- Guests have no token, so `/register`, `/login` and the password reset always run.

### Emailed links

Links in emails point at your frontend, which completes the flow by calling the API:

- **Password reset**: `{FRONTEND_URL}/reset-password?token=...&email=...`. Post `token`, `email`, `password` and `password_confirmation` to `/api/v1/reset-password`.
- **Email verification**: `{FRONTEND_URL}/verify-email?url=/api/v1/email/verify/...`. Send a `GET` to your API base URL followed by `url`. The path carries its own signature and expiry, so no token is needed and it only ever targets your API.
- **Email change**: `PATCH /user` with a new `email` keeps the current one and, when no other account uses the new address, sends the same verification link there. Opening it switches the account to the new address, verified. The response is the same either way, so it never reveals whether another account exists.

Emails are sent in the user's language: pass `locale` (`en` or `it`) to `/register` or `PATCH /user`. Without it they use `APP_LOCALE`. The `User` implements Laravel's `HasLocalePreference`, so queued emails keep the language too. Supported languages are the cases of `App\Enums\Language`, with their translations in `lang/{locale}.json`. API errors and messages stay in English.

Creating a token, turning two-factor authentication on and using the MCP server of the `Mcp` feature need a verified email: unverified users get a JSON `403` with the message `Your email address is not verified.`. Everything else stays open to them, so someone who typed the wrong address can fix it and verify the right one: seeing and updating the profile, changing the email and asking for a new link, changing the password, signing out, deleting the account, listing and revoking tokens, turning two-factor authentication off and replacing the recovery codes. Signing in and registering still give them a token. Add the `verified` middleware to any other route that needs a verified email.

Accounts that never verify their email are deleted 7 days after they register, with everything stored about them, exactly like an account its owner deletes. The scheduler does it once a day, on a single server, without sending any email; until then the account can ask for a new link and use everything that does not need a verified email. Change the period with `AUTH_UNVERIFIED_ACCOUNT_DAYS`, in days: anything but a positive whole number counts as 7.

### Security alerts

Users get an email, in their language, whenever someone signs in, creates an API token, changes or resets the password, asks to change the email address, turns two-factor authentication on or off, or replaces the recovery codes. The email change alert goes to the current address, even once the change went through, and is sent whether or not another account uses the new one. Alerts go only to a verified address, so nobody can flood someone else's inbox by registering it and signing in again and again. Changing or resetting the password, or turning two-factor authentication on, also cancels a pending email change, so the advice the emails give, resetting the password, really stops a change someone else started. The emails say what happened and how to react, never which device or token, since their names are chosen by the client. The events are the cases of `App\Enums\SecurityEvent`, sent with the `App\Notifications\SecurityAlert` notification.

### Responses

Models are returned as [JSON:API](https://jsonapi.org) documents with the `application/vnd.api+json` content type, using the JSON:API resources that ship with Laravel 13. Sparse fieldsets work out of the box, and `?include=` works as soon as a resource declares its `$relationships`:

```bash
curl "http://localhost:8000/api/v1/user?fields[users]=name,email" -H "Authorization: Bearer ..."
```

```json
{
    "data": {
        "id": "1",
        "type": "users",
        "attributes": {
            "name": "Taylor Otwell",
            "email": "taylor@laravel.com"
        }
    }
}
```

Lists are paginated with Laravel's paginator (`?page=2`), which adds `links` (`first`, `last`, `prev`, `next`) and `meta` (`current_page`, `per_page`, `total`, ...) next to `data`.

Errors use Laravel's JSON format and are always JSON, even when the client doesn't send an `Accept` header: a `message`, plus an `errors` bag keyed by field for `422` validation errors. Guests get `401`, tokens without the needed ability `403`, unverified users on a route that needs a verified email `403`, rate limited clients `429`.

Every response carries a `Request-Id` header (exposed to browsers through CORS). The same ID is attached to every log entry written during the request and to the jobs it queues, through Laravel's [Context](https://laravel.com/docs/context), so an error a client reports can be found in the logs.

## AI-first

AI-first means the kit is written and maintained by coding agents, held to the same rules as a human contributor. It does not mean the app has to use AI: the AI-serving pieces, the [MCP server](#mcp-server) and the [AI SDK](#ai-sdk), are optional features.

### Rules for agents

The conventions live in the repository, so every agent reads the same ones and every change can be checked against them:

- [`.ai/guidelines`](.ai/guidelines) holds the kit's conventions: API-only, data, actions, features, GitHub workflows. Laravel Boost turns them into [`AGENTS.md`](AGENTS.md) and, for the conventions that only apply to some paths, into `.ai/rules/boost`.
- [`.ai/rules`](.ai/rules) holds the rules scoped to paths, loaded only when an agent touches matching files, plus the decisions recorded along the way.
- The architecture tests and `composer test` turn the most important rules into checks, so a rule an agent forgets fails the build.

### Laravel Boost

[Laravel Boost](https://laravel.com/docs/boost) gives your coding agent the Laravel guidelines, skills and an MCP server that can read your schema, logs and the version-specific Laravel documentation. Claude Code is configured in `boost.json`; add more agents (`codex`, `cursor`, `copilot`, ...) to its `agents` list and run `php artisan boost:install` to set them up.

- `AGENTS.md` is the single guidelines file for every agent, kept fresh by `boost:update` after every `composer update`. `CLAUDE.md` just imports it (`@AGENTS.md`), as set in `config/boost.php`.
- `.ai/guidelines/foundation.blade.php` overrides Boost's foundation guideline to drop its frontend bundling advice, which doesn't apply to an API.
- The kit's own conventions live in `.ai/guidelines/api-kit.blade.php`, so agents know this is an API-only, JSON:API, token-based app.
- Scoped guidelines are on (`config/boost.php`): conventions that only apply to some paths, such as routes, HTTP code or tests, live in `.ai/rules/boost` and are loaded only when an agent touches those files. `.ai/rules/index.md` maps each glob to its rule file.
- Ask your agent to "remember" a decision and Boost records it as a project rule in `.ai/rules`. Commit it so your team and every agent inherit it.
- Skills and per-machine MCP configuration are generated, not committed.

### Claude Code Plugins

`.claude/settings.json` enables Laravel's official plugins from [laravel/agent-skills](https://github.com/laravel/agent-skills), so Claude Code offers them as soon as you trust the project:

- **laravel**: the `laravel-simplifier` agent, which reviews and simplifies recent changes the Laravel way.
- **laravel-lsp**: Laravel-aware code intelligence (completions, hover, diagnostics, go to definition). It needs the server installed once per machine:

```bash
composer global require laravel/lsp
```

## API Documentation

[Scramble](https://scramble.dedoc.co) generates an OpenAPI 3.1 document straight from your routes, Form Requests and resources, with no annotations to keep in sync. Bearer authentication is documented on every `auth:sanctum` route.

- `http://localhost:8000/docs/api` is the interactive reference, built with Scalar: Laravel theme, light/dark toggle and "try it" requests sent straight to your API, never through a third-party proxy.
- `http://localhost:8000/docs/api.json` is the raw document, ready for client generators and Postman.
- `php artisan scramble:export` writes it to `api.json`.

The docs are only reachable in the `local` environment. To expose them elsewhere, define a `viewApiDocs` gate.

## Quality

```bash
composer test        # Rector (dry-run), Pint, Larastan, type coverage and the test suite
composer refactor    # Apply Rector refactorings
composer lint        # Fix code style
composer test:types  # Static analysis
```

`laravel/pao` is installed, so when an AI agent runs these commands it gets compact, machine-readable output instead of terminal noise.

## Configuration

| Variable | Default | Purpose |
| --- | --- | --- |
| `FRONTEND_URL` | `http://localhost:3000` | Where password reset and email verification links point |
| `SANCTUM_EXPIRATION` | `43200` | Token lifetime in minutes |
| `AUTH_UNVERIFIED_ACCOUNT_DAYS` | `7` | Days before an account that never verified its email is deleted |
| `QUEUE_CONNECTION` | `database` | Where queued jobs and emails run |

Verification and password reset emails go through the queue, so a slow or failing mail server never holds up a request. Pick the driver with `QUEUE_CONNECTION`, the code stays the same:

| Driver | Worker | Use it when |
| --- | --- | --- |
| `database` | `php artisan queue:work` | Default, nothing else to run |
| `redis`, `sqs`, `beanstalkd` | `php artisan queue:work` | You already run that service (`sqs` needs `aws/aws-sdk-php`) |
| `deferred` | None | No worker: jobs run in the same process after the response is sent, and are lost if it dies |
| `sync` | None | Tests only: jobs run inside the request again |

Rate limits are defined in `App\Providers\AppServiceProvider`: 60 requests per minute for the API, 5 login attempts per minute per email and IP, 5 current password attempts per minute per account (changing the password, deleting the account and the two-factor endpoints that ask for the password, which are setting it up, turning it off and generating new recovery codes, share them on purpose, so someone guessing the password gets 5 attempts in all, not 5 per endpoint, and only full tokens use them up), 6 per minute for the other sensitive endpoints, each with its own counter, per user or per IP address for guests. In production, passwords must be at least 12 characters, mixed case, with numbers and symbols, and not found in known data breaches.

## Design Notes

### What an API starter kit must have

These are the features that showed up as essential across the official Laravel starter kits, the Laravel documentation and the community API kits, and how this kit provides each one:

| Essential | How it's covered |
| --- | --- |
| Token authentication | Sanctum personal access tokens, one per device |
| Registration and login | `RegisteredUserController`, `AccessTokenController` |
| Logout and token revocation | Current token, any single token, all tokens on password reset |
| Scoped tokens | Sanctum abilities from `App\Enums\TokenAbility`, account management only with a full token |
| Password reset | Framework password broker, links point at your frontend |
| Email verification | Signed links handled by your frontend, no token needed, resend endpoint |
| Profile management | Show, update (a new email takes effect once confirmed from its link), delete |
| Consistent JSON errors | `PrefersJsonResponses` plus JSON exception rendering |
| Rate limiting | Global API limiter plus stricter limits on auth endpoints |
| Validation | Form Requests and shared rule traits in `app/Concerns` |
| Resource transformation | JSON:API resources, sparse fieldsets, includes |
| Pagination | Laravel's paginator with `links` and `meta` |
| Background emails | Verification and reset emails through the queue, any driver |
| Versioning | `/api/v1` through `apiPrefix` |
| Secure defaults | Strict models, automatic eager loading, immutable dates, no destructive commands in production, strong passwords, no stray HTTP calls in tests |
| Email languages | English and Italian, chosen per user through `HasLocalePreference` |
| Request tracing | `Request-Id` header, the same ID in logs and queued jobs |
| Safe retries | `Idempotency-Key` header on every method but `GET`, `HEAD` and `OPTIONS`, replayed only to the token that sent it |
| Security alerts | Emails for sign-ins, new tokens, password, email and two-factor changes |
| Two-factor authentication | TOTP with the code sent to `/login`, recovery codes stored as hashes |
| Health check | `/up` |
| Tests | Pest feature tests for every endpoint |
| Code quality | Rector, Pint, Larastan and CI |
| AI tooling | Boost and project rules for agents; MCP server and AI SDK as optional features |
| Optional features | `app/Features`, kept or deleted with `features:select`: roles and permissions, profile pictures, AI SDK, MCP server |
| API documentation | Scramble, generated from the code |

### Laravel 13 features in use

- JSON:API resources for every model response.
- PHP attributes for configuration: `#[Fillable]` and `#[Hidden]` on the model, `#[CurrentUser]` injection and `#[IsReadOnly]` annotations in the MCP tool.
- `PrefersJsonResponses` middleware, so clients don't need to send `Accept: application/json`.
- `php artisan dev` through `composer dev`.

### Deliberately not included

Each of these is a good idea for some APIs and dead weight for others, so they're left for you to add:

- **OAuth 2.1 (Laravel Passport)**: needed for third-party apps and for MCP clients that only speak OAuth. The authorization flow needs a browser login and a consent page, so it brings web routes and views into the app. Following the [Laravel MCP docs](https://laravel.com/docs/mcp#authentication), the kit stays on Sanctum until you need it. To add it: install [Passport](https://laravel.com/docs/passport#installation), publish the consent view with `php artisan vendor:publish --tag=mcp-views`, register it with `Passport::authorizationView()`, add a login page, then call `Mcp::oauthRoutes()` and protect the server with `auth:api` in `routes/ai.php`.
- **Passkeys**: Laravel's first-party [`laravel/passkeys`](https://github.com/laravel/passkeys-server) package handles WebAuthn, but signs users in with a session. An API needs it to issue a Sanctum token after the passkey is verified instead, and its relying party is the frontend's domain.
- **Filtering and sorting**: [Spatie Query Builder](https://spatie.be/docs/laravel-query-builder) pairs well with JSON:API resources.
- **Monitoring**: Laravel Nightwatch, Pulse or Telescope.
- **Social login**: Laravel Socialite.

## License

Laravel API Kit is open-sourced software licensed under the [MIT license](LICENSE).
