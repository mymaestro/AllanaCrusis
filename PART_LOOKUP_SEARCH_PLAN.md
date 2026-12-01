# Part Lookup Search Plan

## Problem

Librarians regularly need to answer a question search doesn't currently handle: "do we have the [instrument] part for [piece]?" Right now that question shows up in public forums instead of in the app — e.g. a Milford (DE) Community Band post on the c-m groups.io list asking whether anyone could loan or rent a missing Tenor Sax part for "Can You Feel the Love Tonight." A librarian asking that same question of their *own* collection has to do it in two steps today: find the composition via `search.php`, then open the "View Parts" modal to check one part's status.

This plan scopes a single-library improvement: let a librarian type one free-text query — e.g. "show me the 2nd flute part of El Capitan" — and get a direct answer, instead of a composition list to click through.

## Non-goals

- **No cross-library/federated search.** Whether a *different* band's library has a part is a separate, much bigger feature (opt-in participation, cross-library catalog matching, exposure/privacy decisions) and is explicitly out of scope here. See the portability discussion in [[allanacrusis]] design notes — if this is ever built, it needs the same admin-opt-in treatment as the AI data-entry feature.
- **No AI/LLM involved.** This is a closed-vocabulary parsing problem (part types and compositions are both fixed, enumerable tables), not a natural-language understanding problem. A deterministic matcher is more accurate here than an LLM call would be, and ships with no provider, cost, or privacy considerations.

## Current state (gaps)

- `search.php` facets on composer, genre, ensemble, grade, and duration. There is no instrument/part-type facet and no way to query by part at all.
- Part-level availability (`originals_count`, `copies_count`) is only visible one level deeper, via the "View Parts" modal (`select_composition_parts.php`), which requires already knowing the composition.
- That modal's only "missing" signal is `originals_count == 0` (highlighted red). It does not account for `copies_count` or an on-file digital part, so it does not actually answer "do we own this" on its own.

## Definitions locked in

- **"We own it"** = the part is present in the library in any form: `originals_count > 0` OR `copies_count > 0` OR a digital file is on file for that part. (Resolves the ambiguity noted in earlier scoping — no originals-only/rentable distinction needed.)
- **Input** = a single combined free-text box (not separate title + instrument fields). The parser is responsible for pulling both out of one string.

## Design

### Parsing pipeline

1. **Ordinal normalization.** `part_types.name` stores entries like `Flute 2`, `Trumpet 1`, `Bb Clarinet 3` — not "2nd Flute." The parser needs a normalization step that maps ordinal variants ("2nd," "second," "No. 2," "II," trailing or leading digit) to a single canonical token before matching, so "2nd flute," "flute 2," and "flute no. 2" all resolve the same way.
2. **Part-type matching against a fixed vocabulary.** Once ordinals are normalized, match the instrument phrase against `part_types.name`. This table is small and fully enumerable, so matching can be exact/deterministic rather than fuzzy.
3. **Part-type fallback order.** Some part types are combined/collection parts (`Trombone 1 & 2`, `Bb Clarinet 2 & 3`, `Cornet 2 & 3`), and some instruments exist in both standalone and sectional form (`Oboe` vs. `Oboe 1`/`Oboe 2`). A query for "the trombone 2 part" should prefer an exact `Trombone 2` match on that composition, but fall back to `Trombone 1 & 2` if that's what the library actually holds for that particular piece. **Open question:** exact fallback order and how far it should search (e.g. does "flute 2" ever fall back to the plain "Flute" part-type, or only to multi-number collection parts?) still needs to be nailed down before implementation.
4. **Remainder as composition search.** Whatever text is left after stripping the matched part-type phrase is run through the existing composition search (reuses the `FULLTEXT` index already on `compositions.name`/`composer`/`arranger`/etc.).
5. **No part-type detected.** If the parser finds no instrument/ordinal pattern in the query, fall through to exactly today's search behavior — this must be a strict superset of current search, not a replacement that changes behavior for plain title/composer queries.

### Result behavior

- **Exactly one composition match + a part-type match:** skip the two-click flow entirely and show that part's status directly — originals/copies counts, and a link to the file if one's on disk.
- **Multiple composition matches:** fall back to a disambiguation list (same card UI as today's search results).
- **Part-type matched but no composition text left** (e.g. a query that's just an instrument name): **open question** — show all compositions missing that part? All compositions with that part? Needs a decision; not yet scoped.

## Open questions before implementation

1. **Where does this live?** Does the combined box *replace* the existing `#search_text` field in `search.php` (one search behavior for everything), or does it live as a separate quick-lookup tool elsewhere (librarian dashboard, parts page)? Leaning toward replacing/extending the existing field since the parser falls through to current behavior when no part-type is detected, but not yet decided.
2. **Fallback order details** for combined/collection part types (see above).
3. **How is "a digital file is on file" determined?** Current part file storage appears to be filesystem-based (see `upload_part.php`) rather than a tracked boolean column on `parts`. Need to confirm whether file presence can be checked cheaply at query time or needs a DB column added.
4. **Behavior when only an instrument is given, no title.**

## Why this doesn't need the AI-assisted-entry infrastructure

This is a separate plan from the AI-assisted composition data-entry idea (OCR/vision-model extraction from scanned score pages). That feature extracts structured data from unstructured input (a scanned image) and genuinely needs a model. This feature matches structured input (an instrument + title, however phrased) against two already-enumerable database tables, and a deterministic parser will be both more accurate and simpler to maintain than routing it through an LLM.