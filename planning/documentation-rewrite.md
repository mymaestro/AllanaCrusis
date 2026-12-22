# Documentation rewrite plan

**Status:** Plan only. Nothing has been implemented yet.

**Scope:** Replace the published user documentation in `docs/`, which
GitHub Pages builds from `main` and publishes at
<https://mymaestro.github.io/AllanaCrusis/>. The new site will be built
fresh rather than edited page by page.

## Why rewrite instead of fix

The current site has about 4,900 lines across 18 Markdown files, but much
of it doesn't describe the real application:

- **Wrong.** It lists "member" and "manager" roles, but the app has `user`,
  `librarian`, and `administrator`. It says members can download parts, but
  part delivery is librarian-only. It describes breadcrumb navigation, which
  doesn't exist. It also describes access "based on agreements or payments",
  "conductor materials", and tracking of physical part distribution, none of
  which exist.
- **Stale.** It still describes the retired part-distribution page and the
  old statistics-heavy Home. It says nothing about the front page, the
  task-based Home, or the Statistics page.
- **Padded.** Generic lists of benefits and "best practices" take up more
  space than the instructions.
- **Duplicated.** `USER_GUIDE.md`, `docs/user-guide.md`, and the in-app
  About page each carry their own copy of the user guide, and the copies
  have drifted apart.
- **Broken.** Seven screenshot links point to files that don't exist. A
  casing pass mangled headings (for example, "### what is Part
  Distribution?"). `_config.yml` still has its template "Replace with…"
  comments.
- **Build output is committed.** The 78 generated files in `docs/_site/` are
  tracked in Git, but GitHub Pages builds them itself.

## Principles

1. **Document what the app does.** Check every statement against the code
   or the running demo, and leave out planned features. Planning documents
   belong in `planning/`, not in the user docs.
2. **Organize by role and task**, the same way the new Home is organized.
   Each librarian page is a complete workflow from start to finish, not a
   tour of one screen.
3. **Keep one source for each topic.**
   - The docs site is the user manual.
   - `README.md` is the project introduction, with installation steps.
   - The About page is a short summary, What's new, and links into the docs.
   - `ops/runbooks/` holds server operations.
   - `planning/` holds internal plans.
4. **Show the real interface.** Take every screenshot from the demo
   database, so there's no real member data and the images match the
   current UI.
5. **Keep it portable.** Write for any band using AllanaCrusis and use ACWE
   only as an example. Where behavior depends on configuration, name the
   setting.

## Audience

- **Primary: librarians and board members** at a band running AllanaCrusis,
  starting with ACWE.
- **Secondary: administrators and adopters** who install and configure it
  for their own band.
- **Guests and members** need only one short page, because their view is
  read-only.

Installation and configuration get their own section, so librarians never
have to read past it.

## Site structure

| Section | Page | Covers |
|---|---|---|
| — | Home (`index.md`) | What AllanaCrusis is, one front-page screenshot, a "start here" link for each role |
| Using the library | Browsing and searching | Front page counts, Home for guests, compositions, search tips, recordings, statistics |
| | Signing in | Registering, verifying email, password reset, what each role can do (links to the permissions reference) |
| Librarian tasks | Cataloging a composition | Composition record → instrumentation → parts → PDF uploads (chunked) → enable |
| | Preparing a concert | Playgram and its **first performance date** (drives Up next) → program order → deliver parts by section (ZIP and emailed links) → export the program as JSON |
| | After the concert | Enter the concert (date, venue) → add recordings → Just performed |
| | Keeping the library clean | Reports (missing parts and PDFs, ACB annual report), enable/disable, recently updated |
| | Supporting data | Ensembles, genres, instruments, part types, paper sizes, sections, part collections: what each one is for and when to change it |
| Administration | Users and roles | Adding users, assigning roles, verification |
| | Settings and configuration | Settings page, `config.php` reference: `ORGNAME`, `ORGLOGO`, `ORGMAIL`, `ORGRECORDINGS`, `ORGTIMEZONE`, SMTP, `DOWNLOAD_TOKEN_EXPIRY_DAYS` |
| Installing | Requirements and installation | PHP and MySQL/MariaDB versions, Composer, web server, first admin user |
| | Demo database | Loading `setup/` demo data for evaluation |
| | Operations | Short summaries linking to `ops/runbooks/` (email delivery, chunked uploads) |
| Reference | Roles and permissions | One table of page × role, checked against the code |
| | Glossary | Playgram, part type, section, part collection, catalog number, enabled |
| | Program export format | JSON fields with an example (the input to the program-creation script) |
| | Troubleshooting | Only real, observed problems, each with a fix |

That's about 18 pages, each focused. A target length is 150–400 lines per
workflow page and shorter for reference pages.

## Theme and site mechanics

- **Switch from minima to *just-the-docs*.** It gives a left sidebar with
  nested sections, built-in search, and callouts, which suits 18 pages
  better than minima's header links. GitHub Pages' default build supports
  it as `remote_theme: just-the-docs/just-the-docs`, so no Actions workflow
  is needed.
- **Keep the current publishing setup:** build from `main` and `/docs`, base
  URL `/AllanaCrusis`.
- **Delete `docs/_site/`** from Git and add it to `.gitignore`.
- **Delete `docs/_layouts/default.html` and `docs/assets/main.scss`** unless
  something in them still needs to carry over.
- **Redirect old URLs** with `jekyll-redirect-from` (supported by Pages):
  `distribution.html` → Preparing a concert, `getting-access.html` →
  Signing in, and so on. A mapping table goes in the implementation PR.
- **Fix `_config.yml`:** remove the template comments and the placeholder
  author email.
- **Clean up the Gemfile:** use only `github-pages`, so the local build
  matches Pages.

## Screenshots

- Capture them with a headless-browser script (Playwright) against the demo
  database at a fixed tablet width, so they can be retaken after UI changes.
  Keep the script in `scripts/docs-screenshots/`.
- Use one folder, `docs/images/screenshots/`, and name files by page and
  state (for example, `home-librarian-up-next.png`).
- Keep only screenshots that a page actually references. Delete unused ones
  and the nested `docs/images/images/` folder.
- Every image gets alt text. Skip "Figure N" captions unless the text refers
  to them.

## Writing style

- Second person and present tense; tasks written as numbered steps.
- Sentence-case headings.
- Exact UI labels in bold, such as **Open the library** and **First
  performance date**.
- Each workflow page ends with "Next" links to related tasks.
- No marketing language inside the manual. The Home page can carry a short
  feature summary.

## Other files

- **`USER_GUIDE.md`:** replace with a two-line pointer to the published site.
- **`README.md`:** trim to the project intro, a screenshot, a feature list,
  quick installation, and links to the docs site and license. Detailed
  installation moves to the docs.
- **`docs/README.md`:** make it short contributor notes covering local
  preview (`bundle exec jekyll serve`), the screenshot script, and the style
  rules above.
- **`src/about.php`:** keep What's new and a short page guide, and link each
  entry to its docs page instead of repeating the instructions.

## Phases

1. **Skeleton.** Theme switch, `_config.yml`, navigation, empty pages,
   redirects, `_site/` removed. Publish it to confirm Pages builds it.
2. **Model page: "Preparing a concert."** Write it fully with screenshots
   and review it to set tone and depth.
3. **Librarian tasks.** The remaining four librarian pages.
4. **Everyone and admin pages.** Browsing and searching, Signing in, Users
   and roles, Settings and configuration.
5. **Installing and reference.** Requirements, demo database, operations,
   permissions table, glossary, program export, troubleshooting.
6. **Cleanup.** Delete the old pages, trim the README and `USER_GUIDE.md`,
   relink the About page, prune images.

Each phase is its own PR, so the live site stays usable between them.

## Verification

- Before publishing, confirm each page's claims against the code or the
  demo database, especially roles, permissions, and configuration names.
- Build the site locally with the `github-pages` gem and fix any warnings.
- Check links with `htmlproofer` or an equivalent, both internal links and
  image paths.
- Make sure every old URL either redirects or still resolves.
- Read each workflow page while doing the task in the demo, and fix any step
  that doesn't match.

## Open questions

- Should the docs site get its own short What's new or changelog page, or
  should that stay only in the About page and the GitHub releases?
- Should a public demo instance be linked from the docs, or is the demo
  database enough for evaluators?
- Do any current pages have outside links pointing at them that need to keep
  working beyond the redirects?
