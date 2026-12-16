# Eendracht Digitaal

Modular PHP application foundation for Muziekvereniging Eendracht Afferden and Stichting Muziekschool OPMAAT.

- Eendracht public site: `/` (blue association identity).
- OPMAAT public site: `/opmaat` (independent foundation identity).
- Shared technical platform with organization-scoped data and roles.
- MySQL/MariaDB schema and PDO bootstrap.
- TEST deploys automatically from `develop`; production remains a separate protected manual deployment.

See [the foundation setup guide](docs/eendracht-digitaal-foundation.md) before configuring databases or deploying.

## Important
The first delivery is a public-site and database foundation, not a finished administration system. Login, administration screens, API endpoints, form processing and actual database connection settings are not yet enabled. Do not enter real personal data until those features and access controls have been implemented and reviewed.
