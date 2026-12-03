---
paths:
  - 'app/Http/**'
---

# Http

## Revoke tokens when credentials change
Password reset deletes every token of the user, password update deletes all but the current token, account deletion deletes all tokens before deleting the user (personal_access_tokens has no FK cascade). This lives in the UpdateUserPassword, CreatePasswordReset and DeleteUser actions; keep it when touching them. Tests in tests/Feature/Auth and tests/Feature/Settings cover it.
