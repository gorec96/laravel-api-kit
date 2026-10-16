---
paths:
  - 'config/**'
---

# Config

## Cast env() to string in published configs
Larastan (level max + phpstan-strict-rules) analyses config/. When a package config passes env() to a string function (explode, rtrim, ...), cast it: `explode(',', (string) env('KEY', 'default'))`. Apply this after every vendor:publish of a config file.
