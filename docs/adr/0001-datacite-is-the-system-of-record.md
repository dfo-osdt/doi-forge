# DataCite is the system of record; DOI Forge does not mirror DOIs

DOI Forge is a governance layer, not a DOI registry: DataCite remains the system of record for every DOI, and DOI Forge owns only the actions taken against it (who requested them, who approved them, and when). It stores only what governance needs (repositories, profiles, in-progress DOIs, reviews, audit trail) and queries the DataCite API directly for DOI browsing and detail views, rather than syncing or mirroring DOI records locally. A local mirror would create a second, drifting copy of published metadata and turn DOI Forge into the registry it is meant to sit in front of.

It is likewise not a full DataCite API proxy, does not replace a dedicated repository platform for institutions that already have one, and does not host landing pages (it monitors them).
