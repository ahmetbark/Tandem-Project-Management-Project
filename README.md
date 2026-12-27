# Tandem | MIS327 Group 5

Local demonstration with XAMPP (PHP 8, Apache, MariaDB).

1. Extract the GitHub ZIP and copy the folder containing index.php as C:\xampp\htdocs\group5. Keep both .htaccess files.
2. Start Apache and MySQL. In phpMyAdmin, import database.sql once on a fresh installation. It creates the group5 database. If group5 already contains work, back it up first and use a separate installation for testing.
3. Open http://localhost/group5/ and sign in with username abc and password abc. This account is only for the local demonstration.
4. Open Campus Film Night or create a project. To test registration, use using a unique username and a password of at least eight characters. Log back in as abc and add the new username in Overview.
5. Create a milestone and assign a task. The member can update the task, submit a PDF, JPG, PNG or ZIP up to 50 MB and record expenses. The manager reviews submissions and sets the budget. Reports update when opened.

bootstrap.php uses the XAMPP database defaults (127.0.0.1, root, empty password). Adjust these values for a different local configuration. Enable pdo_mysql and fileinfo. Allow Apache to read .htaccess and write to uploads. Keep upload_max_filesize at least 50M and post_max_size above 50M (the project .htaccess sets 50M and 55M on XAMPP with mod_php). Do not deploy this demo on the public internet.

## Classroom demo
The local demo accounts are abc (manager), ahmet, ceren, talia, alp and rana (members). All six passwords are abc. Each member has a task. Sign in as ahmet to upload a PDF to Design poster, then sign in as abc to review it. Initially 1 of 7 tasks is complete and 6,500 TRY remains. New registrations still require eight characters.

Each computer has its own database and uploads. To update an existing username-based classroom database, back it up first and import database.sql once. This resets the six demo passwords to abc, preserves other accounts and adds missing memberships. Existing Campus Film Night projects keep their tasks. For the full seven-task example, use a fresh database. Never use these credentials on a public server.

Task title search runs offline with the bundled jQuery 3.6.3 (MIT, see jquery-LICENSE.txt). It searches the currently filtered rows.
Members can upload only to their assigned tasks. Managers can upload to any task in their project. All project members can view and download project files.

Use My tasks to filter your assignments. Files opens the submissions for one task.
Managers must reassign all tasks before removing a member. Deleting a project requires its exact name and removes its files and records. Accounts are retained.

## Updating an older local installation
Back up the existing database and uploads before updating. Copy the files and open the site. Do not reimport database.sql over an old schema. On the first page load upgrade.php converts old logins to lowercase usernames, replacing punctuation with underscores and appending numbers to resolve duplicates. Passwords and IDs stay unchanged. The local legacy_logins table keeps the original IDs and addresses for recovery. Do not include that table in a submission. After that conversion, follow the classroom database update steps above.
