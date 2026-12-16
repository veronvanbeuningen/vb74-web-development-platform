# VB74 Web Development Platform

Reusable platform for static, PHP, WordPress and modern web applications on existing hosting.

TEST deployment is automatic after successful checks on `develop`. Production is manual and protected by a required GitHub Environment reviewer. Production must deploy the same artifact tested on TEST.

See `docs/` for setup and operating instructions. Never store hosting passwords in Git; use GitHub Environment Secrets. Prefer FTPS/SFTP over plain FTP.
