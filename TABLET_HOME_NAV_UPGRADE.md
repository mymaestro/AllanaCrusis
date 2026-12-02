# Tablet navigation and home-page upgrade

Branch: `feature/tablet-navigation-ux`

## Goal

Make `/home` a practical, task-oriented, touch-friendly launchpad instead of a
statistics dashboard, and give the library's numbers a proper public home.

## What changed

### `/` — front page

- Logo (160px) and band name; the paragraph describing the software is gone.
- Four headline counts, each linking to its list: **Compositions, Parts,
  Recordings, Concerts** (concerts are counted from `concerts`, which is
  entered by others even though the librarian doesn't add them).
- Buttons: **Open the library** (`/home`), **More statistics** (`/statistics`),
  **About**.
- Today's composition and Today's recording (enabled items only, output
  escaped). These appear only here, not on `/home`.
- Own `PAGE_NAME` (`front`), so the navbar no longer marks Home active.

### `/home` — task launchpad

Cards are defined once in `src/includes/home_cards.php` (group, label, blurb,
icon, URL with `{placeholders}`, allowed roles, optional `needs`/`unless`
context) and rendered by `src/home.php` as whole-card touch targets. Other
bands can relabel, reorder, or drop cards there without touching markup.

| Visitor | Sections |
|---|---|
| Guest / user | Up next (See the program), Explore the library (Search, Browse compositions, Past concerts, Listen to recordings, Library statistics) |
| Librarian | Up next, Just performed, Maintain the library, Prepare and distribute music, Manage performances, Recently updated |
| Administrator | As librarian, minus the part-delivery cards (part delivery admits librarians only) |

- **Up next** — enabled playgram with the nearest *first performance date*
  (`playgrams.performance_date`) today or later. Venue is added when a
  matching `concerts` row exists. Librarian cards: Review the program
  (`/playgram_builder?id=N`), Deliver parts (`/part_delivery?id_playgram=N`),
  Export the concert program (JSON, `fetch_program_export&format=json`).
- **Just performed** — enabled playgram dated within the last 21 days
  (`HOME_RECENT_DAYS`). Links to `/concert_recordings?id_concert=N` when a
  concert row exists in that window, otherwise to `/concerts` to add one first
  (recordings attach to concerts).
- **"Today"** is computed in PHP from optional `ORGTIMEZONE` (documented in
  `config/config.example.php`), not the database's `CURDATE()`, so concert
  night doesn't roll over early on a UTC server. Set it in production.
- **Recently updated** (librarians/admins) — latest composition and parts
  changes; parts rows open `/parts?catalog_number=…`.
- **Supporting tools section removed.** Lookup tables, Enable/disable,
  Statistics, Users, and Settings stay in the Materials menu.

### `/statistics` — new public page

- Everything that used to be on `/home`: headline counts, library-at-a-glance
  and supporting-data tables, compositions by genre/ensemble, performance by
  genre chart, concerts by venue chart.
- Counts come from `library_summary_stats()` in
  `src/includes/library_stats.php`, shared with `/` so the two always agree.
- Fixes on the way: no `mysqli_num_rows()` on a failed query, Chart.js pinned
  to 4.4.1, chart labels via `json_encode()` instead of `addslashes()`.
- Linked from the Materials menu, the front page, and the guest Explore cards.

### Other pages

- `/part_delivery` accepts `?id_playgram=N`, preselects that playgram, and
  loads its details on arrival; unknown or disabled ids fall back to the
  normal empty dropdown.
- `/part_distribution` was removed on `main` (redundant with part delivery);
  merged into this branch and all cards point at `/part_delivery`.
- About page: December 2026 What's new (front page, Home, statistics, part
  delivery), November 2026 note on optional SMTP authentication, rewritten
  Welcome/Home entries, new Library statistics entry, and a reminder for
  librarians to set each playgram's first performance date.

## Decisions

- Guests keep read-only access; `/home` shows them a browse-only view rather
  than redirecting to login.
- Shortcuts are curated per role, not ranked by usage (small user base, no
  tracking table or privacy question, stable layout for muscle memory).
- Members (`user`) don't get a "Get my parts" card: parts reach musicians by
  emailed download links, and AllanaCrusis isn't meant to manage member
  accounts.
- Up next keys on the playgram's first performance date because concerts
  aren't entered ahead of time by the librarian.
- The program export card opens JSON, which feeds the program-creation script.

## Deferred / open

- What members (`user`) should be able to do with parts. Today `/part_delivery`
  admits section leaders, but `fetch_playgram_distribution` rejects
  non-librarians, so it doesn't work for them.
- Login still lands on the dead-end `/welcome`; send people to `/home` (or the
  page they came from) and retire `welcome.php`.
- Expired download links (`/d/{token}`) show only "This download link has
  expired."; add who to contact. A separate librarian-contact setting may be
  needed, since `ORGMAIL` is also the sending address.
- Portability settings for other bands: a "public read-only access" switch and
  a landing-page choice.
- A program performed more than once shows only its first date in Up next.
- `setup/allanaCrusis-demo.sql` lacks `section_instruments` and its `users`
  insert no longer matches the table, so part pages fail on a fresh demo
  install.

## Testing

Checked against the demo database with test playgrams and concerts:

- Every page renders without PHP warnings for guest, user, librarian,
  administrator, and administrator+librarian.
- Up next / Just performed with and without concert rows, a disabled
  playgram with a nearer date (skipped), and an older concert for the same
  playgram (ignored).
- Part delivery preselect with a valid and an unknown id (headless Chrome).
- Front-page counts match the database; charts render with the pinned
  Chart.js, including a venue name containing quotes.
- Layout at tablet (1024px) and phone (390px) widths.
