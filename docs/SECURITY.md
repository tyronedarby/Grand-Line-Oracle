# Access and data protection

Public reads apply the same publication, public visibility, market draft and spoiler-progress constraints before returning pages or detail fragments. Comments belong to their parent entry and inherit its audience. Community authors should label the parent entry for the latest chapter discussed.

Write endpoints use the web middleware group, CSRF tokens, authenticated sessions, input validation and throttling. Administrator gates check the stored role. A suspended account is refused at login and signed out on its next request. The registration service accepts only username, email and password; roles and balances are server-owned.

Usernames retain their display capitalization and have a lowercase unique lookup key. Email is trimmed and lowercased. The example environment selects Argon2id. Password reset uses Laravel's expiring, single-use email tokens. Configure trusted SMTP and HTTPS for deployment. Cookies and rendered personalized pages should remain private to each visitor.

User content is escaped by Blade. Avatar uploads accept size- and dimension-limited raster images stored under generated paths. Use the public storage link or configure persistent object storage. Password confirmation protects account deletion. Treat application logs, development mail logs, session data and database backups as private.
