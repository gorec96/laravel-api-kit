---
paths:
  - 'app/Http/**'
  - 'routes/**'
---

### Controllers

- Controllers are CRUD by design: their only public methods are `index`, `store`, `show`, `update`, and `destroy`.
- Never add a custom method (`login`, `logout`, `resend`, `revoke`). Find the resource being created, updated, or deleted, and give it its own controller:
  - Logging in → `AccessTokenController@store`. Logging out → `AccessTokenController@destroy`.
  - Resending the verification email → `EmailVerificationNotificationController@store`.
  - Changing the password → `PasswordController@update`.
- When an endpoint really does not fit CRUD, use an invokable controller with a single `__invoke()` method, named after the thing, minimally: `EmailVerificationController`.
- Controller names are nouns, never verbs: `EmailVerificationController`, not `VerifyEmailController`.
- Controllers stay thin: resolve the form request, call one action (or query), and return a resource or a small JSON body.
- Controllers never authorize or validate anything: no `abort()`, `abort_if()`, `abort_unless()`, `throw_if()`, `throw_unless()`, `$request->validate()`, `Validator::make()`, or `ValidationException`. Every check lives in the form request of that endpoint.
- `tests/Unit/ArchTest.php` enforces this.

### Form requests

- Never use policies or gates: no `app/Policies`, no `Gate::define()`, no `can:` middleware, no `$user->can()`, no `$this->authorize()`. Token abilities are checked with the `abilities`/`ability` middleware.
- Authorization and validation only ever happen in form requests: authorization in `authorize()`, validation in `rules()`. Never in controllers, actions, or models. This includes `index` and `show` endpoints.
- Create a dedicated form request for each endpoint that checks anything, and never share one between endpoints. Every form request keeps `#[FailOnUnknownFields]`.
- Name it after the controller method it serves: `index` → `List…Request`, `show` → `Show…Request`, `store` → `Create…Request`, `update` → `Update…Request`, `destroy` → `Delete…Request`, and an invokable controller after what it does. For example `AccessTokenController@store` → `CreateAccessTokenRequest`, `ProfileController@destroy` → `DeleteProfileRequest`, `EmailVerificationController` → `CreateEmailVerificationRequest`.
- When hiding something should look like it does not exist, return `Response::denyAsNotFound()` from `authorize()` instead of `false`.
- Put input interpretation in form request methods (`$request->emailOwner()`), and complex checks in `App\Rules` validation rules.
- When the check and the write cannot be split without losing a framework guarantee, the form request method runs the check and hands the write to the action: `CreateNewPasswordRequest::resetPassword()` keeps the password broker's constant-time reset.
- `tests/Unit/ArchTest.php` enforces this.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.
