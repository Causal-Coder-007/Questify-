# Questify — Turn Daily Life Into an Adventure

Questify is a PHP and MySQL family activity tracker. Parents create and schedule real world quests; children submit completed activities for parent review. Points, XP, levels, streaks, badges and reward requests use database records. Optional Gemini features create reviewable quest drafts for parents and offline activity suggestions for children.

## Technology

HTML5, CSS3, Bootstrap 5, Bootstrap Icons, JavaScript, PHP 8+, PHP sessions, MySQL 8/MariaDB, MySQLi prepared statements, Fetch API ready JSON endpoints, and Chart.js.

## Setup with XAMPP

1. Copy the `Questify` folder into `C:\xampp\htdocs\Questify`.
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. Open `http://localhost/phpmyadmin`, choose **Import**, select `database/questify.sql`, and run the import. It creates the `questify` database and its tables.
4. Check `config/database.php`. The defaults are MySQL host `localhost`, user `root`, blank password, database `questify`. Change these if your local MySQL account differs.
5. Visit `http://localhost/Questify/` and create a parent account.
6. Add a child profile from the parent dashboard. Share the displayed family join code with the child. The child registers using that code, claiming the profile created by the parent.
7. Create quests, then sign in as the child to submit them. Parent approval awards points and XP. The parent can create rewards and approve redemption requests.
8. To enable Gemini, copy `config/gemini-local.example.php` to `config/gemini-local.php` and replace the placeholder with an API key from Google AI Studio. Keep the key server-side and do not share or commit `gemini-local.php`. The PHP cURL extension and an internet connection are required.
9. If Questify was already installed before the Gemini update, import `database/ai_features.sql` in phpMyAdmin once. Fresh installations can import the updated `database/questify.sql` as usual.

## Features

- Parent and child registration/login with password hashing, session ID rotation, role checks, CSRF tokens, and session logout.
- Parent child profiles, invite codes, task CRUD, timed schedules, overlap checks, task review/feedback, rewards, and child progress reports.
- Child daily dashboard, quest list and details, countdown timer, activity timeline, badge collection, points, XP, levels, streaks, leaderboards, and reward requests.
- Child leaderboards rank all child profiles across Questify by task points earned in the last 7 days or all time. Weekly scores use a rolling seven-day window.
- Task difficulty sets the points automatically: Easy awards 10 points, Medium 20, and Hard 30. Parents select the difficulty when creating or editing a quest.
- Point awards and redemption deductions run inside database transactions and only occur once per reviewed task/request.
- Responsive layouts with a professional parent interface and colorful child interface. Progress charts show live MySQL values.
- JSON endpoints are available under `api/` for dashboard/progress and task actions.
- Gemini Quest Studio creates a title, mission story, objectives and completion cheer. Parents preview/edit/regenerate the draft and explicitly approve it before assignment.
- Gemini Adventure Finder offers three age-aware, interest-based offline activity ideas using the child’s selected place, available time and group.

## Folder map

```text
config/       MySQL connection
includes/     Shared sessions, authorization, helpers, gamification
parent/       Parent dashboard, profiles, quests, schedule, approvals, rewards, reports
child/        Child dashboard, quests, schedule, achievements, leaderboard, history, rewards
api/          JSON endpoints and action endpoints
assets/css/   Shared and role/page styles
assets/js/    Timer, chart support, browser interactions
database/     Importable schema and achievement seed data
```

## Testing accounts

No default credentials or sample accounts are seeded. Create a parent account, a child profile, and child login using the parent join code. This avoids shipping known shared passwords.

## XP and streak rules

Verified tasks award the points configured by difficulty (Easy: 10, Medium: 20, Hard: 30) and XP equal to at least 5 or the task point value. Levels require 100 XP each. Verified activity days increment the streak once per date; a missed day resets the active streak when the next approval occurs. The profile stores its timezone (default `Asia/Kolkata`), while the current schedule/report date uses the PHP/MySQL server date; set the XAMPP/PHP and MySQL timezone to your local timezone for aligned daily boundaries.

## Known limitations

- This is a local college project starter, not a hardened public deployment. Configure HTTPS, secure MySQL credentials, backups, and production PHP error logging before exposing it publicly.
- Email verification, password reset, multi-child invite management, and uploaded avatars are not included.
- Reward edits are supported through the server action but the initial page currently focuses on create/delete.
- Gemini generation needs the developer’s own API key and is subject to Google AI Studio availability, usage limits and current pricing. The child’s age/interests and selected activity details are sent to Google Gemini for generation; the interface discloses this. Do not enter sensitive personal information as interests or task notes.
- Live MySQL browser testing requires the project to be run under XAMPP; static PHP syntax checks can be performed separately.

## Gemini and privacy

Gemini requests run from PHP through Google’s server API; the API key is never sent to browser JavaScript. The default model is `gemini-3.8-flash`; set `GEMINI_MODEL` on the server to use a different compatible model. Parent-generated quest drafts remain editable and are not assigned until the parent approves them. The AI feature does not change verification or points rules. Read Google’s [Gemini API documentation](https://ai.google.dev/gemini-api/docs) and current [pricing](https://ai.google.dev/gemini-api/docs/pricing) before enabling it.
