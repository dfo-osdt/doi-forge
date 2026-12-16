# Metadata profiles are data, not code

Metadata profiles are database records holding DataCite-shaped JSON, not PHP classes. A profile is only a seed that pre-fills the form when a new DOI is started, so storing it in the database lets admins create and modify profiles in the UI without code changes, PRs or deployments, and lets the same Vue components that compose DOI metadata build a profile's seed. Validators, which do need logic, remain PHP classes registered in the `validators` table (see [ADR-0005](0005-validators-registered-by-seeder.md)); repositories reference them by foreign key.
