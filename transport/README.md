# FlightPHP task manager

## Run

1. Install PHP dependencies with `composer install`.
2. Use the included SQLite database at `sql/tasky.db`. It contains `roles`, `users`,
   `tasks` and `task_details`, with three development accounts, three demo tasks
   and nine details. No database server or import is needed.
3. `app/config/config.php` points to that file. Use `config_sample.php` if the local
   config is missing. PHP needs `pdo_sqlite`; the database file and its `sql/`
   directory must be writable by the PHP process. Serve only the `public/` directory.
4. Run `composer start` and open http://localhost:8000/login for clients.
   Backoffice users log in at http://localhost:8000/backoffice/login.

Client login uses `client.tel` and checks the password against `client.mdp_hash`.
The demo telephone numbers are `0300000001`, `0300000002`, and `0300000003`;
their password is `test`, prefilled in the form. Telephone numbers remain text to
preserve leading zeros. After login, `/` shows the client's name and telephone number.
Client logout submits to `/client/logout`. Client sessions do not grant backoffice
access; signing into either area replaces the previous login.

Backoffice accounts:

| Email | Password | Role | Redirect |
| --- | --- | --- | --- |
| admin@example.com | Admin123! | ADMIN | /admin-page |
| user@example.com | User123! | USER | /user-page |
| user2@example.com | User123! | USER | /user-page |

The backoffice sidebar links to circuit creation at `/backoffice/circuits/create`
and the list at `/backoffice/circuits`. Each row has a Modify link to its edit form.
Both backoffice roles can create and edit circuits; client sessions cannot access
these pages. Circuit forms require a unique label of 1–200 characters, a positive
integer duration in minutes, and an integer price in ariary of zero or more.
Changes preserve the circuit ID and its existing vehicle assignments and reservations.

Vehicle creation and listing are available from the same sidebar at
`/backoffice/vehicules/create` and `/backoffice/vehicules`. Each vehicle can be edited
with its registration, existing brand and category, Wi-Fi, and availability.
Registration numbers must be unique regardless of case. Both backoffice roles have
access; edits keep the vehicle ID, circuit assignments, and reservations.

The Clients sidebar link opens `/backoffice/clients`, with a Modify button for each
client. Both backoffice roles can edit the name and unique telephone number at
`/backoffice/clients/{id}/edit`. Phone numbers remain text, including leading zeros
and any entered formatting; the updated number is used for login. Passwords and
reservations are preserved, and password hashes are never included in these pages.

These are public development credentials; remove these accounts before deployment.
The included database contains only demo data. Keep databases with real user data
out of commits.

## Rebuild a fresh database

To create a separate SQLite database from the SQL files (requires the `sqlite3` CLI):

```sh
sqlite3 -bail sql/tasky-new.db < sql/schema.sql
sqlite3 -bail sql/tasky-new.db < sql/seed.sql
```

Point the config's `database.path` at the new file to use it. `schema.sql` contains
only tables and indexes, including `active` and `completion_date`. `seed.sql` contains
the roles, development accounts, three demo tasks, a pagination task with 35 subtasks,
and service bus demo data. The bus tables are also defined in `schema.sql`.
Run the seed once on a fresh database; it is not safe to repeat. These files initialize
new databases and do not migrate existing SQLite schemas or live MySQL data.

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
`ClientAuthController`, `ClientAuthService`, and `ClientRepository` handle the client
login in the same way, storing only the client's ID, name, and telephone number.

`HomeController` checks the session and role before displaying either protected
URL. Both URLs show the user's ID, email and role in `app/views/home.php` after login.
The shared sidebar in `app/views/partials/sidebar.php` links to My account and Tasks,
and includes logout. `/tasks` shows the shared task list in `app/views/tasks/index.php`.
Every logged-in user can view every task. Clicking a title opens `/tasks/{id}`;
`TaskController` and `TaskRepository` load its details for `app/views/tasks/details.php`.
Each detail belongs to one task through `task_details.task_id`.
Every logged-in user can add, edit, complete and delete shared tasks. Add buttons
open a dialog with one name field. Names are validated on the server as nonempty
text of up to 200 characters. Deletion requires a confirmation dialog and a POST.
Subtasks are fetched ten at a time on both the detail and edit pages. Save updates
the task name and the current page of subtask names; save before changing edit pages.
Checking a subtask sets `completion_date` to the current UTC time; unchecking clears
it. A task is done when it has at least one subtask and every subtask is complete,
including subtasks on other pages. Adding an unfinished subtask reopens the task.

The included database already has completion tracking. For an older SQLite database
missing `completion_date`, back it up and run this migration once:

```sh
sqlite3 -bail sql/tasky.db <<'SQL'
BEGIN TRANSACTION;
ALTER TABLE task_details ADD COLUMN completion_date TEXT DEFAULT NULL;
CREATE INDEX IF NOT EXISTS idx_task_details_task ON task_details (task_id, id);
COMMIT;
SQL
```

For a legacy users table missing `active`, back it up and run once:

```sh
sqlite3 -bail sql/tasky.db "ALTER TABLE users ADD COLUMN active BOOLEAN NOT NULL DEFAULT TRUE CHECK (active IN (FALSE, TRUE));"
```

Fresh databases initialized with `schema.sql` and `seed.sql` include a task named
`Pagination test (35 subtasks)` for testing the four pagination pages.

The backoffice login is at `/backoffice/login` (GET and POST). The login form is in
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
password verification, client and backoffice login/logout, redirects, session isolation,
role protection, admin user toggles,
inactive login/session rejection, task lists,
task details, empty states, HTML escaping, task/subtask creation, atomic edits,
delete confirmation, completion dates, pagination, and the schema/seed separation.
It does not modify your configured database.
Open `tests/login-validation.html` in a browser to run the JavaScript checks.
