# Published DOI Records never leave Published; changes go through a Revision

Once a DOI Record is Published, its DOI Forge State stays Published for good. Proposed changes to it are a Revision, which goes through its own Submissions and Reviews, while DataCite keeps the previously approved metadata until the Revision is approved. The original design moved an edited Published record back to Pending Approval and then possibly Rejected, so one state meant both "never published" and "published with pending changes". That made `canWithdraw()` allow withdrawing a rejected edit, which would try to delete a DOI that DataCite has already made permanent. A DOI that is out there is out there for good, so the state must say so. Pending Approval, Rejected and Withdrawn therefore describe only records that were never Published, and abandoning a Revision is Discard Revision, never Withdraw.

## Consequences

A Revision needs its own progress (pending, rejected, approved) apart from the record's DOI Forge State. This is the first place the workflow carries a second, nested state machine.
