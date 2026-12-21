## API Starter Kit

This application is an API only Laravel application. There is no frontend, no Blade views, no Vite and no web routes. Every response is JSON.

- Clients authenticate with Sanctum personal access tokens: `Authorization: Bearer <token>`. Never add session or cookie based auth flows, CSRF endpoints or redirects. Guests get a JSON `401`.
- Optional functionality (roles and permissions, and whatever comes next) lives in `app/Features/{Name}`, one self-contained folder per feature. The core never depends on it.
- Use the framework and third-party packages as they ship. Do not rebind, decorate, extend or patch their internals (container bindings, internal classes, queries they build) to change their standard behavior: in 99% of cases it is the wrong move. Do it only for a very strong reason that no documented option or configuration can meet, and state that reason in the pull request.
- Run `composer test` before finishing: it runs Rector (dry-run), Pint, Larastan (level max + strict rules), 100% type coverage and the test suite. Every PHP file declares `strict_types`.

@scoped(['routes/**', 'bootstrap/app.php', 'app/Features/*/routes.php'])
### Routing

- Core endpoints live in `routes/api.php`, the endpoints of a feature in `app/Features/{Name}/routes.php`. Both are served under the `/api/v1` prefix (configured with `apiPrefix` in `bootstrap/app.php`).
- Authenticated endpoints go inside the `auth:sanctum` group. Sensitive endpoints get a `throttle` middleware.
- The MCP server of the `Mcp` feature lives in `routes/ai.php` at `/mcp` and uses the same Sanctum tokens.
@endscoped

@scoped(['app/Http/**', 'app/Features/*/Http/**', 'app/Providers/**'])
### Authentication

- Tokens are issued by `POST /api/v1/register` and `POST /api/v1/login`, which both require a `device_name`, so every device gets its own token.
- Links sent by email point at `config('app.frontend_url')`, never at a web route of this application.

### Responses

- Return Eloquent models through JSON:API resources (`php artisan make:resource PostResource --json-api`), which extend `Illuminate\Http\Resources\JsonApi\JsonApiResource` and declare `$attributes` and `$relationships`.
- Endpoints that don't return a resource answer with `response()->noContent()` or a small `['message' => ...]` JSON body.
- Validation lives in Form Requests. Shared rules live in the traits in `app/Concerns`.
@endscoped

@scoped(['tests/**'])
### Testing

- Tests are written with Pest. Every endpoint has feature tests in `tests/Feature`, using `Sanctum::actingAs()` or a real token via `withToken()` when the current token matters.
@endscoped
