# DataCite is the system of record; DOI Forge does not mirror DOIs

DOI Forge is a governance layer, not a DOI registry: DataCite remains the system of record for every DOI, and DOI Forge owns only the actions taken against it (who requested them, who approved them, and when). It stores only what governance needs (repositories, profiles, in-progress DOIs, reviews, audit trail) and queries the DataCite API directly for DOI browsing and detail views, rather than syncing or mirroring DOI records locally. A local mirror would create a second, drifting copy of published metadata and turn DOI Forge into the registry it is meant to sit in front of.

It is likewise not a full DataCite API proxy, does not replace a dedicated repository platform for institutions that already have one, and does not host landing pages (it monitors them).

## Considered Options

A "DataCite relay" (passthrough access to the DataCite API with DOI Forge's authentication and auditing added) was considered and rejected in December 2026. A relay would let clients publish or update DOIs without the human approval step that DOI Forge exists to enforce. A system that needs direct DataCite access should get its own DataCite Repository and manage it itself; anything that goes through DOI Forge goes through approval.
