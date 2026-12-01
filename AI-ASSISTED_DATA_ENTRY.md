# AI-Assisted Composition Data Entry Plan

## Problem

Cataloging a new composition means a librarian manually typing composer, arranger, editor, publisher, genre, grade, duration, instrumentation, and program notes — mostly transcribed from the score's title page, or looked up by hand on the Wind Repertory Project (windrep.org). The app already treats WindRep as the authoritative secondary source: `docs/compositions.md` tells librarians to check it when the score itself doesn't have what they need, and `compositions.php` already has a manual "Search" button next to the `windrep_link` field for exactly this. The librarian is already scanning materials (title pages, parts) for the system, so there's an opportunity to prefill a lot of this instead of hand-typing it.

## Revised approach: WindRep first, vision model as fallback

The original framing of this idea (see prior planning in [[allanacrusis]]) was: scan the title page → feed the image to a vision-capable LLM → get structured fields back. That's still viable, but it has the model guessing/inferring metadata from pixels, with the attendant risk of hallucinated fields, and it requires picking and configuring a cloud or local AI provider for every install (the portability concerns scoped in the earlier AI-feature discussion).

A better first move: most works a community band catalogs are standard wind-band repertoire already documented on WindRep. If a title+composer lookup finds a confident match there, we can pull publisher/grade/duration/instrumentation from a real reference source instead of inferring it from a photo (arranger and genre turn out not to be reliably retrievable from WindRep either — see below — so those stay a manual or vision-model-fallback job regardless). The model's job shrinks from "read a page and guess everything" to "find the right page and pull known fields off it" — a retrieval-and-extraction problem, which is a better fit for what an LLM is reliable at than open-ended visual inference. It also only ever sends a plain-text title/composer query to a public site, rather than a scan of a (possibly copyrighted) score page to a third-party vision API — a meaningfully better privacy posture, in the same spirit as the config.php-secrets precedent discussed for the AI feature generally.

## Proposed flow

1. **Capture:** librarian scans/photographs the title page, via the same chunked-upload path already used for part PDFs and recordings.
2. **Minimal OCR:** extract just enough text to identify the piece — title and composer, if legible. This step doesn't need a vision-capable LLM; plain OCR is enough, since it's reading printed text off a page, not interpreting layout or semantics. (The repo already shells out to Ghostscript for PDF metadata in `scripts/extract_pdf_metadata.php`, though that's reading embedded metadata, not OCR — a real OCR pass, e.g. Tesseract, would be new.)
3. **WindRep lookup:** construct a search query from the OCR'd title (+ composer if found) and look for a candidate page.
4. **Disambiguation:** if the OCR'd text matches multiple WindRep entries (different arrangements, different publishers) or no confident match, stop and let the librarian pick/confirm the composition manually rather than guessing.
5. **Fallback:** if no usable WindRep match exists at all (piece isn't standard wind-band repertoire, too new, self-published, etc.), fall back to the original vision-model-on-scanned-image approach as a secondary path. This is where the earlier cloud-API-vs-local-model, admin-configurable-provider design still applies — just demoted to a fallback rather than the primary mechanism.
6. **Prefill + review:** populate the composition add/edit form fields from whichever source produced them; librarian reviews and corrects before saving. This step is unchanged from the original scoping — nothing here should auto-commit to the database.

## What WindRep can and can't supply

Confirmed against a real entry (First Suite in E-flat): WindRep pages are semi-structured — one labeled key-value block, otherwise free text and lists. The key-value block's labels are **Year, Duration, Difficulty, Publisher, Cost**. Composer appears only as a link in the page header, not a labeled field, and **there are no labeled fields for arranger or genre at all** — those would have to be inferred from prose, not retrieved. Instrumentation is present but as an unlabeled list rather than a structured table. Program notes show up as multiple full prose essays, each individually credited to a named contributor, rather than one canonical note.

- **Reliably retrievable (labeled fields):** duration, grade/difficulty (from "Difficulty"), publisher, year.
- **Retrievable but needs real text parsing, not just key-value lookup:** instrumentation list (unlabeled, positional).
- **Not reliably retrievable — would require inference from prose, not extraction:** arranger, genre. These should probably stay manual-entry rather than auto-filled from a guess.
- **Usable but not a drop-in `performance_notes` value:** program notes exist, but as multiple essays each credited to a named author. Auto-copying one wholesale into `performance_notes` — a field that prints in concert programs — raises an attribution/copyright question on top of the "which one" ambiguity. At most this should surface the note(s) for the librarian to read and write their own summary from, not paste in directly.
- **Can never supply (library-local):** `storage_location`, `provenance`, `date_acquired`, `cost` (the library's own acquisition cost, distinct from WindRep's "Cost" field which may mean something else, e.g. rental cost — needs checking), `checked_out`, and the physical `paper_size`/`page_count`/`originals_count`/`copies_count` fields on individual parts. Those stay manual no matter which path fills in the rest.

## Open questions

1. **Parsing approach for the key-value block vs. the instrumentation list.** The Year/Duration/Difficulty/Publisher/Cost block is confirmed structured enough for a direct parser (no LLM needed for that part). The instrumentation list is unlabeled/positional — worth checking a few more entries to see if its format is consistent enough to parse directly, or if it needs an LLM extraction step reading the page text.
2. **Confidence threshold for an automatic match.** What counts as "confident enough" to prefill vs. "show candidates for the librarian to pick"? Exact title match alone, or title + composer both matching?
3. **Provider for the fallback vision-model path** still needs the config.php-style, off-by-default, admin-configurable treatment scoped in the earlier AI-feature discussion — just now only invoked when WindRep comes up empty, rather than being the primary path.
4. **Politeness/rate limits toward WindRep.** It's a small, community-run wiki. A lookup feature potentially used across many AllanaCrusis installs should cache results and pace requests rather than querying it on every composition add.

## Relationship to the earlier AI data-entry scoping

This supersedes the "always call a vision model first" framing from the earlier planning discussion, not the principles underneath it — review-before-save, and admin-configurable/portable provider choice — which still apply, just now to a narrower fallback path instead of the primary mechanism.