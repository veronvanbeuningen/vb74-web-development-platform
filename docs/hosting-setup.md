# Webreus hosting setup

## Target details
- FTPS host: `ftp.vb74.nl` (use the host name supplied for this account)
- Explicit FTPS port: `21`.
- TEST URL: `http://test.vb74.nl`
- The FTP(S) login opens in the account's main directory. The TEST document root is the `test` subfolder directly below it. Set `TEST_SFTP_REMOTE_DIR=test` (relative to the FTP(S) starting directory). Confirm the path with a harmless test upload before relying on it.
- Hosting PHP runtime: owner reports PHP 8.6. Confirm the selected version in the Webreus control panel.

## GitHub Environments and secrets
Create environment `test` and add:
- `TEST_SFTP_HOST=ftp.vb74.nl`
- `TEST_SFTP_PORT=22`
- `TEST_SFTP_USERNAME`
- `TEST_SFTP_PASSWORD`
- `TEST_SFTP_REMOTE_DIR=test`

Create environment `production` and enable required reviewers. Add:
- `PROD_SFTP_HOST`
- `PROD_SFTP_PORT=22`
- `PROD_SFTP_USERNAME`
- `PROD_SFTP_PASSWORD`
- `PROD_SFTP_REMOTE_DIR` (actual production document root, not the TEST folder)

Set environment variables:
- TEST: `TEST_BASE_URL=http://test.vb74.nl`
- Production: `PROD_BASE_URL` to the actual production URL.

## Credential hygiene
The hosting password was pasted into a chat. Treat it as compromised: change it in the Webreus portal before use, then store the replacement only in GitHub Environment Secrets. Never put it in repository files, issues, or workflow YAML.

## Deployment safety
The TEST workflow uses explicit FTPS with TLS (port 21) and does not delete extra files on the server. The existing secret names retain the `SFTP` prefix for compatibility, but their values are used for FTPS. Set `TEST_SFTP_REMOTE_DIR` to `test` (the workflow adds the trailing slash). First deployment must be checked to confirm the remote path is the intended test subfolder. Production remains a separate manually triggered workflow protected by required reviewers.

## WordPress
This starter deploys files only. It does not back up or migrate databases. Before WordPress production deployment, protect environment-specific `wp-config.php`, uploads and database content, and implement host-specific database backups/migrations.
