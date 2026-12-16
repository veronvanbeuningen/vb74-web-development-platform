# Architecture

```text
Feature branch -> Pull Request -> develop
                                  |
                                  v
                        GitHub Actions checks
                                  |
                          all checks pass
                                  |
                                  v
                     immutable release artifact
                                  |
                                  v
                         automatic TEST deploy
                                  |
                           smoke test + human
                              acceptance
                                  |
                      manual production dispatch
                                  |
                      protected Environment review
                                  |
                       same artifact to production
```

A push never deploys production. TEST is automatic; production requires a separate manual workflow run and a required reviewer. The production workflow downloads the artifact from the exact successful TEST run, rather than rebuilding.
