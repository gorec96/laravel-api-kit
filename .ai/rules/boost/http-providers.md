---
paths:
  - 'app/Features/*/Http/**'
  - 'app/Http/**'
  - 'app/Providers/**'
---

### Authentication

- Tokens are issued by `POST /api/v1/register` and `POST /api/v1/login`, which both require a `device_name`, so every device gets its own token.
- Links sent by email point at `config('app.frontend_url')`, never at a web route of this application.

### Responses

- Return Eloquent models through JSON:API resources (`php artisan make:resource PostResource --json-api`), which extend `Illuminate\Http\Resources\JsonApi\JsonApiResource` and declare `$attributes` and `$relationships`.
- Endpoints that don't return a resource answer with `response()->noContent()` or a small `['message' => ...]` JSON body.
- Validation lives in Form Requests. Shared rules live in the traits in `app/Concerns`.
