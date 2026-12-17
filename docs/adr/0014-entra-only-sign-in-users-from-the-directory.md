# Entra ID is the only sign-in; Users come from the institution's directory

DOI Forge has no local passwords: every User signs in through Microsoft Entra ID, and Fortify, registration, password reset, email verification, password confirmation and 2FA are removed. A User is identified by their identity provider plus that provider's user ID (for Entra, the object ID), never by email, because emails change on name changes and domain moves and an email match would split one person into two Users with separate Roles and a broken Accountability Chain. Who may sign in at all is decided in Entra (user assignment on the app registration). DOI Forge additionally checks the tenant and, by default, refuses Entra guest accounts, so only members of the institution's tenant are organizational users (ITSG-33 IA-08). A setting can allow guests. Administrators and Requesters can add people who have never signed in by searching the directory through Microsoft Graph, which creates the User immediately with their object ID, so their first sign-in matches without any email linking.

Local development and tests sign in through a "sign in as" route and seeded Users that are only registered in the `local` and `testing` environments, never through a password form or an environment flag that production could switch on.

## Considered Options

- **A configuration flag switching between Entra and password login** (OSP's approach, and the original design): rejected because password routes would be one environment variable away from production.
- **A break-glass password login for when Entra is down**: rejected. An Entra outage is a Microsoft 365 outage, and Administrator tasks can still be run with artisan on the server.
- **Matching Users by email** (OSP's approach): rejected for the reasons above.

## Consequences

Directory search needs the `User.Read.All` application permission with tenant admin consent, granted on the same app registration. This requirement is not visible in the code and must be part of deployment. Only Entra is supported in v1; provider-specific claim mapping and directory search sit behind one adapter per provider, so another provider can be added without changing how Users are stored.
