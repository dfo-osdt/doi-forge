# No retroactive author sync

DOI Forge does not retroactively sync author metadata (including ORCID) from the OSP or any other external system after a DOI is published. A DOI record is a metadata snapshot at publication time, and without a reliable shared identifier between systems, author matching falls back to name comparison, which fails on common names, name changes, transliterations and hyphenation. Unreliable sync is worse than no sync because it silently introduces errors into published metadata, so the best available metadata is captured at submission time instead (the OSP integration pushes author data at DOI creation and offers a typeahead lookup in the form).

## Consequences

Revisiting this requires a stable shared author identifier (e.g. a ULID on OSP author records) established at submission time and stored in an `integration_author_links` table owned by the OSP integration handler. That is a non-trivial feature to be driven by demonstrated post-launch need, not speculative design.
