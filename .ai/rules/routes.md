---
paths:
  - routes/api.php
---

# Routes

## Email verification route stays signed:relative
The verification email links to FRONTEND_URL/verify-email?url=<relative signed path> (VerifyEmail::createUrlUsing in AppServiceProvider), and the frontend calls that path on the API. The route must keep the `signed:relative` middleware and the `verification.verify` name; switching to `signed` breaks every emailed link.
