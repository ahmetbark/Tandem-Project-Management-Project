# Tandem | MIS327 Group 5

Local demonstration with XAMPP (PHP 8, Apache, MariaDB).

1. Copy group5 to C:\xampp\htdocs\group5. Keep both .htaccess files.
2. Start Apache and MySQL. In phpMyAdmin, import database.sql once on a fresh installation. It creates the group5 database. If group5 already contains work, back it up first and use a separate installation for testing.
3. Open http://localhost/group5/ and sign in with username abc and password abc. This account is only for the local demonstration.
4. Create a project. To test collaboration, register a second account using an email and at least eight password characters. Log back in as abc and add the new email in Overview.
5. Create a milestone and assign a task. The member can update the task, submit a PDF, JPG or PNG up to 5 MB and record expenses. The manager reviews submissions and sets the budget. Reports update when opened.

bootstrap.php uses the XAMPP database defaults (127.0.0.1, root, empty password). Adjust these values for a different local configuration. Enable pdo_mysql and fileinfo. Allow Apache to read .htaccess and write to uploads. Keep upload_max_filesize at least 5M and post_max_size above 5M. Do not deploy this demo on the public internet.

## Classroom demo
A fresh import includes Campus Film Night. Log in as abc / abc (manager) or member@group5.test / member123 (member). The sample is skipped if projects or the demo member already exist. At import, 1 of 3 tasks is complete, one is overdue and 6,500 TRY remains. Upload a PDF to Design poster as the member, then review it as the manager. Task completion and file approval are independent.

Task title search runs offline with the bundled jQuery 3.6.3 (MIT, see jquery-LICENSE.txt). It searches the currently filtered rows.
Members can upload only to their assigned tasks. Managers can upload to any task in their project. All project members can view and download project files.
