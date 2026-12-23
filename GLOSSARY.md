# DOI Forge

DOI Forge is a governance layer in front of DataCite: it controls who may create, approve and publish DOIs for an institution's DataCite Repositories, and records every action taken.

## Language

### DataCite

**Repository**:
A DataCite Repository: an account registered with DataCite that issues DOIs under its Prefix. It is the scope for everything else in DOI Forge.
_Avoid_: Team, client, DataCite account

**Prefix**:
The `10.xxxx` namespace a Repository issues DOIs under in DOI Forge. A DataCite Repository can hold several; DOI Forge uses the one chosen when the Repository is added, and it never changes.
_Avoid_: Repository (as a synonym)

**DOI**:
The identifier DataCite registers for a resource, such as `10.1234/abc`. It always means the identifier, never DOI Forge's record of it.
_Avoid_: DOI (for the record), DOI string

**Mandatory Properties**:
The metadata DataCite requires before a DOI can become registered or findable. Every Validator reports a missing one as an Error.
_Avoid_: required fields, minimum set

**DataCite State**:
Where a DOI stands in DataCite: draft, registered or findable. DOI Forge reads it but does not define it.
_Avoid_: state, status (unqualified)

### DOI Records

**DOI Record**:
DOI Forge's record of one DOI being governed: its DOI Forge State, metadata, Requesters and Reviews. It can exist before DataCite has assigned it a DOI.
_Avoid_: DOI, submission, draft (for the record itself)

**Requester**:
A User a DOI Record belongs to. A record has one or more Requesters: its Primary Requester and anyone they add. Being a Requester is a link to one record, not a Role: a User without the Submitter Role on the Repository can still be added to a record there, and can edit and submit it.
_Avoid_: requestor, owner, author, creator, submitter

**Primary Requester**:
The Requester who started a DOI Record. Every record has exactly one.
_Avoid_: owner

**Accountability Chain**:
The recorded sequence of who, or which Authoritative Source, started, edited, submitted, approved and handed over a DOI Record, and changed its metadata. Keeping it complete is what DOI Forge is for.
_Avoid_: history, audit trail (as a synonym)

**Metadata Profile**:
A Repository's saved metadata defaults that pre-fill a new DOI Record.
_Avoid_: Profile, template, preset

### DOI Forge States

**DOI Forge State**:
Where a DOI Record stands in DOI Forge's governance workflow. It is separate from the DataCite State and does not always move in step with it: a Draft, Pending Approval or Rejected record all sit on a DataCite draft.
_Avoid_: state, status (unqualified), DataCite State

**Composing**:
A DOI Record still being written. Nothing exists in DataCite yet, so it has no DOI.

**Draft**:
A DOI Record whose DOI is reserved in DataCite but not yet permanent. Its metadata can still be edited.
_Avoid_: DataCite draft (that is a DataCite State)

**Pending Approval**:
A DOI Record, never yet Published, that has been submitted and is waiting for a Decision. Only an Approver can change its metadata, and its DataCite State does not change.

**Published**:
A DOI Record whose DOI is permanent in DataCite, whether its DataCite State is registered or findable. A Published record never leaves this state; later changes go through a Revision.
_Avoid_: findable, registered, minted, live

**Rejected**:
A DOI Record, never yet Published, that an Approver sent back for corrections. It can be corrected and submitted again.

**Withdrawn**:
A DOI Record abandoned before it was ever Published.
_Avoid_: deleted, cancelled

### Approval

**Submission**:
One round of sending a DOI Record or a Revision for approval. Something that is rejected and resubmitted has several Submissions.
_Avoid_: submission (for the DOI Record itself)

**Review**:
One Approver's assessment of one Submission.
_Avoid_: approval (as a noun for the Review)

**Decision**:
The outcome of a Review: Approved or Rejected.

**Revision**:
Proposed changes to a Published DOI Record. A Revision goes through its own Submissions and Reviews, which can reject it, while the record stays Published and its metadata in DataCite stays the same until the Revision is approved.
_Avoid_: edit, update, new version

**Authoritative Source**:
An external system DOI Forge trusts to update a few named fields on Published DOI Records directly, without a Review; the library catalogue, for example, is trusted with keywords. Its changes are not Revisions, but each one is recorded in the Accountability Chain.
_Avoid_: sync conflict, auto-revision

**Hide**:
An Approver moving a Published DOI from findable to registered, with a recorded reason, so it still resolves but is no longer discoverable. The DOI stays Published.
_Avoid_: unpublish, retract, delete, withdraw

**Make Findable**:
An Approver moving a Published DOI from registered to findable, with a recorded reason.
_Avoid_: publish, unhide

**Discard Revision**:
Dropping a Revision's proposed changes, which leaves the DOI Record Published with the metadata DataCite already holds. It is the only way to abandon changes to a Published record, because a Published record can never be Withdrawn.
_Avoid_: withdraw (for a Published record)

**Landing Page**:
The web page a DOI resolves to. DOI Forge checks that it exists but does not host it.
_Avoid_: target URL, URL (as the concept)

### Metadata Quality

**Validator**:
A Repository's metadata quality check. It tells Requesters what must be fixed before a Submission, and shows Approvers what is still missing. The Repository's current Validator always applies, so changing it affects new Submissions and Revisions but is not applied retroactively to Published records. A Validator is never a person: the person is the Approver.
_Avoid_: metadata standard (as a synonym), rule set

**Finding**:
A single result reported by a Validator: which part of a DOI Record's metadata it concerns, its Severity, and the reason, written for the Requester or Approver who has to act on it.
_Avoid_: validation error, validation result

**Severity**:
How much a Finding matters. **Error** blocks both Submission and approval. **Warning** points out a gap the Approver should see and must be Acknowledged before approval. **Info** is advice only.

**Acknowledgement**:
An Approver's recorded acceptance of a Warning before approving.

### Access

**User**:
A person from the institution's directory that DOI Forge knows about, either because they signed in or because someone added them. A User's access comes from their Roles on each Repository, or from being an Administrator.
_Avoid_: account (for the User themselves), member, staff, invitee

**Permission**:
Allows one action, such as submitting a DOI Record for approval. Permissions apply within one Repository.

**Role**:
A named collection of Permissions, given to a User on one Repository. Every Role can view all of the Repository's DOI Records and their activity. A User can hold several Roles on the same Repository, and Roles do not include one another.
_Avoid_: team role, access level, rank

**Submitter**:
A Role that can start new DOI Records and submit them for approval. Every User holds it on every Repository by default, until an Administrator removes it.

**Editor**:
A Role that can modify any DOI Record in a Repository, except while it is Pending Approval.

**Approver**:
A Role that can review and edit submitted DOI Records and approve them, making their DOI permanent in DataCite as findable (the default) or registered. Only an Approver can Hide or Make Findable. An Approver is accountable for every DOI they approve in a Repository, including ones where they are also a Requester.

**Administrator**:
A User who manages Repositories, Users and their access, across all Repositories. It is the only access that is not scoped to a Repository. It includes no approving rights: an Administrator approves only where they hold the Approver Role.
_Avoid_: admin (for anything repository-scoped), superuser

**Account Review**:
An Administrator's review, every six months, of every User and their access: whether they are an Administrator, their Roles, whether they are deactivated, when they last signed in, and when and by whom they were added. "Account" is the security controls' word for a User together with their access; it does not name a separate thing.
_Avoid_: user audit, access audit
