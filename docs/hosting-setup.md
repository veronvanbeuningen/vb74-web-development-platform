# Webreus hosting setup

- FTP host: `ftp.vb74.nl`
- TEST URL: `http://test.vb74.nl` (enable HTTPS before production-like acceptance)
- TEST remote directory: hosting subfolder `test`; confirm the exact absolute remote path in Webreus.
- PHP version: owner reports 8.6; confirm exact availability/support with Webreus. Runner PHP version must be aligned separately.

## GitHub Environments
Create `test` and `production`. Add required reviewers to `production`.

TEST secrets: `TEST_FTP_SERVER`, `TEST_FTP_USERNAME`, `TEST_FTP_PASSWORD`, `TEST_FTP_SERVER_DIR`.

PRODUCTION secrets: `PROD_FTP_SERVER`, `PROD_FTP_USERNAME`, `PROD_FTP_PASSWORD`, `PROD_FTP_SERVER_DIR`.

Environment variables: `TEST_BASE_URL` and `PROD_BASE_URL`.

Use FTPS if Webreus supports it. If only plain FTP is available, ask Webreus for a secure deployment option before sending credentials through GitHub Actions. The FTP password previously pasted into chat must be rotated immediately; do not reuse it.
