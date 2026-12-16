# Webreus hosting setup

## Target details
- FTP host: `ftp.vb74.nl`
- TEST URL: `http://test.vb74.nl`
- FTP starts in the account's main directory. The TEST document root is the `test` subfolder directly below it. Configure `TEST_FTP_SERVER_DIR` as `/test/` (verify the exact path in the FTP client before the first deployment).
- Hosting PHP runtime: owner reports PHP 8.6. The GitHub validation runner is configured for PHP 8.6 as well; confirm the hosting control panel's selected version.

## GitHub Environments and secrets
Create environment `test` and add secrets:
- `TEST_FTP_SERVER`
- `TEST_FTP_USERNAME`
- `TEST_FTP_PASSWORD`
- `TEST_FTP_SERVER_DIR`

Create environment `production`, enable required reviewers, and add:
- `PROD_FTP_SERVER`
- `PROD_FTP_USERNAME`
- `PROD_FTP_PASSWORD`
- `PROD_FTP_SERVER_DIR`

Set environment variables:
- TEST: `TEST_BASE_URL=http://test.vb74.nl`
- Production: `PROD_BASE_URL` to the actual production URL.

## Transport security
WebReus' public FTP instructions describe connecting to `ftp.yourdomain` and mention TLS/certificate prompts, but do not clearly specify which FTPS mode is supported. Confirm explicit FTPS support with WebReus before using the workflow's `protocol: ftps`. Do not switch to unencrypted FTP for reusable credentials. If FTPS is unavailable, ask WebReus for an approved secure deployment method.

## Credential hygiene
A hosting password was pasted into a chat. Treat it as compromised: change it in the WebReus portal before use, then store the replacement only in GitHub Environment Secrets. Never put it in repository files, issues, or workflow YAML.

## WordPress
This starter deploys files only. It does not back up or migrate databases. Before WordPress production deployment, protect environment-specific `wp-config.php`, uploads and database content, and implement host-specific database backups/migrations.
