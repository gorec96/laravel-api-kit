---
paths:
  - 'app/Features/*/routes.php'
  - bootstrap/app.php
  - 'routes/**'
---

### Routing

- Core endpoints live in `routes/api.php`, the endpoints of a feature in `app/Features/{Name}/routes.php`. Both are served under the `/api/v1` prefix (configured with `apiPrefix` in `bootstrap/app.php`).
- Authenticated endpoints go inside the `auth:sanctum` group. Sensitive endpoints get a `throttle` middleware.
- The MCP server of the `Mcp` feature lives in `routes/ai.php` at `/mcp` and uses the same Sanctum tokens.
