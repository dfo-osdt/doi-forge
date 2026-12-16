# No event sourcing

DOI Forge uses standard Eloquent models with Spatie Activity Log, not event sourcing. The audit requirements are real but well served by Spatie Activity Log combined with DataCite's own activity log.

## Considered Options

Event sourcing with Laravel Verbs was considered and rejected: the domain is simple, replay is never needed independently of DataCite, externally minted DOIs have no event history (an impedance mismatch), and the operational and contribution overhead isn't justified by the benefits.
