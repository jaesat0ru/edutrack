# What changed (EduTrack, group workflow update)

## How to apply
1. Copy these files over your project (same folders). Nothing in `public/css` was edited; the only CSS is the NEW file `public/css/edutrack-ui.css`.
2. `php artisan migrate` (4 new migrations, no old migration was edited).
3. `php artisan test` and read the result honestly. **These tests were written but NOT run on my side** (no PHP 8.4 / Packagist in my sandbox). If one fails, paste the error to me.
4. Demo data: `php artisan migrate:fresh && php artisan db:seed --class=DemoSeeder` (local only). See `docs/demo-script.md`.

## Bugs fixed
- Admin could not log in from the UI: login page now has an **Admin** option and the wrong-role message names the real role.
- "Forgot password" now works (`/forgot-password`, `/reset-password/{token}`); in local the email goes to `storage/logs/laravel.log` (MAIL_MAILER=log).
- `tasks.edit` view was missing (crash) -> added. The nested `workgroups/{workgroup}/tasks/{task}` show/edit/update/destroy routes passed the wrong argument to the controller; they were replaced by `tasks.show/edit/update/destroy`.
- Duplicate/dead route closures for `/student-dashboard`, `/history`, `/cgpa-planner` removed.
- Nothing linked to the task pages: sidebar now has **My Tasks** and, for a team leader, **Manage Group**.
- Student dashboard, Contribution page and History page ignored the data the controllers passed: they now show it.

## Data flow (the big mismatch)
- Lecturer "Assign task" now writes real MySQL `tasks` rows (one per selected member) and sets `workgroups.team_leader_id`. Firestore is only a mirror afterwards; if Firestore fails the task is still saved.
- The team leader is decided per workgroup. The student's account role stays `team_member` (your existing test requires that).

## New features
- Kanban board (To do / In progress / Done) on My Tasks and on the group page, with drag and drop.
- Members upload proof (PDF/DOCX/PNG/JPG up to 10 MB, or a https link + note). Files are private.
- Team leader reviews: Approve / Request redo with a note. Contribution counts only approved work for tasks that need proof.
- Comments on tasks. History page = in-app notifications.
- Group page: "X of Y parts approved", member table, final submission box. The leader uploads one merged PDF only when every part is approved. After that tasks are locked.
- The final PDF becomes a `Report`, is checked automatically against other groups of the same subject, and shows in the lecturer's Plagiarism Checker under **Final submissions** (Check similarity button).

## Things you should know (be honest in the presentation)
- Leader's own task is approved by the leader (there is nobody above them). Say this if asked.
- The contribution page does not list task titles (an existing test forbids it).
- Tasks created before this update keep the old contribution rule (`requires_proof = false`).
- Firestore is still used as a mirror for lecturer-created workgroups/tasks.

## Report corrections to make before Monday
- Chapter 3.2.1 says MySQL only: write "MySQL (main database); Firebase Firestore mirrors lecturer-created workgroups and tasks".
- Testing: the report says Selenium IDE / smoke testing; the code uses PHPUnit feature tests. Mention both.
- UC-09 lists the actor as Admin but the text says Lecturer: change the actor to Lecturer.
- UC-01 says Team Leader can manage personal tasks; the authorization matrix now says Yes (fixed in docs).
- Table of contents says Trello and Asana, the comparison table says Trello and Google Classroom: make them the same.
- Add one use case: "Upload proof and review proof" and one: "Submit final file".
