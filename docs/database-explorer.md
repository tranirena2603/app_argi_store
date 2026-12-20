# Database Explorer

Database Explorer is an administrator-only, read-only view of the configured application database. It uses the existing MVC router, session authentication, CSRF middleware, and PDO infrastructure. SQL execution uses a separate PDO accessor with credentials dedicated to this tool; the application connection remains unchanged.

## Read-only MySQL account

The Explorer intentionally refuses to use the application account or `root`. Create a dedicated account on the same MySQL host configured by `DB_HOST` and grant access only to the application schema. For the default local TCP host, the commands are:

```sql
CREATE USER 'agri_explorer'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-unique-strong-password';
GRANT SELECT, SHOW VIEW ON `agri_store`.* TO 'agri_explorer'@'127.0.0.1';
```

Adjust the account host to match the PHP connection origin if `DB_HOST` is different. Do not grant global privileges, write privileges, `FILE`, `PROCESS`, `EXECUTE`, or `GRANT OPTION`. The application checks the connected username, schema, and direct grants before making the Explorer available.

Set these values in the local `.env` file (never commit credentials):

```dotenv
DB_EXPLORER_USERNAME=agri_explorer
DB_EXPLORER_PASSWORD=replace-with-a-unique-strong-password
```

If these credentials are missing or fail the read-only grant check, the page remains unavailable and does not fall back to the application PDO connection.

## Access and features

- Open `/database` after signing in with a user assigned the `admin` role.
- The sidebar link is shown for administrators only; all page and API routes independently require `auth` and `role:admin`.
- The SQL editor permits one `SELECT`, `SHOW`, `DESCRIBE`, `DESC`, or `EXPLAIN` statement per request. It rejects write statements, multi-statements, selected lock/file operations, and executable comments. MySQL grants are the actual write-protection boundary.
- `SELECT` output is capped at 1,000 rows and 2 MiB. MySQL's per-session SELECT execution limit is five seconds. Table browsing is paginated at up to 100 rows per request.
- CSV export contains the current query result (maximum 1,000 rows); formula-like cell prefixes are escaped for spreadsheet safety.
- Recent SQL text is kept in the signed-in PHP session for the history panel. Persistent application logs record only the user, time, statement type, execution metadata, and a SHA-256 query fingerprint—not the SQL text or returned data.

Process list, routine/function/trigger management, Excel export, and SQL write operations are intentionally outside this read-only MVP.
