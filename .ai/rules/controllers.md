---
paths:
  - 'app/Http/Controllers/**'
---

# Controllers

## Scramble SE001 on plainTextToken is a false positive
`php artisan scramble:analyze --fail-on-unknown` reports SE001 UnknownType for `createToken(...)->plainTextToken` in the login and register responses, but the exported OpenAPI document types `token` as string. Don't add Scramble attributes or casts to silence it, and don't gate CI on --fail-on-unknown.
