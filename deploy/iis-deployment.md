# IIS Deployment Notes

## Root cause and routing

The checked-in `public/web.config` had URL Rewrite rules but no IIS default-document entry. Its catch-all rewrite deliberately excludes directories, so a request for `/` remains the physical `public/` directory. If IIS does not have `index.php` in its inherited default-document list, it returns the directory-level 403 shown in production. The config now explicitly selects `index.php`; directory browsing remains disabled.

The repository alone cannot confirm the live IIS site's configured physical path or installed modules. The site root must be the project's `public` directory, not the repository root. This is also required by `public/index.php`, which loads the application from its parent directory. Pointing IIS at the repository root can expose non-public project files and is not a workaround.

## IIS host requirements

- Set the site's physical path to `<deployment-folder>\public`. Keep `app`, `writable`, `vendor`, `spark`, Composer files, and the rest of the CodeIgniter project alongside `public` as expected by the existing paths configuration.
- Install/enable IIS URL Rewrite (2.x) and the IIS CGI/FastCGI feature. Configure the host's PHP manager/Plesk handler for `*.php` to use PHP 8.2 or newer through FastCGI. Do not copy a machine-specific `php-cgi.exe` path into `web.config`.
- Use the hosting control panel's supported PHP configuration and enable the required CodeIgniter extensions, including `intl`, `mbstring`, `mysqli`, `curl`, `openssl`, `fileinfo`, and `gd` or `imagick` as needed.
- Keep directory browsing disabled. Ensure `index.php` is an enabled IIS default document; `public/web.config` now sets it explicitly.
- Grant the IIS application-pool identity read/list/traverse/execute access to the deployed application files and folders. Grant write/modify access only to required runtime paths under `writable/` (cache, logs, sessions, uploads/evidence). Do not grant broad write access to the project or use `Everyone` permissions.
- Keep `.env`, database credentials, backups, and writable data outside the web root. Deploy `CI_ENVIRONMENT = production` and `app.baseURL = 'https://YOUR-DOMAIN/'` in the server-only `.env`; do not deploy the local `.env` or use `http://localhost:8080/` in production.

## Clean URL behavior

IIS rewrites non-file, non-directory requests to `public/index.php`. CodeIgniter then handles the existing route table:

| URL | Existing application route |
| --- | --- |
| `/` | `Home::index` (public home; authenticated users are redirected to their panel) |
| `/about` | `ClientWebsiteController::about` |
| `/business-plan` | `ClientWebsiteController::businessPlan` |
| `/contact` | `ClientWebsiteController::contact` |
| `/register` | Registration controller |
| `/login` | Login controller |
| `/admin/login` | Admin login controller |

These do not conflict with static frontend files: the frontend is rendered by the application, and its asset URLs are generated from `site_url()`/`base_url()`. The existing localhost value in `app/Config/App.php` is the development fallback; production must override it in `.env`.

## Deployment and smoke check

Re-upload the changed `public/web.config`. Confirm the deployed `public/index.php`, `app/Config/Routes.php`, `app/Controllers/ClientWebsiteController.php`, `app/Controllers/Home.php`, and `NextBitGlobal/` files are present from the same application release; those files were not changed for this IIS fix. Do not overwrite the server `.env`, run migrations, or modify the production database for this deployment-only repair.

After confirming the IIS physical path, Rewrite module, FastCGI handler, and permissions, request each URL above and verify the expected page or authentication redirect. If `/` still returns 403, check the actual IIS physical path, whether `public/web.config` is deployed and honored, and IIS logs/configuration for a locked `defaultDocument` section. If a non-root clean URL returns 404, verify the URL Rewrite module and deployed rewrite rules.
