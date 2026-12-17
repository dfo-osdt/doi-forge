# Independent Roles, scoped per Repository, with Submitter by default

Roles (Observer, Submitter, Editor, Approver) are independent collections of Permissions, not a ladder. A User can hold several of them on the same Repository, and all of them are scoped to that Repository through Spatie Permission's Teams feature, keyed on the Repository. A ladder would make an approve-only reviewer impossible and would force every Approver to also be an Editor. With independent Roles, a director's delegate can be "just Approver" while a librarian is "Editor and Approver". Overlapping Permissions (every Role can view) are harmless, because a User's Permissions are the union of their Roles. Scoping by Repository keeps the Role list at four no matter how many Repositories exist; OSP's regional roles (`nfl_editor`, `mar_editor`, …) show the per-scope role explosion this avoids.

Every User is given the Submitter Role on every active Repository when they are created, whether by signing in or by being added from the directory (ADR-0014), and on every new Repository when an Administrator adds one. Submitting is the baseline because the Approver, not access control, is the protection: nothing becomes permanent in DataCite without an approval. Submitter is still an assigned Role rather than an implicit right, so an Administrator can remove it from a specific User on a specific Repository. The global Administrator is the only access not scoped to a Repository.

## Consequences

An Approver may approve a DOI Record on which they are also a Requester. This is deliberate: Approvers are accountable for every DOI they approve, and an Approver sometimes has to do the whole thing on behalf of a director or a non-technical author.
