<laravel-boost-guidelines>
=== .ai/api-kit rules ===

## API Starter Kit

This application is an API only Laravel application. There is no frontend, no Blade views, no Vite and no web routes. Every response is JSON.

- Clients authenticate with Sanctum personal access tokens: `Authorization: Bearer <token>`. Never add session or cookie based auth flows, CSRF endpoints or redirects. Guests get a JSON `401`.
- Optional functionality (roles and permissions, and whatever comes next) lives in `app/Features/{Name}`, one self-contained folder per feature. The core never depends on it.
- Use the framework and third-party packages as they ship. Do not rebind, decorate, extend or patch their internals (container bindings, internal classes, queries they build) to change their standard behavior: in 99% of cases it is the wrong move. Do it only for a very strong reason that no documented option or configuration can meet, and state that reason in the pull request.
- Run `composer test` before finishing: it runs Rector (dry-run), Pint, Larastan (level max + strict rules), 100% type coverage and the test suite. Every PHP file declares `strict_types`.

=== .ai/data rules ===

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

- Use encrypted Eloquent casts for stored content that contains or can reasonably contain sensitive information: private free-text fields, and non-public personal or contact details.
- Ordinary operational metadata (timestamps, booleans, counters, foreign keys, status enums, routine preferences such as `locale`) uses normal column types and casts.
- Encrypted content must not have an unencrypted duplicate for searching or indexing.

#### Expose nothing by default

- Every model declares what may leave the server: `#[Hidden([...])]` covering every column that is not public, or `#[Visible([...])]` with an explicit allowlist. New columns are hidden until someone proves they must be visible.
- Models reach the API only through a JSON:API resource that lists its attributes explicitly, never by returning the model.
- Only the user themselves sees their own account. Responses and validation messages never reveal whether another account exists or anything about it: `POST /forgot-password` answers the same either way.

#### Delete everything with the account

- `App\Actions\DeleteUser` erases everything stored about a person. Any new table, column, or stored file that relates to a user must cascade on delete or be removed explicitly in `DeleteUser`, and be covered by `tests/Feature/Settings/ProfileTest.php`, or by the feature's own tests when it belongs to a feature in `app/Features`.
- Polymorphic tables have no foreign key to cascade: `DeleteUser` deletes the user's `personal_access_tokens` itself. What a feature in `app/Features` stores is erased by the feature itself, never by `DeleteUser`.

#### Third parties and uploads

- Request the narrowest scopes and API permissions that work.
- Before sending user content to a third party (an AI provider through `laravel/ai`, for example), send only the text the call needs: no emails, ids, IP addresses, or other users' data.
- Uploaded files are re-encoded, stored under a random name on a private disk, and served through an authorizing endpoint. Never keep the original upload, its original filename, or its metadata (EXIF, location).

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== dedoc/scramble/core rules ===

## Scramble

This project uses `dedoc/scramble` to generate OpenAPI documentation from application code. Prefer inference over redundant annotations.

Follow the `scramble-development` skill when changing API endpoints or the resources, FormRequests, shared types, and authentication they use, or when configuring or troubleshooting Scramble documentation.

</laravel-boost-guidelines>

<!-- sdd:memory -->
## Memory

This project keeps what agents learn as plain Markdown files, so any coding agent can read and write it.

- `.ai/memory/`: project memory, committed. It holds what every teammate needs.
- `.ai/memory.local/`: personal memory, git-ignored. It holds how this user wants to work and be answered.

**Read.** Both `MEMORY.md` indexes, one line per area, are imported below, so Claude Code loads them into every session and every subagent; an agent that does not expand `@` imports reads them at the start of every session. Before working on an area, read its file.

@.ai/memory.local/MEMORY.md
@.ai/memory/MEMORY.md

**Write without being asked** when the user states a preference or corrects you, when a decision is taken together with its reason, when a term gets clarified, or when something non-obvious bites. One question picks the folder: would a teammate need it? If yes, it goes in `.ai/memory/`; if not, in `.ai/memory.local/`.

**Format.** Write one file per area (`{area}.md`, kebab-case, e.g. `billing.md`), never one file per fact or per term. An area is a part of the product a teammate works on (billing, sign-in, candidates). Add to an existing area whenever the entry fits there, and open a new one only for a part of the product that has none yet:

```markdown
# {Area}

{One line: what this area covers.}

## Terms

### {Term}
{Definition: what the word means and what tells it apart from its neighbours, about 3 sentences. Cross-reference other terms in **bold**.}
_Avoid_: {synonyms not to use, each with a short reason}

## Decisions

- **{Title}**: {the decision}. Why: {the reason}.

## Gotchas

- **{Title}**: {what goes wrong and how to avoid it}.

## Preferences

- **{Title}**: {the preference}. Why: {the reason}.
```

Only the `### ` headings are terms. A section with nothing in it is left out.

**Index.** `MEMORY.md` has one line per area, in this form: `- [{Area}]({area}.md): {what it covers}`. The terms are the `### ` headings of the area files: `grep -H '^### ' .ai/memory/*.md` lists them. Add or update the line whenever an area file changes.

**Keep it true.** Update an existing entry instead of adding a near-duplicate, and delete an entry that turned out to be wrong. Never write secrets, credentials or personal data about customers: `.ai/memory/` is committed. Don't save what the repository already records: code structure, git history, specs and task files under `.ai/features/`, or rules already written in this file or in CLAUDE.md. Entry prose follows the language code in `.ai/.language`.
<!-- /sdd:memory -->
