# 11. Risks and technical debt

Each item is seen in the code or config. The suggested mitigation is a
proposal and is not implemented.

| ID | Risk or debt | Evidence | Suggested mitigation |
|----|--------------|----------|----------------------|
| R-01 | **Personal data reachable by any staff user.** The customer list, the customer detail and the lost-customer list return email and phone. The policy `viewAny` and `view` return true, and the lost-customer controller has no role check. | `backend/app/Policies/CustomerPolicy.php`, `backend/app/Http/Controllers/Api/V1/Crm/LostCustomerController.php`, `backend/app/Domain/Crm/Resources/LostCustomerResource.php` | Add an admin check to the lost-customer list. Limit the fields returned to employees, or restrict them by branch or assignment. |
| R-02 | **Admin-only page is guarded only in the browser.** `/crm/lost` is restricted by `RoleRoute` in the SPA. The API route has no role middleware. | `frontend/src/App.tsx`, `frontend/src/app/RoleRoute.tsx`, `backend/routes/api.php` | Enforce the role in the API, as `CampaignController` already does. |
| R-03 | **Stale store feed.** The feed is cached for up to 300 seconds, so available stock can be wrong for that long. | `backend/app/Http/Controllers/Api/V1/Store/ProductFeedController.php`, `backend/config/crm.php` | Document the delay for the store. Clear the cache key on each sale, or lower the TTL. |
| R-04 | **Stock adjustments have no UI or API.** Demo stock is changed with tinker or SQL. | `README.md` (step 2 of the demo) | Add an adjustment action that writes through `InventoryService::applyMovement`. |
| R-05 | **Default database passwords in Compose.** `docker-compose.yml` has fallback values for the MySQL user and root passwords. | `docker-compose.yml` | Require the variables, or document that the fallbacks are for local use only. |
| R-06 | **Root and frontend env files are not ignored by git.** Only `backend/.gitignore` ignores `.env`. The root `.gitignore` lists `node_modules` only. `frontend/.gitignore` has no env rule. | `.gitignore`, `frontend/.gitignore`, `backend/.gitignore`, `README.md` | Add `.env` rules to the root and frontend ignore files. |
| R-07 | **Seeder prints a store API token to the console.** The token has `store:read` ability. | `README.md` (demo credentials section says the seeder prints it; the seeder file was not read, TODO: verify), `backend/database/seeders/` | Print only a masked token, or ask for a token to be minted when needed. |
| R-08 | **Migrations are manual.** The entrypoint does not run them, so a new environment can start without a schema. | `docker/php/entrypoint.sh`, `README.md` | Document the step in the first-boot check, or add an explicit compose profile for migrations. |
| R-09 | **Version statement mismatch.** README says PHP 8.4. Composer requires `^8.3`. | `README.md`, `backend/composer.json` | Align the README with `backend/composer.json`, or raise the minimum version. |
| R-10 | **Unused assignment states.** `contacted` and `expired` exist in the enum but no code sets them. | `backend/app/Domain/Crm/Enums/AssignmentStatus.php`, `README.md` | Remove them, or add the code that sets them. |
| R-11 | **Two Vite setups.** `frontend/` and `backend/resources/js` both use Vite. | `frontend/vite.config.ts`, `backend/vite.config.js`, `CLAUDE.md` | Keep only one asset pipeline, or name the purpose of each in one place. |
| R-12 | **Lost detection is not tested for the scheduler.** The command is tested, but the daily schedule is not. | `backend/routes/console.php`, `backend/tests/Feature/Crm/DetectLostCustomersTest.php` | Add a schedule test. |
| R-13 | **No failed-job handling found.** Queued listeners retry 3 times. No code handles a final failure. | `docker-compose.yml`, `backend/app/Domain/Sales/Listeners/SendInvoice.php` | Add a `failed` method or an alert on failed jobs. TODO: verify. |
