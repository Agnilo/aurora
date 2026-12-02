# Aurora browser tests (Playwright)

Install from the Aurora root (PowerShell):

```powershell
npm.cmd install --save-dev @playwright/test
npx.cmd playwright install chromium
node tests/e2e/run.mjs
```

Optional: import your current translations CSV into the temporary test DB:

```powershell
node tests/e2e/run.mjs --translations "$HOME\Downloads\translations_2026_12_01.csv"
```

The runner copies the project source and already installed dependencies into a newly created OS temporary directory, creates a new SQLite file, and checks its path before migrating. It does not copy the existing `.env`, storage, SQLite files, cached bootstrap configuration, Git history, or public storage link. It starts isolated local PHP (18081) and Vite (15300) processes. It refuses to use occupied ports and checks a unique server marker before starting Playwright. No real user is needed. The synthetic user passwords, coins and mascot layers exist only in the temporary environment. It stops its own child processes and attempts to delete the temporary directory on completion. It prints a retained directory path if cleanup fails.

Node 18+ (prefer the Node version already supported by the project's Vite installation), PHP with PDO SQLite, existing Composer/npm dependencies, and Playwright's Chromium are required. Initial fixture creation copies dependencies and can use disk space. Tests are sequential and use independent browser contexts; each entire runner invocation starts with a new database. Optional Playwright args can be passed after `run.mjs`, e.g. `--headed`, `--grep "Task first completion"`.

View the HTML result:

```powershell
npx.cmd playwright show-report playwright-report/aurora-e2e
```

Results and server logs: `test-results/aurora-e2e` and `test-results/aurora-e2e-server`. Keep test output directories out of Git (`/test-results/` and `/playwright-report/`). The test suite tests 19 Chromium scenarios, not every possible action, screen size or browser. The fixture provides essential translations and synthetic catalog data; the optional CSV allows closer localization checks. Production build, full accessibility, load and cross-browser testing are separate tasks.
