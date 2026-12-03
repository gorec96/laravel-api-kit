---
name: creating-features
description: "Step-by-step procedure for adding an optional feature to this API kit, from the empty folder in app/Features to a green build. Use when asked to create, add, scaffold or plan a new feature or module (a blog, billing, teams, notifications...), when deciding whether something belongs in the core or in app/Features, or when hooking a feature into code outside its folder."
---

# Creating a feature

A feature is optional code that a new project keeps or deletes with `php artisan features:select`. This skill is the order of the work. The rules every step must follow live in one place, `.ai/rules/boost/features.md` (compiled from `.ai/guidelines/features.blade.php`): read it before step 2, together with every rule file `.ai/rules/index.md` maps to the paths you will touch. Do not restate those rules elsewhere; if one is wrong, change it there.

## 1. Decide whether it is a feature

- Every project needs it (registration, login, profile, tokens): it is core and lives in `app/`, not here.
- Some projects need it and the core can work without it: it is a feature. Name it in PascalCase after what it provides (`Roles`, `Billing`, `Teams`).
- If it needs another feature to work (permissions need `Roles`, MCP tools need `Mcp`), it will list it in `requires`.
- If it needs a new Composer package, ask the user before installing it.

## 2. Create the folder and the manifest

Create `app/Features/{Name}/feature.json`:

```json
{
    "description": "One line, shown by features:select",
    "packages": ["vendor/package-only-this-feature-needs"],
    "files": ["config/{name}.php"],
    "requires": ["Roles"]
}
```

Leave out the keys it does not need. `app/Features/Roles` is the complete example to copy the shape from.

## 3. Write the code inside the folder

The folder mirrors `app/`, and nothing has to be registered: `routes.php`, `migrations/` and `lang/` are loaded automatically.

- `make:*` commands write to `app/`: move each generated class into `app/Features/{Name}/...` and fix its namespace.
- Migrations: `php artisan make:migration create_posts_table --path=app/Features/{Name}/migrations --no-interaction`. Every new column needs the three answers of the data rules (why, who sees it, when it is deleted).
- Models name their factory with `#[UseFactory]`, and the factory lives in `app/Features/{Name}/Factories`.
- Endpoints follow the core: an action per write (`Create`, `Update`, `Delete`), a form request per controller method that authorizes and validates, a JSON:API resource per model. Every authenticated route declares the token abilities it needs.
- Code that runs at boot (commands, listeners, rate limiters) goes in the feature's own service provider.

## 4. Hook into the rest of the code with tagged lines

Wherever the feature must touch a file outside its folder, add one line that ends with `// feature:{Name}` (`# feature:{Name}` in `.env.example`):

- a trait on `User`: `use HasPosts; // feature:{Name}`;
- its service provider in `bootstrap/providers.php`;
- a permission case in `App\Features\Roles\Enums\Permission`, an MCP tool in `AppServer`, a seeder call, a scheduled command.

`features:select` deletes these lines with the feature, so each one must stand alone: never tag an import or one line of a multi-line statement.

## 5. Erase the user's data with the account

Whatever the feature stores about a user is deleted when the account is: a foreign key with `cascadeOnDelete()`, or a `deleting` model event in the feature for what has no foreign key. Never edit `App\Actions\DeleteUser` for it. `tests/Feature/Features/Roles/UserRoleTest.php` ("deleting the account erases its roles") is the test to copy.

## 6. Test it

Tests go in `tests/Feature/Features/{Name}`, with shared setup in `beforeEach`, never in a global function. Cover every endpoint: the happy path, a token without the needed ability (`403`), another user's data (`404`), invalid input (`422`), and the account deletion from step 5.

## 7. Prove the project works without it

The `features` CI job deletes each feature and runs every check again. Run the same check before pushing, in a throwaway copy so the working tree is never touched:

```bash
git add -A
git worktree add --detach ../feature-check $(git stash create)
cd ../feature-check
composer setup
php artisan features:select --delete={Name}
composer test
cd -
git worktree remove --force ../feature-check
```

`git stash create` snapshots the uncommitted work without changing anything; on a clean tree, use `HEAD` instead. If `features:select` exits with `2`, another feature requires this one: delete both together.

Then run `composer test` in the project itself.

## 8. Document it

Add the feature to the table in the `Features` section of `README.md` and `README.it.md`, and give it its own subsection when it has endpoints or setup. The two files change together (`.ai/rules/docs.md`).
