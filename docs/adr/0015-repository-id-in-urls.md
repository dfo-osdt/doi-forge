# Repositories are addressed by their Repository ID in URLs

A Repository's URLs use its DataCite Repository ID, not its database key: `/administration/repositories/FORGE.REPO`, not `/administration/repositories/1`. Routes scoped to a Repository follow the same pattern, so a DOI Record or a Role reads as belonging to its Repository, for example `/repositories/FORGE.REPO/...`. The Repository ID is unique, is what Administrators and DataCite already call the Repository, and is public on DataCite, so putting it in a URL exposes nothing.

This depends on the Repository ID never changing once the Repository is added, which the model enforces. If that rule is ever relaxed, every bookmarked or shared Repository URL breaks, so relaxing it means revisiting this decision.

## Consequences

The lookup ignores letter case, as DataCite does: Repository IDs are stored in capitals, and `forge.repo` finds `FORGE.REPO`. The database key stays the internal identifier for foreign keys and joins. Users keep their database key in URLs, because they have no natural key that is stable and public.
