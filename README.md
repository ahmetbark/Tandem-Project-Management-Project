# Tandem | MIS327 Group 5

1. Copy group5 to xampp/htdocs. Keep includes, assets, uploads and both .htaccess files.
2. Start Apache and MySQL in XAMPP (PHP 8 with pdo_mysql and fileinfo).
3. In phpMyAdmin create an empty group5 database with utf8mb4_unicode_ci. Select it and import database.sql once. Use a fresh database to avoid conflicts.
4. The local MySQL account abc needs SELECT, INSERT, UPDATE and DELETE on group5 only. Its password is abc. The connection settings are in includes/config.php. If this account does not exist, an administrator can run the following in phpMyAdmin on a clean local server.

```sql
CREATE USER 'abc'@'localhost' IDENTIFIED BY 'abc';
GRANT SELECT, INSERT, UPDATE, DELETE ON group5.* TO 'abc'@'localhost';
```

5. Visit http://localhost/group5/ and open Campus Film Night. The manager is abc. Members are ahmet, ceren, talia, alp and rana. Each demo password is abc. New accounts need at least eight characters.
6. Sign in as ahmet and upload a PDF, JPG, PNG or ZIP up to 50 MB to Design poster. Review it as abc. Approval and task completion are separate. Each installation has its own database and uploads.

Use only on a local classroom server. The demo passwords are public.
