@scoped(['.github/**'])
### GitHub workflows

Workflows in this repository only ever read the code and report whether it passes. They never write to the repository, GitHub, or production. A workflow that can write is a workflow an attacker can use, through a dependency, a fork, or a pull request.

#### Read-only, always

- Every workflow declares exactly `permissions: contents: read` at the top level, and nothing else. No job or step raises permissions: never `contents: write`, `pull-requests: write`, `issues: write`, `packages: write`, `actions: write`, `deployments: write`, `id-token: write`, `security-events: write`, or `permissions: write-all`. If a feature needs one of these, it does not run in GitHub Actions.
- Workflows never push commits or tags, create releases, comment on pull requests or issues, add labels, publish packages, call the GitHub API with a token, or deploy. Deploys happen from the hosting platform, never from a workflow.
- The only output a workflow may produce is an artifact uploaded with `actions/upload-artifact` and the job status itself.

#### No secrets

- Workflows never use `secrets.*`, never pass `GITHUB_TOKEN` to a step, an `env:`, or an action input, and never contain deploy keys, SSH keys, API keys, or credentials of any kind. A password for a throwaway service container that only exists for the job is the only acceptable kind of "secret".

#### Safe triggers and inputs

- Only `push`, `pull_request`, `schedule`, and `workflow_dispatch` trigger workflows. Never `pull_request_target`, `workflow_run`, `issue_comment`, `issues`, `discussion`, or `repository_dispatch`: those run with a privileged token or on input from strangers.
- Never interpolate `$@{{ github.event.* }}`, `$@{{ github.head_ref }}`, or any other user-controlled value directly into `run:`. Pass it through `env:` and read it as a shell variable.
- Jobs run on GitHub-hosted `ubuntu-latest` runners only, never self-hosted, and always with a `timeout-minutes`.

#### Trusted actions only

- Third-party actions are pinned to a full commit SHA with the version in a comment, and Dependabot (`.github/dependabot.yml`) keeps them current. A tag can be moved to malicious code; a SHA cannot.
- Only actions from GitHub (`actions/*`) and from the vendor of the tool being installed (`shivammathur/setup-php`). No unknown marketplace actions, however convenient.
- `actions/checkout` runs with `persist-credentials: false`, so the token never lingers in `.git/config` for later steps to find.
- Dependencies are installed from the lockfile only (`composer install`).

#### Review

- Any change under `.github/` is first reviewed for four questions: which permissions, which triggers, which secrets, which interpolations. If the answer to any of them changed, the change is rejected.
@endscoped
