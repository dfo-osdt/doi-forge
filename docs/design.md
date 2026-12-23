# DOI Forge — System Design Document

**Version:** 1.7 (Draft)
**Status:** In Progress
**Language:** Bilingual (EN/FR)

---

## 1. Overview

DOI Forge is an open source DOI orchestration and governance layer for institutions that need multi-user control over their DataCite repositories. It sits between users and the DataCite API, adding role-based access control, metadata profiles, an approval workflow, and a full audit trail — capabilities that DataCite Fabrica does not provide natively.

It is designed for institutions that publish across multiple resource types or workflows but cannot adopt — or choose not to adopt — a dedicated data repository platform. Research institutes, libraries, government agencies, and universities with heterogeneous publishing processes are the target audience.

DOI Forge is not a DOI registry. DataCite remains the system of record for all DOIs. DOI Forge owns the actions taken against DataCite: who requested them, who approved them, and when.

By linking datasets, publications, and other research objects through well-maintained identifiers, DOI Forge supports FAIR principles — making research outputs Findable, Accessible, Interoperable, and Reusable — and advances institutional commitments to open science, transparency, and collaboration.

### 1.1 Problem Statement

DataCite Fabrica provides one account per repository with no user-level access control and no audit logging. Institutions with multiple staff, multiple workflows, or multiple resource types have no way to enforce governance over who can create or publish DOIs, or to demonstrate compliance with access control requirements.

Dedicated repository platforms (Dataverse, DSpace, Zenodo etc.) solve this problem well — but only for institutions that can standardise on a single platform. Institutions with five or six heterogeneous publishing processes, or those constrained by infrastructure policy, need a lighter governance layer that works with their existing workflows rather than replacing them.

### 1.2 Goals

- Provide multi-user, role-based access control scoped to DataCite repositories
- Enforce a human approval step before a DOI transitions from draft to findable
- Provide metadata profiles that simplify and standardise DOI creation across different resource types
- Log all actions with attribution for audit purposes
- Expose a simple API for automated draft DOI creation from existing publishing systems
- Monitor published DOI landing pages continuously for availability
- Support rich metadata relationships between datasets, publications, and other research objects
- Be designed with security audit and Authority to Operate (ATO) requirements in mind
- Be easily deployable as a self-hosted open source application
- Support fully bilingual interfaces (English and French built-in, extensible to other languages)
- Meet WCAG 2.2 Level AA and follow WAI-ARIA across the whole interface

### 1.3 Non-Goals

- DOI Forge is not a full DataCite API proxy
- DOI Forge does not store or sync DOI records locally — DataCite is queried directly for DOI browsing
- DOI Forge does not replace repository platforms for institutions that already have one
- DOI Forge does not host landing pages — it monitors them

---

## 2. Name

**DOI Forge** — works identically in English and French ("une forge"). Conveys the idea of crafting and minting something deliberate and durable. The name requires no translation and carries the same meaning in both languages.

---

## 3. Architecture

### 3.1 Stack

| Component                   | Technology                                                    |
| --------------------------- | ------------------------------------------------------------- |
| Backend framework           | Laravel 13                                                    |
| Frontend framework          | Vue 3 + Inertia.js                                            |
| Frontend language           | TypeScript (strict mode)                                      |
| UI components               | shadcn-vue                                                    |
| Route/action bindings       | Laravel Wayfinder (auto-generated TypeScript route functions) |
| Data objects / TypeScript   | Spatie Laravel Data + TypeScript Transformer                  |
| Database                    | PostgreSQL 18                                                 |
| Authentication (production) | Microsoft Entra ID via Socialite (Microsoft provider)         |
| Authentication (local/dev)  | Seeded users with a "sign in as" route, local/testing only    |
| API authentication          | Laravel Sanctum (token-based)                                 |
| Permissions                 | Spatie Laravel Permission with Teams                          |
| Audit logging               | Spatie Laravel Activity Log                                   |
| Job queues                  | Laravel Horizon + Redis                                       |
| DataCite SDK                | `vincentauger/datacite-php-sdk` (built on Saloon)             |
| Sierra SDK                  | `vincentauger/sierra-php-sdk` (built on Saloon, optional)     |
| Frontend code quality       | @antfu/eslint-config (linting + formatting)                   |
| Backend code quality        | Larastan (PHPStan level 5), Rector, Laravel Pint              |
| Testing                     | Pest PHP                                                      |
| CI/CD                       | GitHub Actions with self-hosted runner                        |
| Deployment                  | Docker Compose (self-hosted, on-prem VM)                      |

### 3.2 High-Level Design

```
User (Browser)
      |
      v
Vue 3 + Inertia (TypeScript / shadcn-vue)
      |
      v
DOI Forge (Laravel 13)
  ├── Auth layer (Entra ID / Sanctum)
  ├── Permission layer (Spatie + Teams)
  ├── Approval workflow
  ├── Metadata profiles
  ├── Audit log (Spatie Activity Log)
      |
      v
DataCiteService (Spatie Data ↔ SDK DTO boundary)
      |
      v
datacite-php-sdk (framework-agnostic, Saloon)
      |
      v
DataCite API
```

External publishing systems connect via the DOI Forge API using Sanctum tokens scoped to a repository.

### 3.3 Frontend Architecture

The frontend is Vue 3 with TypeScript, rendered server-side via Inertia.js. shadcn-vue provides the base component library. There is no separate API between the frontend and backend — Inertia carries typed page props directly.

**Type safety across the stack:**

Type safety is achieved through two auto-generation layers — no manually maintained TypeScript:

```
Wayfinder (stable)        → typed route/action functions (auto-generated)
Spatie Laravel Data       → typed Data objects with colocated validation (PHP)
TypeScript Transformer    → auto-generated TypeScript from Data classes, enums, page props
```

```
PHP Data classes (form payloads, page props, API responses, enums)
    → php artisan typescript:transform
    → resources/ts/types/ (auto-generated)
    → Vue components consume fully typed shapes

PHP controllers & routes
    → wayfinder:generate
    → resources/ts/wayfinder/ (auto-generated, never manually edited)
    → Vue components call typed actions
```

**Why Spatie Laravel Data?** The DataCite metadata shape is deeply nested — `creators[].nameIdentifiers[]`, `relatedItems[].contributors[]`, `titles[]` with lang attributes. Data classes provide colocated validation on each nested structure, clean controller type-hints, and auto-generated TypeScript for all page props, form payloads, and API responses — not just the DataCite shape. The SDK (`datacite-php-sdk`) remains framework-agnostic; Data classes live in DOI Forge and mirror the SDK's DTO shapes.

**Why not Wayfinder `next`?** The `next` branch promises the same TypeScript generation for models, enums, form requests, and Inertia props — but as of March 2026 it remains in beta with known performance issues and an unstable API. This can be revisited when it reaches a stable release.

DOI Forge's `DoiRecordState` and the DataCite enums (`RelationType`, `ResourceTypeGeneral` etc.) are PHP enums — TypeScript Transformer generates their TypeScript counterparts automatically.

**Form state mirrors DataCite schema:**

The Vue form holds DataCite-shaped data natively — `titles`, `creators`, `descriptions`, `relatedItems` etc. match the SDK structure exactly. The `relatedItems` field captures rich relationships between research objects — a publication linked to its underlying dataset, a report that supersedes a previous one, a translation of an existing work. These relationships are first-class metadata in DataCite and surfaced prominently in the DOI Forge form. There is no translation layer between what the component holds, what gets posted, and what the SDK receives.

`form_data` in the database is this same JSON. Loading a draft back into the form is `DoiData::from($doi->form_data)` on the backend and typed props on the frontend — no dehydration needed.

**Profile initialises, Vue owns:**

When a user starts a new DOI, the profile's `data` (a `DoiData` DTO) seeds the form. From that point the user owns the data entirely. Vue components handle their own DataCite structure (`CreatorFieldGroup.vue`, `TitleField.vue`, `RelatedItemsSection.vue` etc.). Sections present in the seed data appear in the form; sections absent are hidden by default. No dynamic renderer, no field definition system.

**Accessibility:**

Every page and component meets WCAG 2.2 Level AA, in English and in French. Interactive widgets follow WAI-ARIA and the patterns of the WAI-ARIA Authoring Practices Guide:

- **Native first.** Native HTML elements are used wherever they exist (`<button>`, `<a>`, `<label>`, `<fieldset>`, landmarks); ARIA is added only where HTML has no equivalent, never to restate native semantics.
- **Components.** shadcn-vue is built on Reka UI, whose primitives (dialog, dropdown menu, select, tooltip etc.) implement the APG patterns, including roles, states, focus management and keyboard interaction. Custom components follow the same patterns, and changes to the shadcn-vue copies must not remove that behaviour.
- **Keyboard.** Everything works with the keyboard alone, in a logical order, with a visible focus indicator. Dialogs trap and return focus.
- **Forms.** Every field has a programmatic label. Validation errors are linked to their field (`aria-describedby`, `aria-invalid`) and announced, and the DOI form's autosave status is announced through a live region.
- **Language.** The page's `lang` attribute follows the active locale, and content in the other language, such as a French title on an English page, carries its own `lang`.
- **Visual.** Text and interface contrast meet AA in both light and dark appearance, information is never conveyed by colour alone, and layouts reflow at 320 CSS pixels and 200% zoom.
- **Enforcement.** `eslint-plugin-vuejs-accessibility` checks templates at lint time, and `tests/Browser/AccessibilityTest.php` runs axe-core on every page in light and dark appearance (signed-in pages in English and French too); a new page is added to that test. Keyboard flow, focus order and screen reader output still need a manual check.

### 3.4 What DOI Forge Persists

DOI Forge deliberately stores only what is needed for governance. It does not mirror DOI records.

| Table                                   | Purpose                                                                                                                                                      |
| --------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `repositories`                          | DataCite repository config, encrypted credentials, validator assignment                                                                                      |
| `profiles`                              | Metadata profiles — seed data (DoiData DTO), per repository (soft-deleted). No FK from DOIs — profile usage is recorded in the activity log at creation time |
| `doi_record_reviews`                           | Review history — decisions, notes, validator snapshots, acknowledged warnings                                                                                |
| `validators`                            | Seeded registry of available metadata standard validators (stable IDs, slugs, class references)                                                              |
| `doi_records`                                  | Full DOI lifecycle from composing through publication — DataCite-shaped `form_data` autosaved incrementally                                                  |
| `users`                                 | Local user records, created on first Entra sign-in or when added from the directory (ADR-0014)                                                               |
| `personal_access_tokens`                | Sanctum API tokens (Spatie managed)                                                                                                                          |
| `repository_integrations`               | Optional external metadata source configs per repository                                                                                                     |
| `integration_sync_conflicts`            | Pending conflicts awaiting human resolution                                                                                                                  |
| `activity_log`                          | Full audit trail (Spatie)                                                                                                                                    |
| `roles / permissions / model_has_roles` | Spatie permission tables                                                                                                                                     |

All tables use integer primary keys. Enumeration is not a concern — authentication and authorization prevent unauthorized access regardless of ID guessability. The DOI string itself (`10.1234/abc-xyz`) is the meaningful external identifier and is always returned in API responses.

DOI browsing and detail views query the DataCite API directly via the SDK.

### 3.5 DataCite Service Layer

The `DataCiteService` is the single boundary between DOI Forge and the `datacite-php-sdk`. It translates between Spatie Data objects (used throughout DOI Forge) and the SDK's framework-agnostic DTOs. No other code in DOI Forge touches SDK DTOs directly, except `DataCiteRepositories`, which looks Repositories up on DataCite's public API and checks their passwords when an Administrator adds one.

**Why a parallel set of Data classes?**

The SDK ships plain PHP DTOs — framework-agnostic, no validation, no TypeScript generation. DOI Forge needs Spatie Data versions of the same DataCite shape to get colocated validation, auto-generated TypeScript, Inertia page props, and form request hydration. The two sets mirror the same DataCite JSON structure — conversion is `->toArray()` / `::from()` in each direction.

| Concern                        | SDK DTO | Spatie Data                          |
| ------------------------------ | ------- | ------------------------------------ |
| DataCite JSON shape            | Yes     | Yes (same shape)                     |
| Colocated validation rules     | No      | `rules()` on each nested class       |
| TypeScript generation          | No      | Automatic via TypeScript Transformer |
| Inertia page props             | Manual  | Automatic                            |
| Enum casting, nested hydration | Manual  | Declarative                          |
| Form request hydration         | No      | `DoiData::from($request)`            |

**Directory structure:**

```
app/
  Data/
    Doi/
      DoiData.php                    ← top-level, mirrors DataCite schema
      CreatorData.php
      NameIdentifierData.php
      TitleData.php
      DescriptionData.php
      TypesData.php
      PublisherData.php
      RelatedItemData.php
      AlternateIdentifierData.php
      ...
  Services/
    DataCite/
      DataCiteService.php            ← the boundary (Spatie Data ↔ SDK DTO)
```

**Service:**

```php
final class DataCiteService
{
    private DataCite $client;

    public function for(Repository $repository): static
    {
        $this->client = new DataCite(
            repositoryId: $repository->datacite_repository_id,
            password: $repository->datacite_password,
        );

        return $this;
    }

    public function createDraft(DoiData $data): DOIData
    {
        // Spatie Data → SDK DTO (outbound)
        $input = CreateDOIInput::fromArray($data->toArray());

        return $this->client->send(new CreateDOI($input))->dto();
    }

    public function getDoi(string $doi): DoiData
    {
        $response = $this->client->send(new GetDOI($doi))->dto();

        // SDK DTO → Spatie Data (inbound)
        return DoiData::from($response->attributes->toArray());
    }
}
```

**Not a singleton:**

Each call resolves a fresh instance. The `for()` method configures it with a specific repository's credentials. This supports jobs and admin views that work across multiple repositories in a single process.

```php
// Usage in a controller or job
$datacite = app(DataCiteService::class)->for($doi->repository);
$result = $datacite->createDraft($data);
```

**Testing:**

Tests mock the concrete class directly — no interface needed, Laravel's container handles it:

```php
$this->mock(DataCiteService::class, function ($mock) {
    $mock->shouldReceive('for')->andReturnSelf();
    $mock->shouldReceive('createDraft')->andReturn(DataCiteFixtures::createdDoi());
});
```

For tests that verify the full SDK path, Saloon's `MockClient` is used with recorded fixtures (see §14.3).

---

## 4. Domain Model

### 4.1 Repository

A DataCite repository (one-to-one with a DataCite prefix). Holds encrypted credentials and is the top-level scope for all permissions, profiles, and metadata quality enforcement.

Each repository is assigned a single metadata standard validator — the quality gate for every DOI published under that prefix. This keeps governance simple: one prefix, one set of credentials, one standard. Institutions that publish across different resource types (publications, data, maps) should use separate repositories with separate prefixes, each enforcing the appropriate standard.

An Administrator adds a repository by its DataCite Repository ID. DOI Forge looks it up on DataCite's public API to confirm it exists and to pre-fill its names and prefixes; everything else stays in DataCite. When the DataCite repository holds several prefixes, the Administrator picks the one DOI Forge uses. Repositories are never deleted, and the repository ID and prefix cannot change once added.

**Key fields:**

- `name_en`, `name_fr` — human-readable name, required and editable; pre-filled from DataCite's `name` and `alternateName`, because DataCite holds only one name
- `datacite_repository_id` — e.g. `FORGE.REPO`; also the DataCite API username, so not secret, and the Repository's key in URLs (ADR-0015)
- `datacite_prefix` — e.g. `10.1234`, chosen from the repository's DataCite prefixes
- `datacite_password` — encrypted, required when the repository is added and checked against DataCite before it is saved; write-only (never sent back to the browser, shown only as when and by whom it was last set) and replaceable
- `validator_id` — FK to `validators`, nullable (the metadata standard enforced for this repository)
- `active` — boolean

Credentials are stored using Laravel's built-in `encrypted` cast. They are never included in audit log payloads. Credential updates are logged as a named action (who rotated credentials, when) without recording the values themselves.

Each department deployment will start with one repository and can add more as DataCite provisioning allows (e.g. separate prefixes for publications, data, maps). Separate repositories for different resource types is the recommended pattern — it aligns with how DataCite provisions prefixes, keeps validators focused, and avoids requiring users to classify their submission at creation time.

### 4.2 Profile

A profile is a database record scoped to a repository. Its single job is to **seed the form** when a new DOI is started — pre-filling repetitive metadata like publisher, series, ISSN, and organisation details so the user doesn't have to type them every time.

Profiles do not own validator configuration. The metadata standard is set at the repository level (see §4.1). Profiles are variations within that standard — a "Technical Report" profile and a "Research Document" profile in the same publications repository both inherit the same quality gate.

Profiles are managed via the admin UI — no code changes required to create, modify, or deactivate a profile.

**Key fields:**

- `repository_id` — FK, which repository this profile belongs to
- `name_en`, `name_fr` — human-readable name
- `data` — JSON, a serialized `DoiData` DTO that seeds `form_data` when a new DOI is created
- `active` — boolean

**The `data` column is a `DoiData` DTO.** It holds DataCite-shaped JSON — the same structure as `form_data` on the `doi_records` table and the same DTO passed to the DataCite SDK. When a user starts a new DOI, the profile's `data` is copied directly into the DOI's `form_data`. From that point the user owns the data entirely.

The seed data also implicitly controls which form sections are shown — sections present in the seed appear in the form, sections absent are hidden by default.

**Example profile `data`:**

```json
{
  "language": "en",
  "types": { "resourceTypeGeneral": "Report" },
  "publisher": {
    "name": "Fisheries and Oceans Canada",
    "publisherIdentifier": "https://ror.org/02qa1x782",
    "publisherIdentifierScheme": "ROR"
  },
  "titles": [
    { "title": "", "lang": "en" },
    { "title": "", "lang": "fr" }
  ],
  "descriptions": [
    { "description": "", "descriptionType": "Abstract", "lang": "en" },
    { "description": "", "descriptionType": "Abstract", "lang": "fr" },
    { "description": "", "descriptionType": "SeriesInformation" }
  ],
  "relatedItems": [
    {
      "title": "Canadian Technical Report of Hydrography and Ocean Sciences",
      "relatedItemType": "Other",
      "relationType": "IsPublishedIn",
      "relatedItemIdentifier": "1488-5417",
      "relatedItemIdentifierType": "ISSN"
    }
  ],
  "alternateIdentifiers": [
    { "alternateIdentifier": "1488-5417", "alternateIdentifierType": "ISSN" }
  ]
}
```

**DOI creation from a profile:**

```php
$doi = DoiRecord::create([
    'repository_id' => $profile->repository_id,
    'form_data'     => $profile->data,
    'state'         => DoiRecordState::Composing,
    'requester_id'  => $user->id, // the Primary Requester
]);

// The activity log records which profile was used at creation time
activity()
    ->on($doi)
    ->withProperties(['profile_id' => $profile->id, 'profile_name' => $profile->name_en])
    ->log('doi.created');
```

The profile participates at one moment: when a new DOI is created (`data` seeds the form). After that it is irrelevant — the user's `form_data` is the truth. The DOI does not store a reference to the profile; the activity log captures which profile was used at creation time for audit purposes. Metadata quality enforcement is handled by the repository's assigned validator (see §4.3).

### 4.3 Validators

Validators express metadata quality rules. They run at both gates (ADR-0004): at submission they tell the Requester what must be fixed (an `error` blocks the Submission), and at approval they show the Approver what is still missing. Every validator includes DataCite's Mandatory Properties as errors. A validator always judges against the repository's current validator, so changing it affects new Submissions and Revisions but is not applied retroactively to published DOIs. The same check runs when an Approver edits a DOI under review: an error they introduce blocks their own approval.

Each repository is assigned a single validator — one metadata standard per prefix. This keeps governance simple and avoids conflicting or overlapping rules. Institutions that publish across different resource types (publications, data, maps) use separate repositories with separate validators, matching how DataCite provisions prefixes.

Validators are PHP classes in `app/Validators/`, reviewed via PR, fully type-checked by Larastan, version-controlled. Available validators are registered in a seeded `validators` database table with stable IDs, slugs, and class references (see §4.3.1).

**Attachment point:**

Each repository declares its validator via a `validator_id` FK on the `repositories` table. When a DOI is submitted or approved, `ValidatorService` reads the validator from the DOI's repository and resolves it to the PHP class.

**Three severity levels:**

- `error` — hard block. It stops a Submission, and the Approver cannot approve until the condition is resolved: they fix it themselves or reject the DOI back to the Requesters.
- `warning` — should be addressed but not required. The approver sees the issue and must explicitly acknowledge it before approving. Does not block publication on its own.
- `info` — recommended best practice. Shown to the editor and approver as advisory guidance. Never blocks submission or approval. Represents the ideal metadata quality target.

**Interface:**

Validators receive a `DoiData` DTO — the same Spatie Data object constructed via `DoiData::from($doi->form_data)` that is passed to the DataCite SDK. This gives validators fully typed, IDE-navigable access to the nested DataCite shape rather than raw array access.

```php
interface ValidatorInterface
{
    /** Human-readable name shown in the approver UI. */
    public function name(): string;

    /** @return ValidationResult[] */
    public function validate(DoiData $data): array;
}
```

```php
enum ValidationSeverity
{
    case Error;
    case Warning;
    case Info;
}

final class ValidationResult
{
    public function __construct(
        public readonly ValidationSeverity $severity,
        public readonly string $validator, // class name, for activity log
        public readonly string $field,     // dot-notation path, e.g. 'creators.0.nameIdentifiers'
        public readonly string $message,
    ) {}

    public static function error(string $class, string $field, string $message): self
    {
        return new self(ValidationSeverity::Error, $class, $field, $message);
    }

    public static function warning(string $class, string $field, string $message): self
    {
        return new self(ValidationSeverity::Warning, $class, $field, $message);
    }

    public static function info(string $class, string $field, string $message): self
    {
        return new self(ValidationSeverity::Info, $class, $field, $message);
    }
}
```

#### 4.3.1 Validator Registry (Database-Seeded)

Available validators are stored in a `validators` table maintained by a database seeder. This provides stable IDs that survive class renames, enables versioning, and gives the admin UI a concrete list of available standards.

**Schema:**

```php
$table->id();
$table->string('slug')->unique();      // e.g. 'dfo-publications'
$table->string('class');                // e.g. App\Validators\DfoPublicationsMetadataStandard::class
$table->string('name_en');              // human-readable name
$table->string('name_fr');
$table->string('description_en');       // one-line summary of what this standard enforces
$table->string('description_fr');
$table->timestamps();
```

**Seeder:**

```php
// database/seeders/ValidatorSeeder.php
Validator::upsert([
    [
        'id' => 1,
        'slug' => 'dfo-publications',
        'class' => DfoPublicationsMetadataStandard::class,
        'name_en' => 'DFO Publications Metadata Standard',
        'name_fr' => 'Norme de métadonnées des publications du MPO',
        'description_en' => 'Enforces DFO publication requirements: bilingual titles, abstracts, series information, and ISSN.',
        'description_fr' => 'Applique les exigences de publication du MPO : titres bilingues, résumés, information de série et ISSN.',
    ],
    [
        'id' => 2,
        'slug' => 'dfo-data',
        'class' => DfoDataMetadataStandard::class,
        'name_en' => 'DFO Data Metadata Standard',
        'name_fr' => 'Norme de métadonnées des données du MPO',
        'description_en' => 'Enforces DFO data requirements: spatial coverage, temporal extent, and subject vocabulary.',
        'description_fr' => 'Applique les exigences de données du MPO : couverture spatiale, étendue temporelle et vocabulaire de sujets.',
    ],
    [
        'id' => 3,
        'slug' => 'datacite-minimum',
        'class' => DataciteMinimumStandard::class,
        'name_en' => 'DataCite Minimum Standard',
        'name_fr' => 'Norme minimale DataCite',
        'description_en' => 'Enforces DataCite required and recommended properties only.',
        'description_fr' => 'Applique uniquement les propriétés requises et recommandées de DataCite.',
    ],
], ['id'], ['slug', 'class', 'name_en', 'name_fr', 'description_en', 'description_fr']);
```

Adding a new validator is: create the PHP class, add a row to the seeder, run the seeder. Renaming a class is a seeder update — the stable ID and slug are unchanged, so repository assignments are unaffected. Versioning is also straightforward — `dfo-publications-v2` is a new row; the admin swaps the repository's `validator_id` when ready.

**Boot-time integrity check:**

On application boot, a service provider verifies that every `class` referenced in the `validators` table exists and implements `ValidatorInterface`. In local/testing environments this throws an exception; in production it logs a critical warning. This catches stale references after a class rename where the seeder wasn't updated.

**`ValidatorService`:**

`ValidatorService` is the single call site for running validators. It reads the validator from the DOI's repository and returns the results.

```php
final class ValidatorService
{
    /**
     * Run the repository's validator and return every result.
     * Callers inspect severity to decide whether to block, require acknowledgement, or show as advisory.
     *
     * @return ValidationResult[]
     */
    public function run(DoiRecord $doi, DoiData $data): array
    {
        $validator = $doi->repository->validator;

        if (! $validator) {
            return [];
        }

        return app($validator->class)->validate($data);
    }
}
```

The caller constructs `DoiData::from($doi->form_data)` once and passes the same instance to both `ValidatorService::run()` and the DataCite SDK call — no redundant hydration.

**Example:**

```php
final class DfoPublicationsMetadataStandard implements ValidatorInterface
{
    public function name(): string
    {
        return 'DFO Publications Metadata Standard';
    }

    public function validate(DoiData $data): array
    {
        $results = [];

        // Error — hard block
        if ($data->titles->isEmpty()) {
            $results[] = ValidationResult::error(static::class, 'titles', 'At least one title is required.');
        }

        // Warning — should have, acknowledge to proceed
        if ($data->descriptions->isEmpty()) {
            $results[] = ValidationResult::warning(static::class, 'descriptions', 'At least one description is strongly recommended.');
        }

        // Info — best practice, never blocks
        $hasOrcid = $data->creators
            ->some(fn (CreatorData $creator) => $creator->nameIdentifiers->isNotEmpty());

        if (! $hasOrcid) {
            $results[] = ValidationResult::info(static::class, 'creators.0.nameIdentifiers', 'Including an ORCID for at least one creator improves discoverability.');
        }

        return $results;
    }
}
```

**Where validators run:**

1. **At submission (hard block)** — validators run before the DOI enters `pending_approval`. Any `error`-level result blocks submission. Warnings and info results are surfaced to the editor so they can address issues before the DOI reaches the approver's inbox — neither blocks submission.
2. **At approval (gate)** — validators run again before the approval is processed. Any `error`-level result blocks approval. `warning`-level results are shown to the approver, who must acknowledge each one before the approval proceeds. `info`-level results are shown for awareness but require no action.

Running validators at submission gives editors early feedback. Running them again at approval ensures the gate is enforced on the final `form_data` state, not whatever the editor saw when they originally submitted.

**Approver UI:**

The approval view shows a validator results panel. Errors are listed with a clear block indicator. Warnings have an acknowledgement checkbox per item. Info items are shown as advisory text. The Approve button is disabled until all errors are resolved and all warnings acknowledged.

**Activity log:**

Validator results and acknowledged warnings are captured in two places: the `doi_record_reviews` table (structured, queryable) and the Spatie activity log (unified audit trail). The `doi_record_review` record stores the full `validator_results` snapshot and `acknowledged_warnings` at the time of the decision. The activity log entry references the review ID for cross-referencing (see §4.7).

### 4.4 User

Created on first Entra ID sign-in, or earlier when an administrator or a requester adds the person from the directory (see §11). On creation the user is given the `submitter` role on every repository, active or not (ADR-0011); an administrator can remove it, or add `editor` and `approver`, per repository. Users are never deleted, because the accountability chain refers to them: an administrator deactivates them instead.

### 4.5 DOI Record

A DOI record tracks the governance lifecycle from initial form composition through publication. The `form_data` column holds DataCite-shaped JSON. Until publication it is the working metadata, autosaved incrementally and passed directly to the SDK; after publication DataCite is the system of record (ADR-0001), and `form_data` holds at most the proposed changes of a pending Revision.

**Key fields:**

- `repository_id`
- `form_data` — JSON, full DataCite-shaped metadata, autosaved incrementally
- `doi` — null until DataCite confirms draft creation
- `state` — `DoiRecordState` enum cast: `composing | draft | pending_approval | published | rejected | withdrawn`
- `requester_id` — FK to users, the Primary Requester: who started the record (resolved from email for API submissions). Can be reassigned, rarely, and every change is logged. Other Requesters are invited onto the record and held separately. Who submitted each round is recorded on that round's review, not here
- `external_reference` — string, nullable, unique per repository. Provided by external systems via the API to enable idempotent draft creation and traceability back to the source system (e.g. `osp_pub_id_1234`)
- `published_at` — timestamp, nullable, set on publication
- `url_resolves` — boolean, set by background URL verification job
- `url_resolves_checked_at` — timestamp, nullable
- `url_resolves_error` — nullable, populated if verification fails
- `last_autosaved_at` — timestamp, shown in form UI ("Last saved X ago")

Approval history (who approved, when, with what notes) is tracked in the `doi_record_reviews` table (see §4.7), not inline on the DOI record.

### 4.6 DOI State Machine & Autosave

DOI Forge maintains its own application state machine that maps onto — but is distinct from — DataCite's state model.

**State mapping:**

| DOI Forge state    | DataCite state        | Notes                                                                                                   |
| ------------------ | --------------------- | ------------------------------------------------------------------------------------------------------- |
| `composing`        | none                  | Local only, nothing in DataCite                                                                         |
| `draft`            | `draft`               | DOI exists, deletable, not indexed                                                                      |
| `pending_approval` | `draft`               | Internal governance state — DataCite state unchanged while awaiting approval                            |
| `published`        | `findable` or `registered` | The Approver chooses at approval (findable by default); imported `registered` DOIs too (§17.2). Never left |
| `rejected`         | `draft`               | Returned to the Requesters for corrections, resubmittable — DataCite state unchanged                    |
| `withdrawn`        | none                  | User-initiated cancellation of an unpublished DOI — DataCite draft deleted, record soft-deleted locally |

`pending_approval` is purely internal: while a DOI awaits its first approval, DataCite remains `draft`. On approval the Approver chooses findable (the default) or registered, and the handler issues a metadata update with the `event: "publish"` or `event: "register"` flag.

**Hide and Make Findable.** An Approver can move a published DOI from `findable` to `registered` (**Hide**, DataCite's `hide` event: it still resolves but is no longer discoverable, e.g. for a retraction or sensitive data) or back (**Make Findable**). Both are applied directly, not through a Revision, because they change visibility rather than metadata. Both require a written reason and are recorded in the activity log. The DOI stays `published` either way.

**A published DOI never leaves `published` (ADR-0012).** Changes to it are a **Revision**: the proposed metadata is held in `form_data` and goes through its own submissions and reviews (pending → approved or rejected), while DataCite stays `findable` with the previously approved metadata. Approving a Revision pushes a metadata update to DataCite. A rejected Revision can be corrected and resubmitted, or abandoned with **Discard Revision**, which resets `form_data` from DataCite. A published DOI can never be withdrawn. Changes from an Authoritative Source (§16, ADR-0013) are applied directly and are not Revisions.

The `DoiRecordState` PHP enum makes this explicit:

```php
enum DoiRecordState: string
{
    case Composing       = 'composing';
    case Draft           = 'draft';
    case PendingApproval = 'pending_approval';
    case Published       = 'published';
    case Rejected        = 'rejected';
    case Withdrawn       = 'withdrawn';

    public function existsInDatacite(): bool
    {
        return match($this) {
            self::Composing, self::Withdrawn => false,
            default                          => true,
        };
    }

    public function isEditable(): bool
    {
        return in_array($this, [self::Composing, self::Draft, self::Rejected]);
    }

    public function canWithdraw(): bool
    {
        return in_array($this, [self::Composing, self::Draft, self::Rejected]);
    }
}
```

Because `pending_approval` and `rejected` only ever describe DOIs that were never published, `canWithdraw()` can never reach a `findable` DOI.

**State machine:**

```
[New DOI record started — Metadata Profile pre-fills the form]
        |
        v
    composing ──────────────────── [Withdraw] ──→ withdrawn
    (autosaved)                                   (record soft-deleted;
        |                                          DataCite draft deleted
 [Create Draft]                                    if one exists)
 (DataCite API: create draft)                          ↑
        |                                              |
        v                                              |
      draft ────────────────────── [Withdraw] ─────────┤
   (editable, autosaved)                               |
        |                                              |
 [Submit for approval]                                 |
 (validators run: errors block;                        |
  VerifyUrlJob queued, advisory)                       |
        |                                              |
        v                                              |
  pending_approval ←──── [Resubmit] ──────┐            |
  (only an Approver edits;                |            |
   review created)                        |            |
     |          \                         |            |
 [Approve]    [Reject] ──→ rejected ──────┘            |
     |                     (editable) ── [Withdraw] ───┘
 validators run
 (errors block, warnings
  require acknowledgement)
     |
     v
 published   (DataCite: findable or registered — never leaves this state)
     |   ↕ [Hide] / [Make Findable]  (Approver only, reason required)
     |
 [Propose Revision]
     |
     v
 Revision pending ── [Approve] ──→ metadata updated in DataCite
     |      \
     |    [Reject] ──→ Revision rejected ── [Resubmit] ──→ Revision pending
     |                       |
 [Discard Revision] ←────────┘
 (form_data reset from DataCite)
```

**States:**

- `composing` — local only, nothing in DataCite, autosaved via debounced PATCH
- `draft` — DOI exists in DataCite (deletable, not indexed), form still editable and autosaved
- `pending_approval` — awaiting human review; only an Approver can edit. DataCite state is unchanged (`draft`)
- `published` — DOI is permanent in DataCite (`findable` or `registered`), cannot be deleted, and never leaves this state. Metadata changes go through a Revision; visibility changes are Hide / Make Findable
- `rejected` — returned to the Requesters with notes, expected to be corrected and resubmitted. DataCite state unchanged (`draft`)
- `withdrawn` — user-initiated cancellation of an unpublished DOI (composing, draft, or rejected). DataCite draft deleted if it existed. Record soft-deleted locally but retained for audit. Only applies to DOIs that have never been published — a published DOI cannot be withdrawn. Distinct from `rejected` — withdrawn is a Requester choosing to abandon, rejected is the Approver sending it back

**URL verification** runs as a queued job when a DOI is submitted for approval. The result is stored as a flag (`url_resolves`, `url_resolves_checked_at`, `url_resolves_error`) on the DOI record — it is not a state transition. If the target URL returns a non-2xx response, the Requesters are notified. Because some institutional URLs sit behind auth or VPN, an approver can override the URL check and approve regardless — the verification result is advisory, not a hard block.

**Autosave:** The Vue form debounces a PATCH to `doi-records/{id}/autosave` two seconds after the last change. No validation runs on autosave — only on explicit "Create Draft" or "Submit for Approval" actions. The form can be closed and resumed at any point.

**Data flow to DataCite:**

```
Vue form_data (DataCite-shaped JSON)
    ↓ POST
DoiData (Spatie Data — validates + hydrates)
    ↓
DataCiteService::createDraft($doiData)
    ↓ (Spatie Data → SDK DTO internally)
datacite-php-sdk → DataCite API
```

```
DataCite API → datacite-php-sdk
    ↓
DataCiteService::getDoi($doi)
    ↓ (SDK DTO → Spatie Data internally)
DoiData (Spatie Data — typed props for Inertia / form_data for storage)
```

The Data classes mirror the DataCite shape exactly. The `DataCiteService` is the single seam where Spatie Data meets the SDK (see §3.5). The `existsInDatacite()` check on `DoiRecordState` guards every DataCite API call.

### 4.7 DOI Reviews

Review history is tracked in a dedicated `doi_record_reviews` table rather than inline fields on the DOI record. This preserves the full approval history across multiple submission rounds and provides a natural extension point for multi-step approval workflows.

**Schema:**

```php
$table->id();
$table->foreignId('doi_record_id')->constrained('doi_records')->cascadeOnDelete();
$table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete(); // who submitted this round
$table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // assigned reviewer
$table->string('role');                    // reviewer's role in this review: 'approver' (v1), future: 'recommender', 'section_lead'
$table->string('decision')->nullable();    // approved | rejected — null while pending
$table->text('notes')->nullable();         // reviewer's note to the Requesters (rejection reason, approval comment)
$table->json('validator_results')->nullable(); // snapshot of validation results at review time
$table->json('acknowledged_warnings')->nullable(); // warnings the reviewer explicitly accepted
$table->timestamp('completed_at')->nullable(); // null = pending, set when decided
$table->timestamps();
```

**Reviewer roles:**

The `role` column identifies _what capacity_ the reviewer is acting in for this specific review. In v1, the only role is `approver`. The column exists to support future multi-step workflows (e.g. `recommender` → `approver`, or `section_lead` → `approver`) without a schema migration. Queries like "show me all reviews where an approver (not a recommender) approved" work cleanly from day one.

**Status is derived, not stored:**

- **Pending:** `completed_at IS NULL` and `decision IS NULL`
- **Completed:** both `decision` and `completed_at` are set

The latest review where `completed_at IS NULL` is the active pending review. Completed reviews are immutable history.

**Ordering:**

Reviews are ordered by `created_at`. Within a single submission round, there is one pending review at a time (v1). In a future multi-step workflow, multiple reviews could be created in sequence — each with a different `role` — and processed in `created_at` order. The DOI only advances to `published` when all required review steps are completed.

**Flow (v1 — single approver):**

1. A Requester (or an Editor) submits the DOI for approval → a `doi_record_review` row is created with `role: 'approver'`, `submitted_by` set, `decision: null`, `completed_at: null`
2. Approver acts → `decision` is set (`approved` or `rejected`), `completed_at` is set, `validator_results` captures the validation snapshot
3. If rejected: a Requester fixes and resubmits → a new `doi_record_review` row is created
4. If approved with warnings: `acknowledged_warnings` records exactly which gaps the approver knowingly accepted

**Flow (future — multi-step):**

1. A Requester submits → `doi_record_review` created with `role: 'recommender'`
2. Recommender approves → `doi_record_review` created with `role: 'approver'`
3. Approver approves → DOI advances to `published`

The full review chain is preserved — if a DOI goes through three rounds of reject-fix-resubmit before approval, all reviews and their notes are in the audit trail.

**Activity log integration:**

Each review completion is also recorded in the Spatie activity log for the unified audit trail:

```php
activity()
    ->on($doi)
    ->withProperties([
        'review_id' => $review->id,
        'role'      => $review->role,
        'decision'  => $review->decision,
        'acknowledged_warnings' => $review->acknowledged_warnings,
    ])
    ->log("doi.review.{$review->decision}");
```

---

## 5. Permissions

Built on Spatie Laravel Permission with the Teams feature enabled. Teams map directly to repositories — a user's roles are always scoped to a specific repository. See ADR-0011.

### 5.1 Roles

A role is a named collection of permissions. Roles are independent, not a ladder: a user can hold several roles on the same repository, and their permissions there are the union of those roles. Every role can view all DOI records and activity on the repository, so people can see that a DOI has already been started before starting a duplicate. A user with no role on a repository sees only the DOI records there on which they are a Requester. They can edit and submit those, but can't start new ones.

| Role        | Scope          | Capabilities                                                                                        |
| ----------- | -------------- | --------------------------------------------------------------------------------------------------- |
| `submitter` | Per repository | Start DOI records and submit them for approval. Given to every user on every repository by default |
| `editor`    | Per repository | Modify any DOI record in the repository, except while it is pending approval                       |
| `approver`  | Per repository | Review, edit while pending approval, and approve or reject DOIs                                    |

Administrator is not a role: it is global access to manage repositories, assign roles, issue API tokens and reach the monitoring tools, held by a user rather than scoped to a repository. It includes no approving rights (§11.5). The first administrator is made on the server with `php artisan users:make-administrator {email}` after that person has signed in once; administrators grant it to others from the UI.

A user can hold different roles on different repositories (e.g. approver on publications, editor on data), and several on one (e.g. editor and approver). New users get `submitter` on every repository, active or not, and every user gets it on a newly added repository; an Administrator can remove it per user per repository. An approver may approve a DOI on which they are also a Requester: they are accountable for every DOI they approve.

### 5.2 Permission Events (Activity Log)

All permission changes are recorded in the Spatie activity log with attribution:

- User granted role on repository (by whom)
- User role revoked (by whom)
- API token issued (by whom, for which repository, with which abilities)
- API token revoked

Each role entry names the role and the repository. The `submitter` role given by default is not logged per user, because it follows from when the user was created and when the repository was added; the one-off backfill for users who existed before roles gets a single entry.

This provides a complete access audit trail answering "who had what access, and when" — a common GC compliance requirement.

---

## 6. API

A focused REST API for specific integration scenarios. Not a full DataCite proxy.

### 6.1 Authentication

Sanctum personal access tokens, issued by an Administrator and scoped to a repository and ability set.

```
POST /api/v1/repositories/{repository}/doi-records/draft
Authorization: Bearer {token}
```

Tokens are scoped with abilities, limiting blast radius if credentials are compromised:

```php
$token = $user->createToken(
    name: 'Publication System Integration',
    abilities: ['doi-records:draft'],
);
```

### 6.2 Endpoints (v1)

#### Create Draft DOI

```
POST /api/v1/repositories/{repository}/doi-records/draft
```

API-created DOIs skip the `composing` state entirely — the calling system already has a complete metadata payload, so there is no interactive form-filling phase. The DOI goes directly to DataCite as a `draft`.

**Request:**

```json
{
  "profile_id": 3,
  "submitted_by": "john.doe@dfo-mpo.gc.ca",
  "external_reference": "osp_pub_id_1234",
  "metadata": {
    "titles": [
      { "title": "My Report Title", "lang": "en" },
      { "title": "Titre de mon rapport", "lang": "fr" }
    ],
    "creators": [{ "name": "Smith, John" }],
    "publicationYear": 2026
  }
}
```

**Fields:**

- `profile_id` — required. Which profile's seed data to use as the base.
- `submitted_by` — required. Email of the person the DOI is created for; they become its Primary Requester (`requester_id`). Must match an allowed email domain configured per deployment (e.g. `@dfo-mpo.gc.ca`, `@ec.gc.ca`). The email is resolved to an existing user record, ignoring letter case — if no user exists with that email, the request is rejected. This ensures attribution integrity without creating shadow user records.
- `external_reference` — optional. A caller-supplied identifier for idempotent draft creation. Unique per repository — if a second request arrives with the same `external_reference`, the existing DOI is returned instead of creating a duplicate. Also provides audit traceability back to the source system.
- `metadata` — optional. DataCite JSON shape, merged on top of the profile's seed data.

The `metadata` field follows the DataCite JSON shape. When provided, it is **merged on top of the profile's seed data** — request values take precedence over profile defaults. This lets calling systems pre-fill fields specific to a publication while inheriting the profile's standard values (publisher, resource type, series info, etc.).

```php
$formData = array_replace_recursive($profile->data, $request->metadata ?? []);
```

**Response (201):**

```json
{
  "doi": "10.1234/abc-xyz",
  "state": "draft",
  "external_reference": "osp_pub_id_1234",
  "id": 42
}
```

If `external_reference` was provided and already exists for this repository, the response returns the existing record with a `200` instead of `201`.

The response includes the DOI Forge record `id` so the calling system can reference it if needed. Publication in DataCite (draft → findable) always requires a human approval step in the DOI Forge web UI.

---

## 7. Audit Trail

All significant actions are recorded via Spatie Activity Log with full attribution.

### 7.1 DTO-Based Payload Logging

Because `form_data` is DataCite-shaped JSON and the Spatie Data classes mirror the SDK's DTO shape exactly, every API call logs the exact payload sent to DataCite — not an approximation. The `DataCiteService` (§3.5) handles the conversion internally; the caller works entirely with `DoiData`:

```php
$data = DoiData::from($doi->form_data);

// Exact payload logged before sending
activity()
    ->on($doi)
    ->withProperties(['payload' => $data->toArray()])
    ->log('doi.draft_requested');

$datacite = app(DataCiteService::class)->for($doi->repository);
$response = $datacite->createDraft($data);
```

On metadata updates, a before/after diff is logged alongside the payload:

```php
activity()
    ->on($doi)
    ->withProperties([
        'before'  => $doi->getOriginal('form_data'),
        'after'   => $doi->form_data,
        'payload' => $data->toArray(),
    ])
    ->log('doi.metadata_updated');
```

This means the audit log answers "what exactly did we send to DataCite, and what changed from the previous version" with no additional effort.

The same service path enables import — a DOI fetched from DataCite via `DataCiteService::getDoi()` returns a `DoiData` instance that maps directly to `form_data` (see §17).

### 7.2 Actions Logged

- Repository created / credentials rotated
- User granted / revoked access on a repository
- API token issued / revoked
- DOI record created (`composing`)
- Draft DOI requested — with full `CreateDOIInput` payload
- Draft DOI confirmed — with DataCite response (DOI assigned)
- DOI metadata updated — with before/after diff and payload
- DOI submitted for approval
- DOI review completed — approved or rejected (with notes, validator snapshot, acknowledged warnings)
- DOI published — with DataCite response
- Draft DOI deleted
- DataCite API failure — action attempted, error and payload recorded

Retention (AU-11): account events are kept for five years, for account reviews and investigations of who had access when. DOI events are never deleted by age, because they are the chain of accountability for DOIs, which are permanent. `activitylog:clean` runs weekly from the schedule in `routes/console.php`, and it only ever deletes from the logs listed in `activitylog.expiring_logs`, whatever it is asked to clean. Confirm both periods against the department's records retention and disposition schedule.

### 7.3 DataCite Activity Log

DataCite maintains its own activity log (`GET /dois/{id}/activities`) via the SDK. This complements the DOI Forge audit trail — between the two, departments have comprehensive coverage of both internal governance actions and confirmed DataCite state changes.

---

## 8. Notifications

Email notifications via Laravel Mail / queued jobs:

| Trigger                                        | Recipients                      |
| ---------------------------------------------- | ------------------------------- |
| Submission sent for approval                   | All approvers on the repository |
| Submission approved                            | The DOI's Requesters            |
| Submission rejected (with notes)               | The DOI's Requesters            |
| DataCite API failure (after retries exhausted) | Admin                           |

---

## 9. Queue & Error Handling

Laravel Horizon with Redis manages all background jobs.

DataCite API calls are dispatched as queued jobs with retries. If DataCite is temporarily unavailable:

- The job retries with exponential backoff
- No state is recorded until the API call succeeds
- After retries are exhausted, a failure is logged and Administrators are notified

The Horizon dashboard is available to Administrators only, behind a Gate check.

---

## 10. Landing Page Monitoring

DOI Forge continuously monitors the landing page URLs of all published DOIs. A broken landing page undermines the core promise of a persistent identifier — a DOI that resolves to a 404 is no longer FAIR-compliant.

### 10.1 Scheduled Checks

A scheduled job runs daily against all published DOIs, checking that the target URL returns a 2xx response:

```php
// routes/console.php
Schedule::command('dois:monitor-urls')->daily()->at('04:00');
```

The job updates `url_resolves`, `url_resolves_checked_at`, and `url_resolves_error` on each record. If a URL fails the check a notification is sent to the repository's Approvers.

### 10.2 Failure Escalation

A single failure is treated as transient — network blips happen. The job tracks consecutive failures:

```
1 failure  → log only
2 failures → notify the repository's Approvers
3+ failures → notify Administrators, flag DOI in UI as requiring attention
```

The DOI remains `published` — its DataCite state is not changed — but it is flagged in the UI so the responsible team can investigate and update the URL if needed.

### 10.3 Manual Trigger

An Approver on the repository can trigger a URL check on demand from the DOI detail view, useful after a server migration or URL update.

---

## 11. Authentication

Entra ID is the only sign-in, and DOI Forge has no local passwords (ADR-0014). There is no registration, password reset, email verification, password confirmation or two-factor authentication in DOI Forge: Entra handles MFA and conditional access. No re-authentication is required before approving in v1.

### 11.1 Production — Microsoft Entra ID

Laravel Socialite with the `socialiteproviders/microsoft` provider handles sign-in, limited to the institution's tenant. The provider validates the ID token (signature, issuer, audience and expiry), and DOI Forge reads the tenant from its `tid` claim, so the configured tenant ID must be the tenant GUID, not a domain. Who may sign in is decided in Entra (user assignment on the app registration). DOI Forge also checks the tenant, refuses Entra guest accounts unless a setting allows them, and refuses deactivated users. Every refusal shows the same generic message ("You can't sign in to DOI Forge. Contact support."); the actual reason is recorded only in the sign-in log.

- **Identity.** A user is identified by `auth_provider` + `auth_provider_id` (for Entra, the object ID), never by email. An email change on the same object ID overwrites the stored email, which keeps the letter case Entra sends. A sign-in whose email already belongs, in any letter case, to a user with a different object ID is refused, and support resolves it: emails are never matched, merged or moved between users.
- **Fields kept.** Object ID, given name, surname and email, overwritten from Entra at every sign-in. No Entra access or refresh tokens are stored. The locale is set once, on creation: the provider's preferred language if DOI Forge supports it, otherwise the browser's `Accept-Language`, otherwise the app default. After that the user changes it themselves.
- **First sign-in.** Creates the user if they were not already added from the directory, and gives them `submitter` on every repository, active or not (ADR-0011).
- **Errors.** An `error` returned by Entra, a failed token exchange or Graph call, an ID token that fails validation, or an expired OAuth state (back button, stale tab) returns the user to the sign-in page with a message and is logged.
- **Deactivated users.** They cannot sign in even if Entra lets them through, and deactivation ends their open sessions.
- **Provider seam.** Only Entra is supported in v1. Claim mapping and directory search sit behind one adapter per provider.

### 11.2 Directory Search

Administrators (granting roles) and requesters (adding a requester to a DOI record) can find people who have never signed in. A small Saloon connector calls Microsoft Graph with client credentials on the same app registration, which needs the `User.Read.All` application permission with tenant admin consent. It searches by name or email with `$search`, escapes the input and hard-codes no email domain. Picking a person creates their user immediately with their object ID, name and email: there is no invitation record or pending state. Being added or granted a role sends no notification: the administrator tells them. Being added as a requester to a DOI record does send one, to new and existing users alike.

### 11.3 Local Development and Tests

- **Development seeder.** Creates a fixed set of users with stable fake object IDs covering each role on each repository, a user holding two roles, an administrator, a deactivated user and a user who has never signed in.
- **Sign in as.** In `local` and `testing` only, the sign-in page lists these users and signs in as one with a single click, and the user menu offers "Switch to…". The routes are not registered in any other environment, and a test asserts they return 404 in production.
- **Real Entra locally.** Optional: setting the Azure variables to a development app registration makes the Microsoft button work locally.
- **Directory search.** Uses a fake directory backed by seeded people, unless the Azure variables connect local development to a development app registration; then it searches that tenant through Graph. Tests always use the fake.
- **Feature tests.** Use factories and `actingAs`. The Entra callback is tested by faking Socialite's `microsoft` driver, and Graph through Saloon's `MockClient`.
- **Browser tests.** Sign in through the "sign in as" route.

### 11.4 Settings Pages

- **Profile.** Shows name and email read-only, because Entra owns them, and keeps language editable.
- **Appearance.** Unchanged.
- **Account security.** Replaces the starter kit's Security page; there are no passwords or 2FA to manage. It lists the user's sign-in history and their current access (Administrator, and their roles on each repository).

### 11.5 Sign-in Log and Session End

These implement the ITSG-33 controls DOI Forge is assessed against (AC-07, AC-09, AC-12, AU-02, AU-03, AU-12, IA-06, IA-08, SC-23).

- **Sign-in log.** DOI Forge's own table records every sign-in it handles: successful, refused (wrong tenant, guest account, deactivated user, email held by another user, Entra error, expired OAuth state) and sign-out. Each record holds the user and provider ID (when known), time, IP, user agent, outcome and reason. A user's own history on Account security shows the outcome but not the reason. Administrators see the reason on the user's page in the Administration section, which also lists the changes made to the user's account and their Entra object ID, so support can resolve a refused sign-in. Failed password attempts happen inside Entra, so they are not seen by DOI Forge; the evidence points to Entra's sign-in logs and lockout policy for those (AC-07).
- **Previous sign-in notice.** After signing in, the user sees when they last signed in, with a link to their sign-in history (AC-09).
- **Session.** A new session ID is issued at sign-in, and the session is invalidated at sign-out (SC-23). The session lifetime is 120 minutes. After 30 minutes idle the user is warned and can stay signed in; 2 minutes later they are signed out. Both durations are configurable.
- **Sign-out.** Ends the DOI Forge session only, not the user's Entra session, and shows a page confirming the session ended, saying so specifically after an idle sign-out (AC-12).
- **Account events.** Granting or removing Administrator, deactivating or reactivating a user, and adding a user from the directory are recorded in the Spatie activity log with who did it (AU-12).
- **Administration section.** A section of the Inertia app, gated to administrators, not a separate panel. An administrator can neither remove their own Administrator access nor deactivate themselves, and DOI Forge refuses to leave itself without an active administrator. Horizon, and Pulse or Telescope if added, sit behind the same gate and are linked from the section.
- **Account review.** Administrators get a user list for the six-month account review (AC-02): name, email, Administrator or not, deactivated or not, last sign-in, and when and by whom the user was added. The list shows only roles that differ from the default (Editor or Approver held, Submitter removed), so unusual access stands out, and can be filtered to users who hold Editor or Approver. The CSV export is complete: one row per user and one column per repository, listing every role the user holds there.
- **Separation of duties.** Administrator does not include approving: an Administrator approves only where they hold the Approver role. They may grant that role to themselves, which is logged like any other grant. Self-approval stays allowed under ADR-0011; the AC-05 evidence is that every approval names its Approver in the accountability chain.

The authenticated user is shared to the frontend as a `UserData` class with generated TypeScript (ADR-0009), exposing only what pages need.

---

## 12. Internationalisation

The application is fully bilingual (English and French) using Laravel's built-in localisation. All user-facing strings are in language files. Language toggle is available in the UI.

Certain metadata fields (titles, descriptions) require bilingual input when the profile specifies `"bilingual": true`. Profile validation enforces this before DTO construction.

---

## 13. Code Quality

| Tool                             | Purpose                                                                   |
| -------------------------------- | ------------------------------------------------------------------------- |
| Larastan (PHPStan level 5)       | Static analysis, PHP type safety                                          |
| Rector                           | Automated refactoring, PHP version upgrades                               |
| Laravel Pint                     | PHP code style (PSR-12)                                                   |
| @antfu/eslint-config             | Frontend linting, formatting, and code style (replaces Prettier + ESLint) |
| TypeScript strict mode + vue-tsc | Frontend type safety                                                      |
| Wayfinder                        | Auto-generated TypeScript route/action functions                          |
| Spatie Laravel Data              | Typed Data objects, colocated validation, auto-generated TypeScript       |
| Pest PHP                         | Testing — unit, feature, integration                                      |

All pull requests must pass static analysis and the full test suite via GitHub Actions before merge.

---

## 14. Testing Strategy

### 14.1 Philosophy

The SDK packages (`datacite-php-sdk`, `sierra-php-sdk`) own their own test suites — DOI Forge does not retest SDK behaviour. DOI Forge tests focus on:

- Does the right SDK call get made with the right payload?
- Does DOI Forge handle success and failure responses correctly?
- Do state machine transitions happen correctly after API calls?
- Do policies and permissions enforce correctly?

### 14.2 Test Layers

**Unit tests** — domain logic in isolation. Profile defaults, state machine transitions, `DoiRecordState` enum behaviour, Spatie Data object construction from `form_data`. No database, no HTTP, very fast.

**Feature tests** — full HTTP tests through Laravel's test client. Session auth for web routes, Sanctum token auth for API endpoints. DataCite and Sierra API calls are intercepted via mocked service interfaces. These form the bulk of the test suite.

**Integration tests** — a small suite tagged `integration` that runs against the real DataCite test account. Used for recording fixtures and for periodic smoke testing. Never run in standard CI.

### 14.3 DataCite API Testing with Saloon Fixtures

Saloon is a dependency of the SDKs. DOI Forge adds it as a dev dependency to access `MockClient` and fixture recording directly:

```bash
composer require saloonphp/saloon --dev
```

The `DataCiteService` is the boundary between DOI Forge and the SDK (see §3.5). Tests mock at this boundary for most cases:

```php
// Fast — no Saloon, no fixtures needed
$this->mock(DataCiteService::class, function ($mock) {
    $mock->shouldReceive('for')->andReturnSelf();
    $mock->shouldReceive('createDraft')
         ->once()
         ->with(Mockery::type(DoiData::class))
         ->andReturn(DataCiteFixtures::createdDoi());
});
```

For tests that need to verify the full request/response cycle through the SDK, Saloon's `MockClient` is used with recorded fixtures:

```php
it('creates a draft doi via the sdk', function () {
    $mock = new MockClient([
        CreateDOI::class => MockResponse::fixture('datacite/dois/draft-created'),
    ]);

    app(DataCite::class)->withMockClient($mock);

    $result = app(DataCiteService::class)->createDraft(
        CreateDOIInput::fromArray($this->validFormData())
    );

    expect($result->doi)->not->toBeNull();
    expect($result->attributes->state)->toBe('draft');
});
```

### 14.4 Fixture Recording

Fixtures are recorded once against the DataCite test account and committed to the repository. Subsequent runs replay from files — no network required.

```
tests/
  Fixtures/
    datacite/
      dois/
        draft-created.json     ← recorded from test account
        published.json
        metadata-updated.json
        draft-deleted.json
      GetDOI/
        existing-doi.json
    sierra/
      bibs/
        search-by-doi.json
        not-found.json
```

Fixtures are recorded by running the integration test group against the test account:

```bash
# Requires DATACITE_TEST_* credentials in .env.testing
php artisan test --group=record-fixtures
```

Re-recording is intentional — deleting a fixture and re-running against the test account updates it. If DataCite changes their response format the fixture goes stale and tests fail, which is the correct behaviour.

Test account credentials live in `.env.testing` only and are never committed or used in standard CI.

### 14.5 Test Helpers

`tests/Support/` provides shared helpers:

```
tests/
  Support/
    DataCiteFixtures.php     ← typed fixture accessors (DOIData instances)
    SierraFixtures.php       ← typed fixture accessors (BibObject instances)
    RepositoryFactory.php    ← creates repository + credentials in one call
    DoiRecordFactory.php     ← creates DOI records in specific states
    ProfileHelpers.php       ← returns profile instances for test scenarios
  Fixtures/
    datacite/
    sierra/
```

`DataCiteFixtures` returns typed DTO instances, not raw arrays — so tests get IDE autocomplete and type safety:

```php
final class DataCiteFixtures
{
    public static function createdDoi(): DOIData
    {
        return (new GetDOI('10.1234/test'))
            ->createDtoFromResponse(
                MockResponse::fixture('datacite/dois/draft-created')
                    ->toResponse()
            );
    }
}
```

### 14.6 What We Do Not Test

- SDK serialization and HTTP behaviour — covered by SDK test suites
- DataCite API contract — covered by fixture recording against test account
- Saloon internals — not our responsibility

### 14.7 CI Pipeline

Standard CI (on every PR):

1. Larastan static analysis
2. Rector dry-run
3. `eslint .` (antfu config — linting + formatting)
4. `vue-tsc --noEmit`
5. Pest unit + feature tests (fixtures only, no network)

Integration CI (nightly, separate workflow):

1. Pest integration tests against DataCite test account
2. Alerts on failure — indicates API contract drift

---

## 15. Deployment

### 15.1 Server Requirements

DOI Forge deploys to a standard Linux VM — no containers required. A sysadmin familiar with any PHP application will be comfortable with this stack.

The system is designed with Authority to Operate (ATO) and security audit requirements in mind: all credentials are encrypted at rest, authentication is delegated to an enterprise identity provider (Entra ID), all actions are logged with attribution, and no sensitive values are ever stored in the event log or transmitted to the frontend.

```
VM (Ubuntu 24.04 LTS)
  ├── Nginx
  ├── PHP 8.4-FPM
  ├── PostgreSQL 18
  ├── Redis (Horizon + cache)
  └── Supervisor (manages Horizon worker)
```

A provisioning shell script and example Nginx/Supervisor configs are provided in `deployment/`. An Ansible playbook is provided for departments that prefer infrastructure-as-code.

### 15.2 Configuration

All department-specific configuration via `.env`:

```env
APP_NAME="DOI Forge"  # customise per institution
APP_LOCALE=en
AZURE_CLIENT_ID=
AZURE_CLIENT_SECRET=      # also used for Graph directory search (User.Read.All, admin consent)
AZURE_TENANT_ID=
AZURE_REDIRECT_URI=
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=doi_forge
DB_USERNAME=doi_forge
DB_PASSWORD=
REDIS_HOST=127.0.0.1
BACKUP_PASSWORD=
BACKUP_NOTIFICATION_EMAIL=
```

### 15.3 Backups

Backups are handled by Spatie Laravel Backup. The database and application storage are backed up daily, encrypted with AES-256, and shipped to a configured destination disk — S3-compatible object storage, SFTP, or local disk depending on what the department has available.

```php
// Scheduled in routes/console.php
Schedule::command('backup:run')->daily()->at('02:00');
Schedule::command('backup:clean')->daily()->at('01:00');
Schedule::command('backup:monitor')->daily()->at('03:00');
```

Notifications on backup success or failure are sent via email. Backup health is monitored and alerts if a backup has not run within the expected window.

### 15.4 CI/CD

GitHub Actions with a self-hosted runner on the same on-prem VM. Pipeline:

1. Larastan static analysis
2. Rector dry-run (no unreviewed changes)
3. Wayfinder generation (`wayfinder:generate`) + TypeScript type check (`vue-tsc --noEmit`)
4. Pest test suite
5. Deploy:

   ```bash
   composer install --no-dev --optimize-autoloader
   pnpm ci && pnpm run build
   php artisan wayfinder:generate
   php artisan migrate --force
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   sudo supervisorctl restart horizon
   sudo service php8.4-fpm reload
   ```

---

## 16. Repository Integrations

DOI Forge supports optional integrations per repository that connect to external metadata sources. Integrations fall into two categories based on how they interact with DOIs:

- **Batch integrations** run on a schedule against published DOIs and compare metadata with an external source. Sierra is the first implementation. **Superseded in part by ADR-0013:** the library catalogue is an Authoritative Source for named fields (keywords) and applies them directly in DataCite, audited, without conflicts or review. The conflict model below (§16.2 `integration_sync_conflicts`, §16.3, §16.5) needs rewriting to match.
- **Lookup integrations** are triggered during form editing or submission, enriching a single record by querying an external service. ORCID verification and ROR org lookup are future examples.

Both categories share the same `repository_integrations` table for credentials and configuration. The distinction is in the PHP interface and when they run.

Landing page URL monitoring (§10) is **not** an integration — it is a core DOI Forge responsibility that runs on every deployment without credentials or configuration. It is a health check, not a metadata source.

### 16.1 Design

Integration _types_ are PHP handler classes (global). Integration _instances_ are database records (per repository). The handler knows how to connect and operate — the record holds the credentials and config.

A repository can have multiple integrations of different types (Sierra + ORCID). Each integration type can only be attached once per repository — enforced by a unique constraint on `(repository_id, type)`.

```
app/
  Integrations/
    BatchIntegrationInterface.php
    LookupIntegrationInterface.php
    LookupResult.php
    Sierra/
      SierraIntegration.php          ← implements BatchIntegrationInterface
    Orcid/
      OrcidLookupIntegration.php     ← future, implements LookupIntegrationInterface
    Ror/
      RorLookupIntegration.php       ← future, implements LookupIntegrationInterface
```

**Batch integrations** iterate published DOIs, compare with an external source, and produce conflict records:

```php
interface BatchIntegrationInterface
{
    public function type(): string;

    /** Run the full sync cycle: iterate DOIs, compare, produce conflicts. */
    public function sync(RepositoryIntegration $integration): void;
}
```

Comparison logic is internal to each batch integration — how a Sierra bib record maps to DataCite fields is Sierra-specific knowledge that doesn't belong on a shared interface.

**Lookup integrations** query an external service for a single identifier and return typed enrichment data. They are called from the form editor or at submission time — not on a schedule:

```php
interface LookupIntegrationInterface
{
    public function type(): string;

    /** Look up a single identifier and return enrichment data. */
    public function lookup(RepositoryIntegration $integration, string $identifier): LookupResult;
}
```

```php
final class LookupResult
{
    public function __construct(
        public readonly bool $found,
        public readonly ?array $data,      // enrichment data to offer the editor
        public readonly ?string $error,    // human-readable if lookup failed
    ) {}
}
```

Lookup results are **offered** to the editor, not applied automatically. The editor sees "ORCID 0000-0002-1234-5678 resolves to Jane Smith, University of Ottawa" and chooses whether to accept the enrichment. This keeps the human in the loop for published metadata.

### 16.2 Schema

**`repository_integrations`** — one record per integration instance:

```php
$table->id();
$table->foreignId('repository_id')->constrained()->cascadeOnDelete();
$table->string('type');               // 'sierra' | 'orcid' | 'ror' | ...
$table->boolean('enabled')->default(false);
$table->string('schedule')->nullable(); // cron expression, null = manual only (batch integrations only)
$table->json('credentials');          // encrypted, shape varies by type
$table->json('config')->nullable();   // type-specific settings
$table->timestamp('last_synced_at')->nullable(); // batch integrations only
$table->timestamps();

$table->unique(['repository_id', 'type']); // one instance per type per repository
```

**`integration_sync_conflicts`** — pending conflicts from batch integrations awaiting human resolution:

```php
$table->id();
$table->foreignId('doi_record_id')->constrained('doi_records');
$table->foreignId('integration_id')
      ->constrained('repository_integrations')
      ->cascadeOnDelete();
$table->string('external_id');        // Sierra bib ID, etc.
$table->json('external_data');        // what the external source has
$table->json('local_data');           // what DOI Forge / DataCite has
$table->json('diff');                 // computed field-level diff
$table->string('status')->default('pending');
// pending | accepted_external | accepted_local | ignored
$table->foreignId('resolved_by')
      ->nullable()
      ->constrained('users')
      ->nullOnDelete();
$table->timestamp('resolved_at')->nullable();
$table->timestamps();

$table->unique(['doi_record_id', 'integration_id'], 'unique_pending_conflict')
      ->where('status', 'pending'); // only one pending conflict per DOI per integration
```

### 16.3 Sierra Integration (Batch)

The Sierra integration uses `vincentauger/sierra-php-sdk` to search the library catalogue by DOI URL. It runs only on repositories where it is enabled and only against `published` DOIs — drafts are never synced.

```php
final class SierraIntegration implements BatchIntegrationInterface
{
    public function type(): string { return 'sierra'; }

    public function sync(RepositoryIntegration $integration): void
    {
        $sierra = new Sierra(
            baseUrl: $integration->credentials['base_url'],
            clientKey: $integration->credentials['client_key'],
            clientSecret: $integration->credentials['client_secret'],
        );

        DoiRecord::where('repository_id', $integration->repository_id)
            ->where('state', DoiRecordState::Published)
            ->chunkById(100, function ($dois) use ($sierra, $integration) {
                $dois->each(function (DoiRecord $doi) use ($sierra, $integration) {
                    $results = $sierra->send(
                        new GetSearchBib('https://doi.org/' . $doi->doi)
                    );

                    if ($results->count === 0) {
                        return; // not catalogued in Sierra yet
                    }

                    $diff = $this->compare($doi, $results->entries[0]);

                    if (! empty($diff)) {
                        IntegrationSyncConflict::updateOrCreate(
                            [
                                'doi_record_id'         => $doi->id,
                                'integration_id' => $integration->id,
                                'status'         => 'pending',
                            ],
                            [
                                'external_id'   => $results->entries[0]->id,
                                'external_data' => $results->entries[0]->toArray(),
                                'local_data'    => $doi->form_data,
                                'diff'          => $diff,
                            ],
                        );
                    }
                });
            });

        $integration->update(['last_synced_at' => now()]);
    }

    /** Compare a DOI's form_data with a Sierra bib record and return field-level diffs. */
    private function compare(DoiRecord $doi, BibObject $bib): array
    {
        // Sierra-specific field mapping and comparison logic
        // Returns an array of field-level diffs, empty if metadata matches
    }
}
```

### 16.4 Lookup Integration Example (Future)

```php
final class OrcidLookupIntegration implements LookupIntegrationInterface
{
    public function type(): string { return 'orcid'; }

    public function lookup(RepositoryIntegration $integration, string $orcid): LookupResult
    {
        // Query ORCID public API, return name + affiliation for the editor to review
    }
}
```

Lookup integrations are called from the form editor via an Inertia action. The frontend sends the identifier (e.g. an ORCID), the backend resolves which `LookupIntegrationInterface` to use based on the repository's enabled integrations, and the result is returned as typed props. The editor decides whether to accept the enrichment.

### 16.5 Conflict Resolution (Batch Integrations)

Conflicts are surfaced in the DOI Forge UI as a per-repository inbox. A user with appropriate permissions reviews each conflict and chooses:

- **Accept external** — update `form_data` with the external source's values, queue a DataCite metadata update
- **Accept local** — keep current values, mark conflict ignored
- **Ignore** — dismiss without resolution

All resolutions are recorded in the activity log with full attribution.

> **Superseded by ADR-0013 for the library catalogue:** its named fields (keywords) are applied automatically, audited, because the library is trusted as authoritative for them. Any other field, or any new batch integration, still needs a decision before it may skip review.

Conflicts are deduplicated on `(doi_record_id, integration_id)` — only one pending conflict can exist per DOI per integration. If a sync run detects a diff for a DOI that already has an unresolved conflict, the existing conflict is updated with the latest external data rather than creating a duplicate.

### 16.6 Scheduling (Batch Integrations)

The sync dispatcher runs hourly and checks each enabled batch integration against its cron schedule:

```php
// routes/console.php
Schedule::call(function () {
    RepositoryIntegration::where('enabled', true)
        ->whereNotNull('schedule')
        ->each(function ($integration) {
            if (CronExpression::isDue($integration->schedule)) {
                IntegrationSyncJob::dispatch($integration);
            }
        });
})->hourly();
```

Only batch integrations use scheduling. Lookup integrations are triggered on demand from the form editor. Batch integrations without a schedule can be triggered manually from the repository's page in the Administration section.

---

## 17. DOI Import & Onboarding

When an institution adopts DOI Forge, existing DOIs under their DataCite prefix need to be brought under governance. This is a one-time onboarding step — after import, DOI Forge is the single gateway to the repository and all new DOIs flow through the standard workflow.

### 17.1 Import Model

The architecture supports import naturally because `form_data` is pure DataCite JSON ([ADR-0010](adr/0010-form-data-is-pure-datacite-json.md)) and the `DataCiteService` (§3.5) handles conversion in both directions. The service fetches a DOI from DataCite, returns a `DoiData` instance, and its `toArray()` output maps directly to `form_data`.

```php
$datacite = app(DataCiteService::class)->for($repository);
$data = $datacite->getDoi('10.1234/existing-doi');

$doi = DoiRecord::create([
    'repository_id' => $repository->id,
    'form_data'     => $data->toArray(),
    'doi'           => '10.1234/existing-doi',
    'state'         => DoiRecordState::Published, // mapped from DataCite state
    'requester_id'  => $importingAdmin->id,
    'published_at'  => now(), // or preserved from DataCite registered date
]);

activity()
    ->on($doi)
    ->withProperties(['source' => 'datacite_import'])
    ->log('doi.imported');
```

### 17.2 State Mapping on Import

| DataCite state | DOI Forge state | Notes                                                                                |
| -------------- | --------------- | ------------------------------------------------------------------------------------ |
| `findable`     | `published`     | Already public, `published_at` set from DataCite `registered` date                   |
| `draft`        | `draft`         | Exists but not published, can be edited and submitted normally                       |
| `registered`   | `published`     | Metadata-only (not indexed), treated as published since it was intentionally created |

### 17.3 Import Commands

**Bulk import** — for initial onboarding:

```bash
php artisan dois:import {repository} --all
```

Fetches all DOIs under the repository's prefix from DataCite via the SDK's list endpoint. For each DOI not already in DOI Forge (checked by `doi` column uniqueness), creates a local record. Skipped DOIs are logged. Progress is reported to the console.

**Single DOI import** — for ad-hoc cases:

```bash
php artisan dois:import {repository} --doi=10.1234/specific
```

Also available as an admin UI action on the repository page ("Import from DataCite").

### 17.4 What Import Does Not Do

- **Validators do not run at import time.** Imported DOIs are already published — blocking import because they don't meet the current standard defeats the purpose. Validators run when someone _edits_ an imported DOI and resubmits for approval. This naturally brings legacy records up to standard over time.
- **No profile is assigned.** Imported DOIs were not created through a profile workflow. The activity log records `doi.imported` as the provenance.
- **No review record is created.** The DOI was approved (or published directly) in the previous system. That history lives in DataCite's own activity log, not in DOI Forge.
- **URL monitoring starts immediately.** Imported published DOIs are included in the daily URL monitoring schedule.

### 17.5 Governance After Import

After the bulk import, the institution's previous system (e.g. OSP) must stop creating DOIs directly against DataCite. From this point forward:

- The OSP uses the DOI Forge API (`POST /api/v1/repositories/{repository}/doi-records/draft`) with `external_reference` for traceability
- All new DOIs go through DOI Forge's approval workflow before publication
- DOI Forge is the single gateway to the repository — this is the governance contract

Running two systems against the same DataCite repository undermines the entire value proposition of DOI Forge. The import is a cutover, not a bridge.

---

## 18. Extension Packages

Profiles are database records managed via the admin UI — no code changes required (see §4.2). Validators are PHP classes in `app/Validators/` registered via the `validators` database table through a seeder (see §4.3.1).

Adding a new metadata standard is: create the PHP class implementing `ValidatorInterface`, add a row to `ValidatorSeeder`, run the seeder. The class is reviewed via PR, type-checked by Larastan, and version-controlled. The seeder provides stable IDs that survive renames and enable versioning.

This pattern provides a clear path to Composer packages if a second institution adopts DOI Forge — a package would ship its own validator classes and a seeder, with the service provider running a boot-time integrity check to ensure all referenced classes exist. That step is deferred until there is real demand for it.

---

## 19. Open Source Considerations

DOI Forge is designed to be adopted by any institution with minimal effort. Principles:

- **Opinionated but configurable** — sensible defaults, institution-specific values in config
- **Extension-ready** — profiles are database records (standard DataCite JSON), validators are PHP classes registered via a database seeder with stable IDs, with a clear path to Composer packages if other institutions adopt the application (see §18)
- **Standard PHP deployment** — deploys to any Ubuntu VM with Nginx + PHP 8.4-FPM + Redis. Provisioning script included. No containers required
- **English and French** — fully bilingual out of the box, no rework needed

A `CONTRIBUTING.md` and a seed command for example profiles will be provided. A `docs/` folder ships with the repository containing the system design document, user onboarding guide, and API reference.

---

## 20. Out of Scope (v1)

- Full DataCite API pass-through proxy
- DOI local sync / mirror
- Visual profile builder (profiles are JSON records in v1 — created via admin UI or by pasting DataCite JSON directly)
- Multi-factor approval (single approver per submission in v1)
- DOI versioning / tombstoning workflows
- ORCID integration for creator identity
- OSP (Open Science Portal) integration handler — architecture supports it via `repository_integrations` but not built in v1
- CSAS publication profiles — will be added as additional profile classes post-MVP
- Metadata completeness scoring / dashboard — natural follow-on from validator architecture, deferred to v2
- RAiD (Research Activity Identifier) registries and IGSN catalogues — DataCite repositories of these types are refused when added; RAiD uses its own metadata schema, so governing project identifiers would need a separate model

---

## 21. Open Questions

- Which GC subject vocabulary should be the default for `gccore` — the Government of Canada Core Subject Thesaurus?
- Should the Horizon dashboard be exposed publicly (admin-gated) or only on an internal network interface?

---

_Document maintained in the DOI Forge repository under `/docs/design.md`_

---

## 22. Database Schema

```mermaid
erDiagram
  users {
    int id PK
    string first_name
    string last_name
    string email
    string auth_provider
    string auth_provider_id
    string locale
    bool active
    timestamp last_signed_in_at
  }
  repositories {
    int id PK
    string name
    string slug
    bool active
    string datacite_prefix
    string datacite_repository_id
    string datacite_password
    int validator_id FK
  }
  validators {
    int id PK
    string slug
    string class
    string name_en
    string name_fr
    string description_en
    string description_fr
  }
  profiles {
    int id PK
    int repository_id FK
    string name_en
    string name_fr
    json data
    bool active
    timestamp deleted_at
  }
  doi_records {
    int id PK
    int repository_id FK
    int requester_id FK
    string doi
    string state
    json form_data
    string external_reference
    timestamp published_at
    bool url_resolves
    timestamp url_resolves_checked_at
    string url_resolves_error
    timestamp last_autosaved_at
    timestamp deleted_at
  }
  doi_record_reviews {
    int id PK
    int doi_record_id FK
    int submitted_by FK
    int user_id FK
    string role
    string decision
    text notes
    json validator_results
    json acknowledged_warnings
    timestamp completed_at
  }
  repository_integrations {
    int id PK
    int repository_id FK
    string type
    bool enabled
    string schedule
    json credentials
    json config
    timestamp last_synced_at
  }
  integration_sync_conflicts {
    int id PK
    int doi_record_id FK
    int integration_id FK
    int resolved_by FK
    string external_id
    json external_data
    json local_data
    json diff
    string status
    timestamp resolved_at
  }
  activity_log {
    int id PK
    string log_name
    string description
    string subject_type
    int subject_id
    string causer_type
    int causer_id
    json properties
  }
  personal_access_tokens {
    int id PK
    string tokenable_type
    int tokenable_id
    string name
    string token
    json abilities
    timestamp last_used_at
  }
  roles {
    int id PK
    string name
    string guard_name
    int repository_id FK
  }
  model_has_roles {
    int role_id FK
    string model_type
    int model_id
    int repository_id FK
  }
  validators ||--o{ repositories : "enforces"
  repositories ||--o{ profiles : "has"
  repositories ||--o{ doi_records : "has"
  repositories ||--o{ repository_integrations : "has"
  doi_records ||--o{ doi_record_reviews : "reviewed-by"
  users ||--o{ doi_record_reviews : "reviews"
  users ||--o{ doi_records : "requests"
  users ||--o{ model_has_roles : "assigned"
  roles ||--o{ model_has_roles : "defines"
  repository_integrations ||--o{ integration_sync_conflicts : "produces"
  doi_records ||--o{ integration_sync_conflicts : "flagged-in"
```

---

## 23. Design Decisions & Rationale

Key design decisions, and why they were made, are recorded as Architecture Decision Records in [`docs/adr/`](adr/), so future contributors don't relitigate settled questions. Add new decisions there, not here.

- [ADR-0001](adr/0001-datacite-is-the-system-of-record.md): DataCite is the system of record; DOI Forge does not mirror DOIs
- [ADR-0002](adr/0002-no-retroactive-author-sync.md): No retroactive author sync
- [ADR-0003](adr/0003-one-validator-per-repository.md): One validator per repository, not per profile or per DOI
- [ADR-0004](adr/0004-three-validation-severity-levels.md): Three validation severity levels (error, warning, info)
- [ADR-0005](adr/0005-validators-registered-by-seeder.md): Validators registered by a database seeder, not auto-discovered
- [ADR-0006](adr/0006-postgresql-over-sqlite.md): PostgreSQL over SQLite
- [ADR-0007](adr/0007-no-event-sourcing.md): No event sourcing
- [ADR-0008](adr/0008-profiles-as-data.md): Metadata profiles are data, not code
- [ADR-0009](adr/0009-spatie-data-and-wayfinder-stable.md): Spatie Laravel Data and Wayfinder 0.1.x for type safety
- [ADR-0010](adr/0010-form-data-is-pure-datacite-json.md): `form_data` holds pure DataCite JSON
