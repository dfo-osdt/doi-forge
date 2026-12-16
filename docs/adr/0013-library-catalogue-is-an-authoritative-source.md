# The library catalogue is an Authoritative Source and skips Review

The library catalogue sync (Sierra) updates its named fields (keywords) on Published DOI Records directly in DataCite, without a Revision or a Review. Each change is recorded in the audit log, with the sync as the actor, so it stays in the DOI's Accountability Chain. This reverses the original design (§16.5), which turned every difference into a sync conflict for a person to resolve because "published DOIs should not be silently overwritten". We trust the library as authoritative for those fields. The scope is small, the changes are audited, and DataCite keeps metadata versions, so a bad sync can be found and reverted. Routing every keyword update through an Approver would add review load without adding accountability.

## Consequences

An Authoritative Source is trusted with named fields only, never the whole record. Adding a second Authoritative Source, or widening the library's fields, is a new decision, not a configuration change.
