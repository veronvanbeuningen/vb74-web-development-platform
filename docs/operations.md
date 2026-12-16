# Operating instructions

1. Work on a feature branch.
2. Open a pull request to `develop` and review the diff.
3. Merge to `develop`.
4. GitHub Actions runs checks and deploys to TEST only if they pass.
5. Review the TEST site and record acceptance.
6. In Actions, run `Deploy production` with the successful TEST run ID and exact commit SHA.
7. A required reviewer approves the protected `production` Environment.
8. The workflow downloads and deploys the artifact from that exact TEST run.

Rollback and WordPress database backups must be designed for the specific host before production use. This starter deploys files only; it does not migrate or back up databases.
