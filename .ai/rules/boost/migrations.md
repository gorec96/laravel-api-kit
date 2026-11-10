---
paths:
  - 'app/Features/*/migrations/**'
  - 'database/migrations/**'
---

### Migrations

- Migrations only go up: never write a `down` method, and remove it from migrations published by packages. To undo a migration, write a new one.
- `tests/Unit/ArchTest.php` enforces this.
