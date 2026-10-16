---
paths:
  - bootstrap/app.php
  - 'routes/**'
---

### Routing

- All endpoints live in `routes/api.php` and are served under the `/api/v1` prefix (configured with `apiPrefix` in `bootstrap/app.php`).
- Authenticated endpoints go inside the `auth:sanctum` group. Sensitive endpoints get a `throttle` middleware.
- The MCP server lives in `routes/ai.php` at `/mcp` and uses the same Sanctum tokens.
