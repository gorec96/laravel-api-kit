### Data

Assume the database has already been leaked. Every column, row, cache entry, log line, and file we keep is something an attacker already has. The safest data is the data we never stored.

#### Store as little as possible

- Do not add a column, table, cache key, or file unless the feature cannot work without it. "Might be useful later", analytics, debugging, and convenience are not reasons to store anything.
- Derive instead of storing: counts, flags, and anything computable from data we already hold are queried or computed, never persisted. Caching a computation is fine when the cache entry has a TTL and holds nothing sensitive.
- Keep only what is used. A value fetched from a third party that is never returned or acted on is dropped on the spot.
- Prefer short-lived over permanent: nonces and markers live in the cache with a TTL, not in a table.
- Every new column needs three answers in the migration's pull request: why the feature cannot work without it, who is allowed to see it, and when it is deleted. If any answer is "not sure", do not add the column.

#### Name timestamps after the moment

- Every date or time column ends in `_at` and names the moment it records: `created_at`, `email_verified_at`, `last_used_at`, `expires_at`. Never `_since`, `_on`, `_date`, `_time`, or a bare noun.

#### Never store secrets

- Never persist plain text tokens, secrets, passwords, private keys, OAuth tokens, API keys, or raw signatures. Sanctum and the password broker store only hashes, and a new API token is shown once, in the response that creates it.
- The one secret stored in a way that can be read back is the confirmed TOTP secret of two-factor authentication (`users.two_factor_secret`), because codes are computed from it. It uses the `encrypted` cast, is hidden, has no plain duplicate, and is erased when two-factor authentication is turned off or the account is deleted. Recovery codes are stored only as hashes.
- Credentials the app needs come from the environment through `config/`, never from a table, a seeder, a test fixture, or a committed file.
- A short-lived secret that must be held between requests goes in the cache, encrypted with `Crypt::encryptString()`, with a TTL shorter than its lifetime. Never in the database, never unencrypted.
- Never log or report a secret, a request body, an email address, or a full request. Log identifiers (user id, token id, request id, status code) and nothing else.
- Never put a secret in a job payload, a queued notification, a URL, or a response it does not belong to. The one exception is the queued password reset email, which has to carry its single-use, expiring token.

#### Encrypt sensitive content

- Use encrypted Eloquent casts for stored content that contains or can reasonably contain sensitive information: private message bodies, private free-text fields, and non-public personal or contact details.
- Ordinary operational metadata (timestamps, booleans, counters, foreign keys, status enums, routine preferences such as `locale`) uses normal column types and casts.
- Encrypted content must not have an unencrypted duplicate for searching or indexing.

#### Expose nothing by default

- Every model declares what may leave the server: `#[Hidden([...])]` covering every column that is not public, or `#[Visible([...])]` with an explicit allowlist. New columns are hidden until someone proves they must be visible.
- Models reach the API only through a JSON:API resource that lists its attributes explicitly, never by returning the model.
- Only the user themselves sees their own account. Responses and validation messages never reveal whether another account exists or anything about it: `POST /forgot-password` answers the same either way.

#### Delete everything with the account

- `App\Actions\DeleteUser` erases everything stored about a person. Any new table, column, or stored file that relates to a user must cascade on delete or be removed explicitly in `DeleteUser`, and be covered by `tests/Feature/Settings/ProfileTest.php`, or by the feature's own tests when it belongs to a feature in `app/Features`.
- Polymorphic tables have no foreign key to cascade: `DeleteUser` deletes the user's `personal_access_tokens` itself. What a feature in `app/Features` stores is erased by the feature itself, never by `DeleteUser`: when an agent starts remembering conversations, the `Ai` feature must delete the user's `agent_conversations` and `agent_conversation_messages` from a `deleting` model event.

#### Third parties and uploads

- Request the narrowest scopes and API permissions that work.
- Before sending user content to a third party (an AI provider through `laravel/ai`, for example), send only the text the call needs: no emails, ids, IP addresses, or other users' data.
- Uploaded files are re-encoded, stored under a random name on a private disk, and served through an authorizing endpoint. Never keep the original upload, its original filename, or its metadata (EXIF, location).

@scoped(['database/migrations/**', 'app/Features/*/migrations/**'])
### Migrations

- Migrations only go up: never write a `down` method, and remove it from migrations published by packages. To undo a migration, write a new one.
- `tests/Unit/ArchTest.php` enforces this.
@endscoped
