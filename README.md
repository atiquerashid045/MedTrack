# MedTrack - Medicine Reminder System (Simple Version)

## How to run (XAMPP)
1. Copy the `medtrack` folder into `C:\xampp\htdocs\` (so you have `C:\xampp\htdocs\medtrack\index.php`).
2. Start **Apache** and **MySQL** in XAMPP.
3. Open `http://localhost/phpmyadmin` > **Import** > choose `sql/schema.sql` > Go. (Do this only once.)
4. Open `http://localhost/medtrack/`, register, then log in.
5. Internet is needed (Bootstrap and Chart.js come from a CDN).

## Folder map
    config/db.php          connects to the database, starts the session
    includes/functions.php helper functions + the reminder engine (update_doses)
    includes/auth.php      "are you logged in?" check, used by every private page
    includes/header.php    top menu          includes/footer.php   bottom part
    api/                   two small files that JavaScript calls (check_reminders, mark_dose)
    assets/js/reminders.js JavaScript: checks every 30 seconds, shows reminder cards
    sql/schema.sql         the 4 tables
    *.php                  one file per page

## The 4 tables
users -> medicines -> schedules -> dose_logs
(one user has many medicines, one medicine has many schedules, one schedule creates many doses)

## How the reminder works (explain this in viva)
1. You add a medicine and a schedule (example: 08:00 every day).
2. `update_doses()` runs on every page load and every 30 seconds.
3. If the time has come and no dose exists for today, it adds a row to `dose_logs` with status **pending**.
4. `reminders.js` asks `api/check_reminders.php` for pending doses and shows a card.
5. Click **Taken** / **Not Taken** -> `api/mark_dose.php` saves it (Taken also reduces stock by 1).
6. If you do not answer within the grace period (Settings), the dose becomes **missed**.

## Viva questions and easy answers
- **Why PHP + MySQL?** PHP runs on the server and talks to MySQL to save data; XAMPP gives both.
- **Why password_hash?** We never save the real password. If the database leaks, passwords are still hidden. `password_verify` checks the login.
- **What is a prepared statement (the `?` in queries)?** SQL and user values are sent separately, so a hacker cannot type SQL code in a form (stops SQL injection).
- **What is `htmlspecialchars` (the `e()` function)?** It turns `<script>` typed by a user into harmless text (stops XSS).
- **What is a session?** PHP remembers who is logged in using `$_SESSION['user_id']`.
- **How does one user not see another's data?** Every query has `WHERE user_id = ?` with the id from the session.
- **What is a foreign key / ON DELETE CASCADE?** It links tables. Deleting a medicine automatically deletes its schedules and history.
- **How are duplicate doses stopped?** The table has a UNIQUE key on (schedule_id, scheduled_time) and we use `INSERT IGNORE`.
- **What is JSON / fetch?** JSON is a text format for data. `fetch` lets JavaScript call a PHP file without reloading the page.
- **Why can reminders not work when the website is closed?** JavaScript runs only while the page is open. A mobile app or server job would fix this (future scope).
- **What does `setInterval` do?** Repeats a function every 30000 milliseconds (30 seconds).

## Simple things left out on purpose (future scope)
- CSRF tokens, login attempt limit and password reset
- Weekly frequency (this version repeats daily)
- Reminders when the browser is closed
- Delete uses a link with a confirm box (a POST form would be safer)

This tool only reminds. It does not give medical advice.
