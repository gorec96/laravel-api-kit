---
paths:
  - '**/*.php'
---

# Php

## Attributes first
Whatever Laravel (or a package) can express as a PHP attribute is written as an attribute, not as a property, method override or helper call. Examples: #[CurrentUser] User $user instead of $request->user(), #[Fillable]/#[Hidden]/#[UseFactory] on models, #[UseModel] on factories, #[Signature]/#[Description] on commands, queue attributes (#[Tries], #[Timeout], ...) on jobs. Check vendor/laravel/framework/src/**/Attributes before adding a property-based config.
