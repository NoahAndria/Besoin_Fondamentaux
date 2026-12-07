# FlightPHP task manager

## Run

1. Install PHP dependencies with `composer install`.
2. Use the included SQLite database at `sql/tasky.db`. It contains `roles`, `users`,
   `tasks` and `task_details`, with three development accounts, three demo tasks
   and nine details. No database server or import is needed.
3. `app/config/config.php` points to that file. Use `config_sample.php` if the local
   config is missing. PHP needs `pdo_sqlite`; the database file and its `sql/`
   directory must be writable by the PHP process. Serve only the `public/` directory.
4. Run `composer start` and open http://localhost:8000/login.

| Email | Password | Role | Redirect |
| --- | --- | --- | --- |
| admin@example.com | Admin123! | ADMIN | /admin-page |
| user@example.com | User123! | USER | /user-page |
| user2@example.com | User123! | USER | /user-page |

These are public development credentials; remove these accounts before deployment.
The included database contains only demo data. Keep databases with real user data
out of commits.

## Rebuild a fresh database

To create a separate SQLite database from the SQL files (requires the `sqlite3` CLI):

```sh
sqlite3 sql/tasky-new.db < sql/users.sql
sqlite3 sql/tasky-new.db < sql/tasks.sql
```

Point the config's `database.path` at the new file to use it. Re-running `users.sql`
preserves existing accounts and passwords; re-running `tasks.sql` appends demo tasks.
`add_user_active.sql` is only for a legacy SQLite users table missing `active`;
fresh databases already include that column. These files do not migrate live MySQL data.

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

The smoke test checks the configured database connection and integrity, then imports
the SQLite SQL files into an isolated in-memory database to check
password verification, login/logout, redirects, role protection, admin user toggles,
inactive login/session rejection, task lists,
task details, empty states and HTML escaping.
It does not modify your configured database.
Open `tests/login-validation.html` in a browser to run the JavaScript checks.
