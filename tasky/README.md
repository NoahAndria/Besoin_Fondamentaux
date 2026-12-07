# FlightPHP task manager

## Run

1. Install PHP dependencies with `composer install`.
2. Import the MySQL schema and development accounts:

   ```sh
   mysql -u root -p < sql/users.sql
   mysql -u root -p < sql/tasks.sql
   ```

   The script creates the `example` database, `roles` and `users` tables. If you use
   another database name, change both SQL scripts and `app/config/config.php`.
   Re-running the script preserves existing accounts and passwords.
   `tasks.sql` creates `tasks` and `task_details` with three demo tasks and nine
   details. Import it once: importing it again adds another set of demo tasks.
3. Set your MySQL credentials in `app/config/config.php`. Use `config_sample.php`
   if the local config is missing. PHP needs the `pdo_mysql` extension.
4. Run `composer start` and open http://localhost:8000/login.

| Email | Password | Role | Redirect |
| --- | --- | --- | --- |
| admin@example.com | Admin123! | ADMIN | /admin-page |
| user@example.com | User123! | USER | /user-page |
| user2@example.com | User123! | USER | /user-page |

These are public development credentials; remove these accounts before deployment.
`config.php` is currently tracked; keep real database credentials out of commits.

## Existing database: add active accounts

If you already imported the earlier users schema, run this migration once before
using this version (fresh databases already get the column from `users.sql`):

```sh
mysql -u root -p < sql/add_user_active.sql
```

Existing users default to active. Change `USE example` in the migration if needed.
The boolean CHECK constraint requires MySQL 8.0.16 or newer for enforcement.
Admins see a Users sidebar link at `/admin/users`, with one Activate/Deactivate
button per account. Your own button is disabled to prevent locking yourself out.
Inactive accounts cannot log in, and existing sessions lose access on their next
request. The user list never selects password hashes.

## Follow the flow

`app/config/bootstrap.php` starts the session. `app/config/services.php` registers
PDO, and `app/config/routes.php` maps the login and protected page routes.
`AuthController` reads the form, calls `AuthService` and stores the authenticated
user's ID, email and role in the session. `UserRepository` loads the user and role
with a prepared SQL query. Passwords are checked with `password_verify()`.

`HomeController` checks the session and role before displaying either protected
URL. Both URLs show the user's ID, email and role in `app/views/home.php` after login.
The shared sidebar in `app/views/partials/sidebar.php` links to My account and Tasks,
and includes logout. `/tasks` shows the shared task list in `app/views/tasks/index.php`.
Every logged-in user can view every task. Clicking a title opens `/tasks/{id}`;
`TaskController` and `TaskRepository` load its details for `app/views/tasks/details.php`.
Each detail belongs to one task through `task_details.task_id`.
The login form is in
`app/views/auth/login.php`. The shared CSS is in `public/css/app.css`.
`public/js/login-validation.js` checks email format with `verifyIfMail(input)`
and checks for a nonempty password with `verifyPassword(input)` before submission.
Logout uses a POST form. Forms include a session token, and login renews the
session ID. Registration, password recovery and login rate limiting are not implemented.

## Check

```sh
composer test
```

The smoke test uses an isolated SQLite fixture (`pdo_sqlite` required) to check
password verification, login/logout, redirects, role protection, admin user toggles,
inactive login/session rejection, task lists,
task details, empty states and HTML escaping.
It does not import the MySQL schema into your database.
Open `tests/login-validation.html` in a browser to run the JavaScript checks.
