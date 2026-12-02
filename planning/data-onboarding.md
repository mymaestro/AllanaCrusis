# Data onboarding and import plan

**Status:** Planning document. The application does not currently include a
first-time CSV import workflow, validation pipeline, or downloadable template
files.

## Goal and scope

Help organizations move legacy spreadsheet data into a searchable, useful
library without requiring a complete parts inventory up front. Start with
composition data; import structured parts later when available.

This plan combines the Phase 0 onboarding roadmap, operator workflow, and CSV
template/validation contract. Composer and arranger cleanup uses the
non-breaking Phase A workflow in `../COMPOSER_NORMALIZATION.sql`. The SQL provides
database support; actual deployment of those objects is environment-specific.
The broader modernization strategy is in
[the modernization roadmap](modernization-roadmap.md).

### Proposed onboarding capabilities

1. Provide a standard quick-start set of genres, ensembles, instruments, part
   types, and paper sizes, with an organization-specific override.
2. Validate a CSV before writes and return actionable, row-level errors,
   warnings, and a downloadable fix report.
3. Allow source-column mapping and save approved mappings by organization and
   template type.
4. Support composition-first import. Parts are optional, and notes-based part
   gaps remain useful when no structured part inventory exists.
5. Normalize composer and arranger names through a reviewable alias workflow;
   detect likely duplicates without silently merging records.
6. Begin with local CSV uploads. A published Google Sheets CSV URL is an
   optional later input path and should be fetched only on demand.
7. Add resumable/background processing for large libraries only if observed
   import sizes require it.
8. Produce a post-import summary of inserted, updated, skipped, and failed
   rows, plus missing metadata and part-inventory gaps.

### Phase 0 success criteria

- A first-time librarian can import most composition-level data in one
  onboarding session, even without structured part inventories.
- Validation errors identify the source row and offer a practical correction.
- Imported compositions are immediately usable in search, reports, and
  playgram workflows.
- No source row is silently discarded, and the import can be rolled back from
  a documented backup.

## CSV template specification

The canonical templates below define the expected CSV headers, validation
rules, and examples. A future mapping interface may accept different source
headers after the user confirms their mapping.

## Design Goals

- Support composition-first migration from spreadsheets/Google Sheets
- Minimize blockers when part inventories are incomplete
- Standardize import validation and error reporting
- Keep templates simple for non-technical librarians

## Encoding & File Rules

- File format: CSV (comma-separated)
- Encoding: UTF-8
- Header row: required, exact column names
- Empty values: allowed for optional columns
- Dates: `YYYY-MM-DD`
- Decimal separator: `.`
- Boolean fields: `0|1` (or `true|false`, normalized during import)

---

## Template Pack Contents

1. `compositions.csv` (required)
2. `composition_notes.csv` (recommended)
3. `parts.csv` (optional advanced)
4. `part_gaps.csv` (optional; for notes-based missing-part tracking)
5. `supporting_data_quickstart.csv` (optional override/customization)

---

## 1) compositions.csv (Required)

Primary import file. One row per composition/piece.

### Required Columns

- `catalog_number`
- `name`
- `composer`
- `enabled`
- `provenance`

### Recommended Columns

- `arranger`
- `genre`
- `ensemble`
- `grade`
- `duration`
- `description`
- `comments`
- `performance_notes`
- `publisher`
- `editor`
- `paper_size`
- `storage_location`
- `date_acquired`
- `cost`
- `last_inventory_date`
- `last_performance_date`
- `listening_example_link`
- `windrep_link`

### Field-Level Validation

- `catalog_number`
  - required, unique in file and database
  - max length should fit DB (`varchar(5)` in current schema; verify local policy)
- `name`
  - required, non-empty
- `composer`
  - required for onboarding quality (allow `Unknown`/`Traditional`)
- `enabled`
  - accepted: `1|0|true|false|yes|no`
- `provenance`
  - accepted canonical values: `P|R|B|D`
  - mapping: Purchased→`P`, Rented→`R`, Borrowed→`B`, Donated→`D`
- `genre`
  - must exist in supporting data (`genres.id_genre` or mapped display name)
- `ensemble`
  - must exist in supporting data (`ensembles.id_ensemble` or mapped display name)
- `grade`
  - numeric, expected range `0.0`–`7.0`
- `duration`
  - integer seconds, `>= 0`
- `paper_size`
  - must match known paper size id or mapped name
- `cost`
  - numeric decimal `>= 0`
- date fields
  - strict `YYYY-MM-DD`

### Sample Header

```csv
catalog_number,name,composer,arranger,enabled,provenance,genre,ensemble,grade,duration,description,comments,publisher,paper_size,storage_location,date_acquired,cost,last_inventory_date,last_performance_date,listening_example_link,windrep_link
```

### Sample Rows

```csv
M001,Stars and Stripes Forever,The,"Sousa, John Philip",,1,P,MARCH,WB,3.5,210,"Public domain edition",,"Public Domain",F,"Cabinet A-3",2021-09-01,0.00,2025-11-10,2024-07-04,https://example.org/listen/m001,https://www.windrep.org/Stars_and_Stripes_Forever,_The_(1896)
C101,Lincolnshire Posy,"Grainger, Percy",,1,P,CLASS,WB,5.0,900,"Suite for military band",,"Schott",F,"Cabinet B-1",2018-04-22,95.00,2025-10-03,2023-03-18,,
```

---

## 2) composition_notes.csv (Recommended)

For organizations whose rich metadata lives in free-form notes/doc columns.

### Required Columns

- `catalog_number`
- `notes_type`
- `notes_text`

### Optional Columns

- `source`
- `confidence`

### notes_type Allowed Values

- `library_note`
- `performance_note`
- `acquisition_note`
- `condition_note`
- `parts_note`

### Sample Header

```csv
catalog_number,notes_type,notes_text,source,confidence
```

### Sample Rows

```csv
M001,parts_note,"Missing 2nd Trumpet and Euphonium BC",legacy_sheet,0.95
C101,library_note,"Borrowed score must be returned by end of season",legacy_sheet,0.90
```

---

## 3) parts.csv (Optional Advanced)

For groups that already track structured part inventory.

### Required Columns

- `catalog_number`
- `id_part_type`
- `originals_count`
- `copies_count`

### Optional Columns

- `name`
- `description`
- `paper_size`
- `page_count`
- `image_path`
- `is_part_collection`

### Field-Level Validation

- `catalog_number` must exist in imported compositions
- `id_part_type` must exist in supporting data
- `originals_count`, `copies_count` integers `>= 0`
- `paper_size` valid id/name mapping
- `page_count` integer `>= 0`

### Sample Header

```csv
catalog_number,id_part_type,name,description,paper_size,page_count,originals_count,copies_count,image_path,is_part_collection
```

### Sample Rows

```csv
M001,101,Trumpet 1,,F,2,12,0,m001_trumpet1.pdf,0
M001,102,Trumpet 2,,F,2,10,2,m001_trumpet2.pdf,0
```

---

## 4) part_gaps.csv (Optional)

Bridge format for organizations that do not have full part tables but do track missing parts in notes.

### Required Columns

- `catalog_number`
- `gap_text`

### Optional Columns

- `severity`
- `source`
- `resolved`

### severity Allowed Values

- `low`
- `medium`
- `high`

### resolved Allowed Values

- `0|1|true|false`

### Sample Header

```csv
catalog_number,gap_text,severity,source,resolved
```

### Sample Rows

```csv
M001,"missing 2nd Trumpet",high,legacy_notes,0
C101,"need 1 additional Horn in F copy",medium,librarian_spreadsheet,0
```

---

## 5) supporting_data_quickstart.csv (Optional Override)

Optional customization layer on top of the standard quick-start preload.

### Required Columns

- `entity_type`
- `id`
- `name`
- `enabled`

### Optional Columns

- `description`
- `family`
- `collation`

### entity_type Allowed Values

- `genre`
- `ensemble`
- `instrument`
- `part_type`
- `paper_size`

### Sample Header

```csv
entity_type,id,name,enabled,description,family,collation
```

### Sample Rows

```csv
genre,MARCH,March,1,"Military march",,
ensemble,WB,Wind Band,1,"Full wind band",,
instrument,TRUMPET,Trumpet,1,,brass,120
paper_size,F,Folio,1,"9x12",,
```

---

## Import Validation Output Contract

The importer should produce row-level validation output with:

- `file_name`
- `row_number`
- `severity` (`error|warning|info`)
- `field_name`
- `code`
- `message`
- `suggested_fix`

### Common Validation Codes

- `REQUIRED_MISSING`
- `DUPLICATE_IN_FILE`
- `DUPLICATE_IN_DB`
- `INVALID_ENUM`
- `INVALID_DATE`
- `INVALID_NUMBER`
- `REFERENCE_NOT_FOUND`
- `TEXT_TOO_LONG`
- `FORMAT_WARNING`

---

## Mapping Rules (Spreadsheet/Google Sheets)

- Users can map custom source headers to canonical template headers.
- Save mapping profiles by organization and template type.
- If mapping confidence is low, mark as warning and require confirmation.

---

## Recommended First-Time Import Order

1. Quick-start supporting data preload
2. `compositions.csv`
3. `composition_notes.csv`
4. Name normalization review/apply cycle
5. `part_gaps.csv` (if used)
6. `parts.csv` (if available)

---

## Minimum Viable Onboarding Definition

A migration is considered successful when:

- Compositions are searchable by title/composer/catalog
- Core filters (genre, ensemble, grade) work for most rows
- Composer/arranger normalization queue is generated
- Notes-based part gaps are retained for future remediation

---

## Design decisions required before implementation

- Decide how typed `composition_notes.csv` entries map to the current
  `compositions.comments` and `compositions.performance_notes` fields. The
  current schema does not define a separate `composition_notes` table.
- Decide where `part_gaps.csv` records will persist. The current schema does
  not define a dedicated part-gap table.
- Specify insert/update behavior, duplicate handling, and rerun/idempotency
  rules before accepting production imports.
- Define how supporting-data names and IDs map to the keys required by the
  current schema.
- Decide whether the first importer accepts canonical-template headers only or
  includes the proposed saved column-mapping profiles.
- Keep Google Sheets URL import and background/resumable jobs optional until
  actual onboarding needs justify their added complexity.

---

## Proposed operator workflow

This sequence describes the intended onboarding process. CSV import and
validation tooling are not yet implemented in the application, so do not treat
this as an end-to-end automated workflow.

### Prerequisites

1. Load and verify supporting data: genres, ensembles, instruments, part types,
   and paper sizes.
2. Prepare `compositions.csv` using the contract above.
3. Back up the database before importing or applying normalization updates.

### Import and normalization sequence

1. **Initialize normalization support once.** Review and apply Phase A objects
   from `../COMPOSER_NORMALIZATION.sql`: `name_aliases`,
   `name_normalization_review`, and `v_name_normalization_health`.
2. **Import compositions first.** Preserve source composer and arranger text.
   Do not block composition import because parts or PDFs are unavailable.
3. **Queue names for review.** Run operational queries A and B in
   `../COMPOSER_NORMALIZATION.sql` to collect unknown composer and arranger values
   with occurrence counts.
4. **Review and approve aliases.** Map raw variants to an approved canonical
   form, commonly `Last, First Middle`. Add or update `name_aliases` and mark
   review rows appropriately.
5. **Apply canonical updates.** Run operational query C in a staging
   environment first. Validate the affected-row counts, then apply the update
   to production in a transaction where feasible.
6. **Repeat for each batch.** Re-run the review queue after imports and improve
   the alias map over time.
7. **Run post-import QA.** Check the normalization health view, pending names,
   required metadata, duplicate catalog numbers, and compositions lacking
   structured parts.

For large libraries, a suggested cadence is 500–2,000 composition rows per
batch, followed by review of the most common 20–50 unresolved names. Adjust
batch size to the available backup, review, and rollback process.

### Notes-based part gaps

Preserve source notes verbatim in `composition_notes.csv` or the appropriate
composition notes field. If part gaps are represented separately, use
`part_gaps.csv`. Parsing free text into structured gaps is a later,
review-required enhancement; it is not a prerequisite for composition import.

### Rollback and audit

- Keep a pre-import backup and test restoration before a large migration.
- Track each import batch, its source file, and inserted/updated/skipped/error
  counts.
- Apply normalization changes in a transaction where feasible and validate
  affected rows before commit.
- Retain the original source files and row-level validation output until the
  migration is accepted.

## Later schema evolution

Full foreign-key-based composer and arranger entities are optional Phase B
work in `../COMPOSER_NORMALIZATION.sql`. Do not apply Phase B until all UI, API,
search, and reporting paths that use the current text columns have been
updated.
