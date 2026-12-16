# Spatie Laravel Data and Wayfinder 0.1.x for type safety

DOI Forge uses Spatie Laravel Data for typed Data objects with colocated validation and generated TypeScript (via TypeScript Transformer), and the released Wayfinder 0.1.x line for typed route and action functions. The DataCite metadata shape is deeply nested, and flat FormRequest rule arrays are verbose and error-prone for structures like `creators[].nameIdentifiers[]` and `relatedItems[].contributors[]`; Data classes give per-structure validation and clean controller type-hints. The aim is for generated TypeScript to cover every page prop, form payload and API response, so that no TypeScript is hand-maintained; shapes not yet backed by a Data class should move to one rather than gain new hand-written types. The `datacite-php-sdk` stays framework-agnostic: Data classes live in DOI Forge only.

## Considered Options

Wayfinder `next` (the 1.0 beta) was rejected in March 2026 for being beta with an unstable API and known performance issues. Re-checked in December 2026: still unreleased (latest tag v0.1.23, October 2026; `next` and `1.0-grind` remain branches).

## Consequences

Revisit when Wayfinder 1.0 is tagged. The revisit is wider than a version bump: per the beta announcement, `next` also generates TypeScript for Inertia page props and form requests, overlapping with TypeScript Transformer, so it should also decide whether Wayfinder replaces TypeScript Transformer for those types.
