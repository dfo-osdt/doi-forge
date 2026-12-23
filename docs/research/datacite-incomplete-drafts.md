# What DataCite and our SDK accept for an incomplete draft

Research for [#47](https://github.com/dfo-osdt/doi-forge/issues/47), December 2026. No request was sent to DataCite's API.

Each claim carries one of these marks:

- **[Documented]**: DataCite's support site or schema documentation says so.
- **[Source]**: inferred from reading DataCite's code or tests. Production may run a different version, and code can change without notice.
- **[Local]**: read in our own code. "Probed" means it was also run against fake responses.
- **[Unconfirmed]**: needs a live test; see [Open items](#open-items).

Versions read: `datacite/lupo` (DataCite's REST API) at `35656cd`, `datacite/bracco` (Fabrica) at `f3a76a2`, `bolognese` 2.7.0 (DataCite's metadata library), and `vincentauger/datacite-php-sdk` v1.5.0. The installed SDK and the checkout are the same commit (`b8090b7`), and their `src` folders are identical.

## Short answers

1. **Least metadata.** A draft needs only a Prefix (DataCite picks the suffix) or a full DOI. A draft update can carry a single field. To register or publish, DataCite needs the Mandatory Properties and a URL, either already stored or in the same request.
2. **The SDK.** `UpdateDOIInput` allows partial data. `CreateDOIInput` does not: it insists on six fields DataCite treats as optional for a draft. The SDK also **cannot read** an incomplete draft back: it throws even though DataCite saved the draft.
3. **Updates.** Left out means kept. An empty list clears. Null also clears most fields, but apparently not `publisher`. The SDK never sends null.
4. **What we drop.** `DoiData` drops the DOI and the DataCite State, among others. A plain read-then-update can erase affiliation and publisher identifiers. `DataCiteService` also hides DataCite's error responses.
5. **Repeated creates.** With only a Prefix, a repeat can leave an orphan draft. Choosing the full DOI ourselves, and saving it before the call, prevents a second draft.
6. **Retries.** Retry 429, 5xx and connection failures with growing delays. Don't retry other 4xx errors. A create that names only a Prefix is not safe to retry after a timeout or a 5xx.

The most important consequence: **as the code stands, reserving a DOI for an incomplete DOI Record cannot work, even if `CreateDOIInput` were relaxed.** The response would fail to parse, DOI Forge would lose the new DOI, and the draft would be orphaned.

## 1. What DataCite requires

### Create a draft

- "Draft records require only the identifier number in order to be created or saved." **[Documented]** ([DOI States](https://support.datacite.org/docs/doi-states))
- The Mandatory Properties and URL "may be included, but are not required or validated". Leave out `event`. **[Documented]** ([Create DOIs](https://support.datacite.org/docs/api-create-dois#create-an-identifier-in-draft-state))
- Send `prefix` without `doi` for a generated suffix, or `doi` with the full name, in which case `prefix` is not needed. **[Documented]** (same page)
- DataCite's own test creates a draft from `doi` alone and expects 201. **[Source]** ([post_spec.rb#L1482-L1504](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/spec/requests/datacite_dois/post_spec.rb#L1482-L1504))

The smallest payload:

```json
{ "data": { "type": "dois", "attributes": { "prefix": "10.1234" } } }
```

### Update a draft

"You can either send a complete metadata record, or just the fields that you wish to update." **[Documented]** ([Update DOIs](https://support.datacite.org/docs/updating-metadata-with-the-rest-api#updating-metadata))

### Some checks do apply to drafts

"Not validated" is not quite true. These rules have no draft exemption in the code, so breaking one should return 422. **[Source]** ([doi.rb#L190-L223](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L190-L223), [doi.rb#L2338-L2435](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L2338-L2435))

- A URL, if present, must start with `http://`, `https://` or `ftp://` and contain no spaces.
- A new DOI may only use certain characters in its suffix.
- A language, if present, must look like a language code.
- List entries must be objects, not plain strings.
- A contributor must have a supported `contributorType`, at least on update.
- A right's text is limited to 2,000 characters.
- An alternate identifier can't be of type `DOI`.

An autosave that sends a half-typed URL to DataCite would therefore be refused. Missing Mandatory Properties, and creators without names, should pass while the DOI is a draft.

### Register or publish

- `register` moves a draft to registered. `publish` moves a draft or registered DOI to findable. `hide` moves findable to registered. **[Documented]** ([Changing the DOI State](https://support.datacite.org/docs/updating-metadata-with-the-rest-api#changing-the-doi-state))
- The minimum for a findable DOI is Creator, Title, Publisher, PublicationYear and `resourceTypeGeneral`, plus the `url`. **[Documented]** ([Create DOIs](https://support.datacite.org/docs/api-create-dois#create-a-findable-doi-with-basic-metadata-and-auto-generated-suffix), [schema 4.7 Table 1](https://datacite-metadata-schema.readthedocs.io/en/4.7/properties/overview/#table-1-datacite-mandatory-properties))
- If the draft already has all that, `{"event": "publish"}` alone is enough. **[Documented]** (Changing the DOI State)
- `register` and `publish` go through the same validation. The only difference is the resulting DataCite State. **[Source]** ([doi.rb#L54-L61](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L54-L61), [doi.rb#L2251-L2253](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L2251-L2253))
- The URL must also be on a domain allowed by the Repository's settings in DataCite. This is checked only for registered and findable DOIs, so a draft can hold a URL that later blocks publication. **[Source]** ([doi.rb#L207](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L207), [doi.rb#L2332-L2336](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L2332-L2336))
- Optional lists are validated against the schema at this point too, so a bad entry that a draft accepted can fail on publication. **[Source]** ([doi.rb#L225-L270](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L225-L270))

## 2. What the SDK allows

| | DataCite, for a draft | SDK v1.5.0 |
|---|---|---|
| `prefix` | needed only without `doi` | always required |
| `doi` | optional | optional |
| `creators`, `titles`, `publicationYear`, `publisher`, `types`, `url` | optional | **required and not nullable** |
| Other metadata | optional | optional |
| Any field, on update | optional | optional, but at least one must be set |

**[Local]** Sources: `src/Data/CreateDOIInput.php` lines 46-71 and `src/Data/UpdateDOIInput.php` lines 46-70 and 175-177. The comment on `CreateDOIInput` says "All fields are optional", which is wrong.

### How values are sent

**[Local]** Both classes behave the same way:

- **Null** optional fields are left out of the request. There is no way to send an explicit null.
- **Empty lists** are sent as `[]`. Probed: `new UpdateDOIInput(subjects: [])` gives `{"subjects":[]}`.
- `CreateDOIInput` accepts `creators: []` and `titles: []`, but `publicationYear`, `publisher`, `types` and `url` have no honest empty value. `types` needs a real `resourceTypeGeneral`.

### Reading an incomplete draft fails

**[Local, probed]** Create, get and update all parse the response with `DOIData::fromArray()` (`src/Data/DOIData.php` lines 105-321). DataCite documents that a bare draft comes back with `"titles": []`, `"publisher": null`, `"publicationYear": null`, `"types": {}` and `"url": null` ([Create DOIs](https://support.datacite.org/docs/api-create-dois#create-an-identifier-in-draft-state)). Given each of those:

| Field in the response | PHP assertions on (development default) | Assertions off (usual in production) |
|---|---|---|
| `url: null` | throws | throws |
| `types: {}` | throws | throws |
| `publicationYear: null` | throws | becomes `0` |
| `titles: []` | throws | `[]` |
| `publisher: null` | becomes `""` | becomes `""` |
| `creators: []` | `[]` | `[]` |

The exception comes **after** DataCite has saved the draft. `$response->json()` still holds the full answer, so the DOI can be read without the DTO. `DataCiteService` doesn't do that.

### SDK gaps

No issue has been opened for these.

1. `CreateDOIInput` requires six fields DataCite treats as optional for a draft, and `prefix` even when `doi` is given.
2. `DOIData` cannot represent an incomplete draft: `url`, `types`, `publicationYear` and `titles` need to accept missing values, and `publisher` should stay null rather than become `""`.
3. `UpdateDOIInput` cannot send null, so it can't distinguish "keep" from "clear" for single values such as `language`, `version` or `url`.
4. `CreateDOI` and `UpdateDOI` offer no `affiliation=true` or `publisher=true` option. `GetDOI` does.
5. `contentUrl` is a list in [DataCite's API reference](https://support.datacite.org/reference/put_dois-id), but the SDK types it as a string. It turns a list into null on reading and never includes it in `DOIData::toArray()`.
6. `GeoLocationPolygon::toArray()` writes `polygonPoint` as a list holding one point, where DataCite's response shape uses a single object.
7. `->dto()` on an error response throws a `TypeError` that hides DataCite's status and message. The SDK could provide a typed exception.

A possible stopgap for gap 1: `updateDOI()` with a DOI we chose and `new UpdateDOIInput(prefix: ...)`. DataCite documents that PUT creates the record if the DOI is not taken. Gap 2 still applies to the response.

## 3. What an update keeps or clears

| Sent | Result | Basis |
|---|---|---|
| Field left out | Kept | **[Documented]** "Only the fields included in the JSON payload will be changed." ([Update DOIs](https://support.datacite.org/docs/updating-metadata-with-the-rest-api#updating-metadata)) |
| List with values | Replaces the whole list; no merging | **[Documented]** for `rightsList` and `relatedIdentifiers` (same page) |
| Empty list | Cleared | **[Documented]** for `fundingReferences` (same page). **[Source]** DataCite tests `subjects` and `alternateIdentifiers` ([patch_spec.rb#L785-L899](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/spec/requests/datacite_dois/patch_spec.rb#L785-L899)) |
| Null for a list | Cleared | **[Source]** Tested for the same two fields. Not in the support documentation |
| Null for `url`, `language`, `version`, `publicationYear` | Cleared on a draft | **[Source]** Read in the code; no test found |
| Null for `publisher` | Probably **kept** | **[Source, Unconfirmed]** See below |

Details:

- The code has a map of empty default values that looks as if it would clear missing fields. It is merged at the wrong level and has no effect. DataCite's test "the values are the same when no values are sent" supports this. **[Source]** ([datacite_dois_controller.rb#L871-L883](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/controllers/datacite_dois_controller.rb#L871-L883), [params_sanitizer.rb#L393-L430](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/lib/params_sanitizer.rb#L393-L430))
- `publisher` is a temporary attribute that starts as null each time a record is loaded. Setting it to null counts as no change, so the stored publisher stays. Sending `{"name": null}` appears to clear it. **[Source]** ([doi.rb#L93](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L93), [doi.rb#L275](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L275), [doi.rb#L2778-L2787](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L2778-L2787))
- On a registered or findable DOI, clearing a Mandatory Property or the URL should fail with 422. **[Source]** ([doi.rb#L190-L270](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L190-L270))
- **A PUT to a DOI that does not exist creates it.** **[Documented]** ([Update DOIs](https://support.datacite.org/docs/updating-metadata-with-the-rest-api)) If someone deletes a draft in Fabrica, our next update would recreate it. The status tells the two apart: 201 for created, 200 for updated. **[Source]** ([datacite_dois_controller.rb#L657-L660](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/controllers/datacite_dois_controller.rb#L657-L660))

What this means for DOI Forge today **[Local]**: `DoiData::toUpdateInput()` always sends every list, so removing the last subject clears it, as a user would expect. `language`, `version` and `contentUrl` are left out when unset, so **a user who clears the language or version in DOI Forge does not clear it in DataCite**.

## 4. What DoiData and DataCiteService drop

All of this section is **[Local]**. Items marked † were probed.

### On the way in

`DoiData::fromSdk()` passes through `DOIData::toArray()`, which already omits fields, and `DoiData` then ignores anything it has no property for.

| Lost | Where |
|---|---|
| The DOI and its suffix † | `DoiData` has no property |
| DataCite State † | `DOIData::toArray()` omits it, so adding a property to `DoiData` is not enough; read `$doi->state` directly |
| `created`, `registered`, `updated`, `reason`, `metadataVersion`, `xml`, counts, relationships | `DOIData::toArray()` |
| `contentUrl` † | SDK gap 5 |
| `container`, `schemaVersion`, `identifiers` † | `DoiData`. DataCite can derive `container`, and `identifiers` is another form of `alternateIdentifiers` |
| Affiliation identifiers | `DataCiteService` never asks for them. Without `affiliation=true`, DataCite returns affiliation names only ([serializer#L158-L170](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/serializers/datacite_doi_serializer.rb#L158-L170)) |
| Publisher identifier and scheme | Same cause: without `publisher=true`, DataCite returns a plain name ([serializer#L142-L156](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/serializers/datacite_doi_serializer.rb#L142-L156)) |
| Creators without a name †; contributors without a name or type; descriptions without text or type | The SDK removes them silently |
| `relationTypeInformation` † and the publisher's `lang` | No property in `RelatedIdentifierData`, `RelatedItemData` or `PublisherData` |
| Metadata scheme details on a related item's identifier | No property in `RelatedItemIdentifierData` |

Some values throw instead of being dropped:

- **Any DOI with a geolocation polygon** †. `GeoLocationPolygonData` calls the field `polygonPoints`; the SDK and DataCite call it `polygonPoint`. The same mismatch affects sending one.
- A controlled value the SDK doesn't know yet, such as a new resource type, for most enums.
- An incomplete draft (section 2).

### On the way out

- `DoiData` requires creators, titles, publication year, publisher, types and URL. It cannot be built from partial data †.
- `toCreateInput()` always uses the Prefix and never passes a DOI, although the SDK supports `doi`.
- Creators and contributors without a name, contributors without a type, and descriptions without text or type are removed silently. If every creator lacks a name, `creators: []` is sent, which clears them in DataCite. A half-filled creator row would be lost.

### Read, then update, loses data

Combining sections 3 and 4: an update replaces each list with what is sent, and a read loses details. Passing the result of `getDoi()` to `updateDoi()` would therefore **erase affiliation identifiers, publisher identifiers, `relationTypeInformation` and unnamed creators in DataCite**. The same applies to `form_data` filled from a DataCite read, which is how `docs/design.md` describes import. `form_data` typed in DOI Forge is not affected as long as responses never overwrite it.

### Errors are hidden

- `DataCiteService` calls `->dto()` without checking the status. A 401 or 422 surfaces as a `TypeError` from `DOIData::fromArray()` †, without DataCite's message.
- `deleteDoi()` ignores the response. A 405 (not a draft) or 401 looks like success †.

ADR-0010 says `form_data` goes straight to `CreateDOIInput::fromArray()`. That method does not exist; `DoiData` does the conversion.

## 5. Repeating a create after a timeout

**With only a Prefix: yes, it can leave an orphan.** DataCite generates a random suffix for each request ([params_sanitizer.rb#L444-L452](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/lib/params_sanitizer.rb#L444-L452)). If the first request succeeded but its answer was lost, the repeat reserves a second DOI, and DOI Forge never learns the first. **[Source]** No idempotency key is documented or present in the controller.

**With our own DOI: no second draft is possible**, because a DOI is unique in DataCite's database ([schema.rb#L248](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/db/schema.rb#L248)). The repeat behaves as follows:

| Repeat | If the first one succeeded | Basis |
|---|---|---|
| POST with `doi` | 422 "This DOI has already been taken" | **[Source]** ([doi.rb#L204](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/doi.rb#L204)) The documentation lists 409; the code returns that only when two requests collide |
| PUT to `/dois/{doi}` | 200, same draft | **[Documented]** that PUT creates or updates |

Our own DOI is not enough by itself. **It must be saved in DOI Forge before the call**, or a crash would still lose it. If DOI Forge then gives up, one draft may remain, but it is known and can be deleted.

POST and PUT each have a risk:

- **PUT** is simpler to repeat, but would silently overwrite an existing record in the same Repository if the suffix were already used.
- **POST** never overwrites, but needs a follow-up GET to tell "our earlier attempt worked" from "someone else has this DOI".

Repeating `publish` or `register` after a timeout looks safe: a DOI already in the target DataCite State stays there. **[Source]** Reading the DOI first is still the better check.

### Choosing a suffix

- DataCite recommends random suffixes of 6 to 10 characters using only `a-z`, `0-9` and `-`. **[Documented]** ([DOI Basics](https://support.datacite.org/docs/doi-basics#suffix))
- Fabrica takes this approach. It calls `GET /dois/random?prefix=...`, then creates the DOI with the full name. **[Source]** ([doi-doi.js](https://github.com/datacite/bracco/blob/f3a76a24704c220bf273f594e9495fc50610380b/app/components/doi-doi.js))
- That endpoint reserves nothing and doesn't check whether the DOI is taken. **[Source]** ([helpable.rb#L125-L151](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/models/concerns/helpable.rb#L125-L151)) No documentation for it was found. Generating the suffix in DOI Forge avoids both the extra call and the dependency.

One design point to settle: the glossary says a Composing DOI Record "has no DOI". Saving the intended DOI before the call means a Composing record briefly holds one that DataCite may not have yet.

## 6. Errors and rate limits

### Documented errors

From [API error codes](https://support.datacite.org/docs/api-error-codes). The retry column combines DataCite's [advice for integrators](https://support.datacite.org/docs/best-practices-for-integrators#interpreting-error-codes) (fix 4xx errors before resending; wait and retry 5xx errors with exponential backoff, such as 1s, 2s, 4s) with the findings above.

| Status | Meaning | Retry? |
|---|---|---|
| 400 | Bad request | No |
| 401 | Bad credentials | No. Alert an Administrator: the Repository password is probably wrong |
| 403 | Not authorized for this DOI, Prefix or Repository | No |
| 404 | Not found; may also be a credentials problem | No. After an uncertain create it means the draft isn't there yet |
| 405 | Method not allowed, such as deleting a DOI that isn't a draft | No |
| 409 | Already exists | No. Read the DOI |
| 422 | Invalid metadata, URL or DOI, or DOI already taken | No. Show the message, or read the DOI if we were repeating a create |
| 429 | Rate limited | Yes, after a delay |
| 500 | Server error | Yes, a few times, then alert someone |
| 502, 503, 504 | Temporary failure | Yes |
| No response | Timeout or lost connection | Yes, but the outcome is unknown |

For 5xx errors and lost connections, DataCite may already have saved the change:

- GET, and PUT with the same content, can simply be repeated.
- POST with our own DOI can be repeated; treat "already taken" as "go and check".
- POST with only a Prefix must not be repeated.
- A late retry of an old PUT can overwrite a newer edit. Retries for one DOI Record should run one at a time and send current metadata.

A 422 body looks like `{"errors": [{"source": "creators", "title": "...", "uid": "10.1234/abc"}]}`, with only the first problem per field. Other errors use `status` and `title`. **[Source]** ([error_serializable.rb](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/controllers/concerns/error_serializable.rb), [application_controller.rb#L103-L165](https://github.com/datacite/lupo/blob/35656cd152eabefdf021895bf0eeeba7e44e33e4/app/controllers/application_controller.rb#L103-L165)) Some messages are vague, such as "Metadata is invalid", so they can't replace our Validator.

### Rate limits

**[Documented]** ([Rate limits](https://support.datacite.org/docs/rate-limit)), per IP address, per five minutes:

| Requests | Limit |
|---|---|
| Authenticated | 3,000 |
| Identified by an email address | 1,000 |
| Neither | 500 |
| Test system | 750 |

All Repositories share DOI Forge's IP address, so they share the limit. The documentation doesn't mention a `Retry-After` header.

### What we have today

**[Local]** Neither the SDK nor `DataCiteService` retries anything. Saloon's defaults apply: 10 seconds to connect and 30 seconds per request.

## Open items

These need a live test against the DataCite test API, with a test Repository:

1. Create a draft with `prefix` only, and record the real response. The documented example is dated 2016 to 2019 and may differ from today's.
2. Update a bare draft with only a title. The code should build incomplete XML without failing, but this was not run.
3. Send `publisher: null`, then `publisher: {"name": null}`, and see whether the publisher is cleared.
4. Send null and `""` for `language`, `version` and `url` on a draft.
5. Repeat a POST with the same `doi`, and confirm 422 rather than 409.
6. PUT to an unused DOI with only `prefix` in the body, and confirm it returns 201 and a draft.
7. Publish a bare draft, and a draft missing one Mandatory Property, and record the error bodies.
8. Repeat `publish` on a findable DOI.
9. Check whether a 429 response includes `Retry-After`. Ask DataCite rather than exceeding the limit on purpose.
