# Prepared statements migration plan

**Status:** Plan only. Nothing has been implemented yet.

**Goal:** Every query that includes a value from outside the code uses a
prepared statement with bound parameters. The remaining
`mysqli_real_escape_string()` calls go away, and a check in CI stops new
string-built queries from coming back.

## Why

Escaping only protects a value placed inside quotes, and only when nothing
later undoes it. The December 2026 security pass found several handlers where
neither was true. They're fixed now, with integer casts and quoted escapes,
but the pattern remains throughout the code. Prepared statements remove the
whole class of problem instead of fixing it site by site.

## Current state

Measured on `main` after #13 (Dec 27, 2026):

| | Count |
|---|---|
| Files that query the database | 111 |
| Fully on prepared statements | 17 |
| Partly converted | 8 |
| Still building SQL from variables | **60 files, 98 SQL strings** |
| `mysqli_real_escape_string()` calls | 178 |

- 57 of the 60 files put request data (`$_POST` / `$_GET`) into SQL.
- `mysqli_stmt_get_result()` is already used in 30 places, so mysqlnd is
  available and converted code can fetch result arrays directly.

### Kinds of work

- **Simple (about 75%):** single-row lookups (`WHERE id = …`), plain inserts
  and updates, and `LIKE` searches. Mechanical.
- **Wide inserts and updates (about 20%):** `insert_compositions` (about 20
  columns), `insert_recordings`, and `insert_parttypes`. Three files turn
  empty fields into the literal string `"NULL"`. With bound parameters, PHP
  `null` binds as SQL `NULL`, so those blocks get simpler, but each needs
  care.
- **Dynamic SQL (about 5%):** run-time conditions and `IN` lists
  (`fetch_compositions`, `parts_resender`, `section_headcount`), plus
  `insert_playgrams` with eight statements.
- **Identifiers:** `delete_records` takes the table and key-column names from
  the request. Identifiers can't be bound, so it needs an explicit allowlist
  of table and key pairs. That also stops a librarian from deleting rows in
  tables such as `users`.

## Approach

### Helpers

Add a few small functions to `src/includes/functions.php` so that each
converted query is one or two lines:

```php
db_all($link, $sql, $types = '', ...$params);   // array of assoc rows
db_one($link, $sql, $types = '', ...$params);   // one assoc row or null
db_exec($link, $sql, $types = '', ...$params);  // affected rows; insert id via mysqli_insert_id()
db_in_list(array $values, string $type);        // returns ['?,?,?', 'sss', $values] for IN (...)
```

The helpers prepare, bind, execute, fetch, and close the statement. On
failure they log through `ferror_log()` and throw an exception, so no handler
silently carries on after a failed query.

### Safety net: before-and-after tests

Before converting anything, add `scripts/tests/handler_snapshots.php`
(CLI). It:

- Loads the demo database (`setup/`) into a scratch schema.
- Calls each handler as a guest, a user, a librarian, and an administrator,
  with representative parameters, including disabled items and empty
  optional fields.
- Saves each response to `tests/snapshots/`.

Run it on `main` first to record the baseline. After each conversion, run it
again: any difference must be intended. Write handlers (`insert_`, `update_`,
`delete_`) are checked by comparing the affected table rows before and after,
not just the response.

### Regression guard

Add `scripts/lint_sql.php`, which flags SQL strings containing PHP variables
and any `mysqli_real_escape_string()` call. Run it as a GitHub Action, as a
report only at first, then as a failing check once phase 4 is done.

### Conventions

- Bind numbers as `i` (or `d`) and everything else as `s`. Don't pre-cast and
  interpolate.
- Never interpolate identifiers. Choose table and column names from fixed
  arrays.
- Keep `LIKE` patterns as bound values: `'%' . $term . '%'`, escaping `%` and
  `_` in the term.
- Preserve the repository's CRLF line endings when editing these files.

## Phases

Each phase is its own PR. The site works normally between phases.

### Phase 1 — Groundwork

Helpers, snapshot harness and baseline, lint script (report only). No
behavior change.

### Phase 2 — Guest- and member-reachable handlers (30 files)

The largest risk reduction. The rows marked public are on the router's guest
allowlist.

| File | SQL strings | Notes |
|---|---|---|
| `src/includes/search_compositions.php` | 5 | public (guest-reachable) |
| `src/includes/fetch_compositions.php` | 3 | public (guest-reachable); dynamic conditions |
| `src/includes/fetch_parts.php` | 3 |  |
| `src/includes/fetch_parts_data.php` | 3 |  |
| `src/includes/fetch_playgrams.php` | 3 | public (guest-reachable) |
| `src/includes/fetch_partcollections.php` | 2 |  |
| `src/includes/fetch_recordings.php` | 2 | public (guest-reachable); partly prepared |
| `src/includes/search_composers.php` | 2 |  |
| `src/includes/select_playgrams.php` | 2 | public (guest-reachable) |
| `src/includes/select_recordings.php` | 2 | public (guest-reachable) |
| `src/includes/fetch_composition_parts.php` | 1 |  |
| `src/includes/fetch_concerts.php` | 1 |  |
| `src/includes/fetch_ensembles.php` | 1 |  |
| `src/includes/fetch_genres.php` | 1 |  |
| `src/includes/fetch_instruments.php` | 1 |  |
| `src/includes/fetch_papersizes.php` | 1 |  |
| `src/includes/fetch_parttypes.php` | 1 |  |
| `src/includes/fetch_playgram_distribution.php` | 1 | partly prepared |
| `src/includes/fetch_section_instruments.php` | 1 |  |
| `src/includes/fetch_sections.php` | 1 |  |
| `src/includes/select_composition_parts.php` | 1 | public (guest-reachable) |
| `src/includes/select_concerts.php` | 1 | public (guest-reachable) |
| `src/includes/select_ensembles.php` | 1 |  |
| `src/includes/select_genres.php` | 1 |  |
| `src/includes/select_instruments.php` | 1 |  |
| `src/includes/select_papersizes.php` | 1 |  |
| `src/includes/select_partcollections.php` | 1 |  |
| `src/includes/select_parts.php` | 1 |  |
| `src/includes/select_parttypes.php` | 1 |  |
| `src/includes/select_sections.php` | 1 |  |

### Phase 3 — Librarian write handlers (20 files)

Includes the `"NULL"`-string cases and the `delete_records` allowlist.

| File | SQL strings | Notes |
|---|---|---|
| `src/includes/insert_playgrams.php` | 8 |  |
| `src/includes/delete_parts.php` | 2 |  |
| `src/includes/insert_compositions.php` | 2 | "NULL" strings |
| `src/includes/insert_concerts.php` | 2 |  |
| `src/includes/insert_ensembles.php` | 2 |  |
| `src/includes/insert_genres.php` | 2 |  |
| `src/includes/insert_papersizes.php` | 2 |  |
| `src/includes/insert_partcollections.php` | 2 | "NULL" strings |
| `src/includes/insert_section_instruments.php` | 2 |  |
| `src/includes/insert_sections.php` | 2 |  |
| `src/includes/delete_partcollections.php` | 1 |  |
| `src/includes/delete_records.php` | 1 | partly prepared; table and column names from the request; needs an allowlist |
| `src/includes/insert_instrumentation.php` | 1 | partly prepared |
| `src/includes/insert_instruments.php` | 1 |  |
| `src/includes/insert_parttypes.php` | 1 | "NULL" strings |
| `src/includes/insert_recordings.php` | 1 |  |
| `src/includes/update_enabled_status.php` | 1 | partly prepared |
| `src/includes/update_instruments_scoreorder.php` | 1 |  |
| `src/includes/update_playgramorder.php` | 1 |  |
| `src/includes/update_scoreorder.php` | 1 |  |

### Phase 4 — Pages, admin, password reset, and scripts (10 files)

| File | SQL strings | Notes |
|---|---|---|
| `scripts/parts_resender.php` | 3 | dynamic conditions; partly prepared |
| `src/includes/admin_insert_users.php` | 2 |  |
| `src/playgram_builder.php` | 2 |  |
| `src/playgramsorderlist.php` | 2 |  |
| `scripts/section_headcount.php` | 1 | dynamic conditions; partly prepared |
| `src/composition_instrumentation.php` | 1 |  |
| `src/enable_disable_manager.php` | 1 |  |
| `src/includes/admin_select_users.php` | 1 |  |
| `src/includes/reset_password.php` | 1 | partly prepared |
| `src/part_delivery.php` | 1 |  |

### Phase 5 — Lock it in

- Remove the remaining `mysqli_real_escape_string()` calls.
- Turn the lint check from report-only to failing.
- Add a short note to the contributor docs: new queries use the `db_*`
  helpers.

## Effort

Roughly two or three focused sessions. The snapshot harness is about a third
of the work. Phases 2 and 3 are mostly mechanical once the helpers and tests
exist.

## Open questions

- Should the helpers also replace the `f_sqlConnect()` pattern (one
  connection per request, passed around), or leave connection handling as it
  is?
- Should `delete_records` stay generic with an allowlist, or be split into
  per-table delete handlers like the rest of the code?
