# EduTrack demo script (about 8 minutes)

Run `php artisan migrate:fresh && php artisan db:seed --class=DemoSeeder`, then `php artisan serve`. Use separate private windows for each role.

1. **Admin** (admin@edutrack.test, option *Admin*): open Manage Users / Subjects / Workgroups. Say: admin only manages accounts and system data.
2. **Lecturer** (lecturer@edutrack.test): open the dashboard, create a task for Alpha Team and choose Aina as team leader. Say: the lecturer decides subjects, groups, members and the leader.
3. **Member** (bala@edutrack.test): open *My Tasks* (Kanban board). Open a task, upload a file or a link, add a note. Show *Contribution* (names, bars, approved parts) and *History* (notifications).
4. **Team leader** (aina@edutrack.test): open *Manage Group*. Show "X of Y parts approved". Approve Chen's work, request a redo for someone, add a new task. Show that *Submit final file* is disabled until every part is approved (Danish has done nothing: free rider).
5. **Beta Team leader** (emir@edutrack.test): final file already submitted, tasks locked.
6. **Lecturer** again: Plagiarism Check -> *Final submissions* -> click *Check similarity* for Gamma Team. Show the high similarity with Beta Team.

Say clearly what is future work: email notifications, drag and drop reordering inside a column, exporting reports.
