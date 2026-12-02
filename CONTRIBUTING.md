# Contributing

This project uses a simple branch and pull request workflow. `main` always holds the latest reviewed version, so nobody commits to it directly.

## Workflow

1. Start from an up-to-date `main`:
   ```
   git switch main
   git pull
   ```
2. Create a branch for one purpose:
   ```
   git switch -c type/short-description
   ```
3. Make small commits on the branch.
4. Push the branch and open a pull request on GitHub:
   ```
   git push -u origin type/short-description
   ```
5. Read your own diff, then merge the pull request and delete the branch.
6. Update your local `main`:
   ```
   git switch main
   git pull
   git branch -d type/short-description
   ```

## Branch names

Use `type/short-description` in lowercase with hyphens.

| Type | Use for | Example |
|---|---|---|
| `feat` | A new feature | `feat/staff-login` |
| `fix` | A bug fix | `fix/appointment-status` |
| `docs` | Documentation only | `docs/update-roadmap` |
| `chore` | Tooling, dependencies, setup | `chore/add-ci` |

## Commit messages

Use Conventional Commits: `type: short summary in present tense`.

Examples: `feat: add staff login`, `fix: correct appointment status mapping`, `docs: update PRD scope`.

## Pull request checklist

- The branch does one thing.
- Docs are updated if behaviour or scope changed.
- No real patient data, secrets or `.env` files are included.
- Tests pass (once the project has tests).

## Project rules

- All data in this repository is synthetic. Never commit real patient information.
- Never commit secrets. Use `.env.example` for configuration templates.
- Record significant technical decisions as an ADR in `docs/adr/`.