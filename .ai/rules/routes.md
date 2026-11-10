---
paths:
  - routes/api.php
  - 'app/Features/*/routes.php'
---

# Routes

## Email verification route stays signed:relative
The verification email links to FRONTEND_URL/verify-email?url=<relative signed path> (VerifyEmail::createUrlUsing in AppServiceProvider), and the frontend calls that path on the API. The route must keep the `signed:relative` middleware and the `verification.verify` name; switching to `signed` breaks every emailed link.

## Account and credential routes require a full token
Routes that change the account, its credentials, its tokens or what anyone may do (profile update/delete, password, /user/tokens, the roles of the Roles feature) stay in the `abilities:*` group, so a token limited by App\Enums\TokenAbility can never grant itself more. New abilities are cases of TokenAbility, checked with the `abilities`/`ability` middleware or tokenCan(); MCP tools gate themselves with shouldRegister + tokenCan. In tests, Sanctum::actingAs($user) without abilities denies every ability: pass ['*'] or the needed ones.
