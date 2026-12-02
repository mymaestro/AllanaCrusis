# Recording storage planning

**Status:** Options under consideration; no cloud provider selected
**Scope:** Audio recordings managed by AllanaCrusis. Part PDFs and other
documents are out of scope.

## Goal

Preserve the current recording intake and catalog workflow while choosing a
reliable, manageable location for the canonical audio files. This is an archive
decision, not a plan to turn AllanaCrusis into a public streaming platform.

## Current implementation

- The example configuration sets `ORGPUBLIC` to
  `../../public/files/recordings/` and `ORGRECORDINGS` to the corresponding URL
  prefix.
- `../src/includes/insert_recordings.php` stores uploaded recordings in a
  date-based directory under `ORGPUBLIC`.
- The `recordings.link` database column is documented as holding a URL or path.
  The current application reads that value for playback.
- Recording upload and metadata processing are handled in the application.
  Existing files and database references must remain usable during any
  migration.

The current local path and playback behavior are the baseline. Moving files to
a cloud provider would require application changes; the app does not currently
have a provider abstraction or cloud-storage integration.

## Principles and scope

- AllanaCrusis remains the intake and cataloging system.
- Preserve embedded audio metadata written during upload.
- Keep the archival master separate from public-facing video or YouTube
  exports.
- Do not assume that a cloud provider is a media CDN.
- Preserve existing playback and access behavior unless an access change is
  explicitly chosen.
- Keep local storage as a valid option when it meets backup, access, and
  operational needs.
- Do not migrate or delete original files until the new storage and rollback
  paths have been verified.

## Options

| Option | Best fit | Benefits | Trade-offs |
|---|---|---|---|
| Local storage | Self-hosted deployment with a reliable backup plan | Simplest, no vendor dependency, direct fit with current code | Durability and recovery depend on local operations; current app is coupled to file paths |
| Google Drive Shared Drive | Organization already using Google Workspace and prioritizing shared administration | Familiar collaboration tools, managed storage, lower infrastructure burden | Requires Drive API integration and quota/rate-limit planning; not a CDN |
| Amazon S3 | Organization with AWS support and a need for lifecycle and infrastructure controls | Object-storage controls, versioning/lifecycle options, automation potential | More setup and ongoing administration; playback delivery still needs a design |

No option is selected yet. Drive and S3 should be treated as alternatives, not
parallel migration targets. Prefer local storage if it meets the organization's
archive and recovery requirements.

## Requirements common to any option

1. Keep file metadata and catalog records consistent. Record enough information
   to locate each file and identify its provider without relying on a
   provider-specific public URL as the only reference.
2. Decide whether playback remains directly accessible through the existing
   URL/path model or moves behind an application-controlled endpoint. Validate
   playback, including seeking/range requests, before choosing a cloud design.
3. Ensure credentials are least-privilege and stored outside source control and
   the web root.
4. Document backup, recovery, retention, access, and deletion procedures.
5. Keep migration repeatable and report successes, failures, and files that
   need manual attention.

Provider metadata such as `storage_provider`, `storage_object_id` or object
key, and `storage_path` may be needed. Treat these as schema candidates, not an
approved migration: first determine whether the existing `recordings.link`
field can represent the chosen design without ambiguity.

## Provider-specific considerations

### Google Drive

- Use a Shared Drive dedicated to the archive and grant a service account only
  the access it needs.
- Keep credentials outside the web root.
- Validate API quotas, upload/resume behavior for large files, and playback
  range support before committing to this option.
- Avoid depending on public Drive links as the application's permanent
  playback interface.

### Amazon S3

- Use a private bucket with least-privilege IAM access.
- Choose a stable object-key convention and decide whether versioning and
  lifecycle rules are appropriate for the archive.
- Estimate storage, request, and transfer costs.
- Validate application-mediated playback or another approved delivery method,
  including range requests. S3 alone is not a public media CDN.

## Decision inputs still needed

- Current archive size, file count, growth rate, and backup/recovery needs.
- Whether the organization has Google Workspace/Google for Nonprofits or AWS
  administration available.
- Expected playback audience and whether recordings are intended to be public,
  authenticated, or otherwise restricted.
- Expected playback traffic and any performance requirements.
- Acceptable monthly cost and ongoing maintenance effort.
- Whether cloud storage would be a copy/backup or the canonical archive.

## Recommended sequence

1. Inventory local recordings and database links. Record missing files,
   duplicates, total size, and formats.
2. Confirm the decision inputs above and choose one provider, or retain local
   storage.
3. Prototype with a small set of non-production recordings. Test upload,
   metadata preservation, playback, seeking, access behavior, and recovery.
4. Design the smallest compatible database and application changes. Keep
   provider-specific code out of upload, catalog, and playback pages where
   practical.
5. Back up the database and local files. Run an idempotent dry-run migration,
   then copy a pilot batch and verify file checksums and playback.
6. Cut over only after acceptance checks pass. Retain the local originals and
   a documented rollback path through an agreed observation period.
7. Remove or archive local copies only after explicit sign-off and a successful
   recovery test.

## Acceptance checks before cutover

- Every migrated database reference resolves to the intended audio file.
- File checksums match the source, and embedded metadata remains intact.
- Playback works in the application, including seeking where supported.
- Access behavior matches the approved policy.
- Failed or skipped files are clearly reported and can be retried safely.
- Backup and rollback procedures have been tested.

## Related implementation references

- Current path configuration: `../config/config.example.php`
- Recording upload and metadata handling: `../src/includes/insert_recordings.php`
- Recording catalog schema: `../setup/allanaCrusis-core.sql`
