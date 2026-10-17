# Laravel API Starter Kit

A modern, AI-first, API-only starter kit for Laravel 13. No frontend, no Blade, no Vite: just a clean JSON API with token authentication, JSON:API responses, an MCP server for AI agents and a test suite that covers every endpoint.

It is built the way the official Laravel starter kits are built: the same skeleton, the same conventions, the same tooling, only with the frontend taken out and the API pieces put in.

## Requirements

- PHP 8.4+
- Composer

## Installation

```bash
git clone <this-repository> my-api
cd my-api
composer setup
composer dev
```

`composer setup` installs the dependencies, creates `.env`, generates the app key, migrates the SQLite database and runs `php artisan boost:install` to set up your AI agents. `composer dev` starts the server, the queue worker and the log tail together.

The API is served at `http://localhost:8000/api/v1`.

## What's Inside

| Concern | Choice |
| --- | --- |
| Framework | Laravel 13 |
| Authentication | Laravel Sanctum personal access tokens |
| Responses | First-party JSON:API resources (`JsonApiResource`) |
| AI tooling | Laravel Boost, Laravel MCP, Laravel AI SDK |
| Testing | Pest |
| Code style | Laravel Pint, strict preset (`strict_types`, final classes, strict comparison) |
| Static analysis | Larastan, level max + phpstan-strict-rules |
| Refactoring | Rector (type declarations, dead code, code quality) |
| Type coverage | Pest type coverage, 100% required |
| API documentation | Scramble (OpenAPI 3.1) |
| CI | GitHub Actions on PHP 8.4 and 8.5 |

## Endpoints

All endpoints are prefixed with `/api/v1`.

| Method | URI | Auth | Description |
| --- | --- | --- | --- |
| `POST` | `/register` | | Create an account and receive a token |
| `POST` | `/login` | | Exchange credentials for a token |
| `POST` | `/forgot-password` | | Email a password reset link |
| `POST` | `/reset-password` | | Reset the password, revoking every token |
| `GET` | `/email/verify/{id}/{hash}` | Signed URL | Verify the email address |
| `POST` | `/email/verification-notification` | Token | Resend the verification email |
| `DELETE` | `/logout` | Token | Revoke the current token |
| `GET` | `/user` | `profile:read` | Show the authenticated user |
| `PATCH` | `/user` | Full token | Update name and email |
| `DELETE` | `/user` | Full token | Delete the account (requires `password`) |
| `PUT` | `/user/password` | Full token | Change the password, signing out other devices |
| `GET` | `/user/tokens` | Full token | List the user's tokens, paginated |
| `POST` | `/user/tokens` | Full token | Create a token limited to some abilities |
| `DELETE` | `/user/tokens/{token}` | Full token | Revoke one token |

Plus `GET /up` for health checks and `/mcp` for AI agents.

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

The abilities a token may be granted are the cases of `App\Enums\TokenAbility`. Add yours there and protect the routes with Sanctum's `abilities` and `ability` middleware, or check `$user->tokenCan()` in your policies. Managing the account and its tokens always needs a full token, so a limited token can never grant itself more. MCP tools follow the same rule through `shouldRegister`: an agent only sees the tools its token allows.

### Emailed links

Links in emails point at your frontend, which completes the flow by calling the API:

- **Password reset**: `{FRONTEND_URL}/reset-password?token=...&email=...`. Post `token`, `email`, `password` and `password_confirmation` to `/api/v1/reset-password`.
- **Email verification**: `{FRONTEND_URL}/verify-email?url=/api/v1/email/verify/...`. Send a `GET` to your API base URL followed by `url`. The path carries its own signature and expiry, so no token is needed and it only ever targets your API.

Emails are sent in the user's language: pass `locale` (`en` or `it`) to `/register` or `PATCH /user`. Without it they use `APP_LOCALE`. The `User` implements Laravel's `HasLocalePreference`, so queued emails keep the language too. Supported languages are the cases of `App\Enums\Language`, with their translations in `lang/{locale}.json`. API errors and messages stay in English.

Unverified users can use every endpoint. Add the `verified` middleware to the routes that need a verified email: unverified users get a JSON `403`.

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

Errors use Laravel's JSON format and are always JSON, even when the client doesn't send an `Accept` header: a `message`, plus an `errors` bag keyed by field for `422` validation errors. Guests get `401`, tokens without the needed ability `403`, rate limited clients `429`.

Every response carries a `Request-Id` header (exposed to browsers through CORS). The same ID is attached to every log entry written during the request and to the jobs it queues, through Laravel's [Context](https://laravel.com/docs/context), so an error a client reports can be found in the logs.

## AI First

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

### MCP Server

Your application is itself an MCP server. `routes/ai.php` exposes `App\Mcp\Servers\AppServer` at `/mcp`, protected by the same Sanctum tokens as the rest of the API, so an agent always acts on behalf of a real user and can never see more than that user can.

```bash
php artisan make:mcp-tool ListOrdersTool
php artisan mcp:inspector mcp
```

The included `CurrentUserTool` is a small, tested example to copy from.

### Laravel AI SDK

The [Laravel AI SDK](https://laravel.com/docs/ai-sdk) is installed and configured (`config/ai.php`), so building agents, embeddings or structured output is one `php artisan make:agent` away. Add a provider key to `.env` to get started.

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
| `QUEUE_CONNECTION` | `database` | Where queued jobs and emails run |

Verification and password reset emails go through the queue, so a slow or failing mail server never holds up a request. Pick the driver with `QUEUE_CONNECTION`, the code stays the same:

| Driver | Worker | Use it when |
| --- | --- | --- |
| `database` | `php artisan queue:work` | Default, nothing else to run |
| `redis`, `sqs`, `beanstalkd` | `php artisan queue:work` | You already run that service (`sqs` needs `aws/aws-sdk-php`) |
| `deferred` | None | No worker: jobs run in the same process after the response is sent, and are lost if it dies |
| `sync` | None | Tests only: jobs run inside the request again |

Rate limits are defined in `App\Providers\AppServiceProvider`: 60 requests per minute for the API, 5 login attempts per minute per email and IP, 6 per minute for the other sensitive endpoints. In production, passwords must be at least 12 characters, mixed case, with numbers and symbols, and not found in known data breaches.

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
| Profile management | Show, update (re-verifies a changed email), delete |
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
| Health check | `/up` |
| Tests | Pest feature tests for every endpoint |
| Code quality | Rector, Pint, Larastan and CI |
| AI tooling | Boost, MCP server, AI SDK |
| API documentation | Scramble, generated from the code |

### Laravel 13 features in use

- JSON:API resources for every model response.
- PHP attributes for configuration: `#[Fillable]` and `#[Hidden]` on the model, `#[CurrentUser]` injection and `#[IsReadOnly]` annotations in the MCP tool.
- `PrefersJsonResponses` middleware, so clients don't need to send `Accept: application/json`.
- `php artisan dev` through `composer dev`.

### Deliberately not included

Each of these is a good idea for some APIs and dead weight for others, so they're left for you to add:

- **OAuth 2.1 (Laravel Passport)**: needed for third-party apps and for MCP clients that only speak OAuth. The authorization flow needs a browser login and a consent page, so it brings web routes and views into the app. Following the [Laravel MCP docs](https://laravel.com/docs/mcp#authentication), the kit stays on Sanctum until you need it. To add it: install [Passport](https://laravel.com/docs/passport#installation), publish the consent view with `php artisan vendor:publish --tag=mcp-views`, register it with `Passport::authorizationView()`, add a login page, then call `Mcp::oauthRoutes()` and protect the server with `auth:api` in `routes/ai.php`.
- **Two-factor authentication and passkeys**: provided by Laravel Fortify in the official starter kits.
- **Filtering and sorting**: [Spatie Query Builder](https://spatie.be/docs/laravel-query-builder) pairs well with JSON:API resources.
- **Roles and permissions**: start with Laravel's policies and gates; reach for a package when they're not enough.
- **Monitoring**: Laravel Nightwatch, Pulse or Telescope.
- **Social login**: Laravel Socialite.

## License

The Laravel API Starter Kit is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
