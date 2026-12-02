# Part distribution direction

**Status:** Drupal-first section access is the current direction. Keep
AllanaCrusis tokenized ZIP delivery available for exceptions and transition
needs. No application rewrite is planned for this change.

## Goal

Members should find the materials for their assigned section in Drupal after
signing in. Librarians should publish section materials once, rather than send
individual links for routine distribution.

AllanaCrusis remains the system of record for compositions, parts, playgrams,
and section definitions. Publishing to Drupal is an operational workflow, not
an automatic synchronization feature.

## Current AllanaCrusis fallback

- The part-delivery page generates section ZIPs for a selected playgram from
  the PDFs currently on file. Parts without PDFs are not included.
- Part delivery is librarian-only and covers all enabled sections. Section
  leaders and members get section access through Drupal, not AllanaCrusis
  (an earlier, unfinished section-leader mode was removed in Dec 2026).
- Email links use one-time download tokens, require a confirmation action, and
  expire according to `DOWNLOAD_TOKEN_EXPIRY_DAYS` (default: five days).
- ZIP downloads stream the file and support HTTP byte ranges, including large
  archives. This is separate from chunked uploading of part PDFs.
- Token reporting, cleanup, and a CLI resend workflow are available for
  support cases.

Implementation and operations:

- [Part delivery page](../src/part_delivery.php)
- [Secure ZIP download handler](../src/download_token.php)
- [Token resend script](../scripts/parts_resender.php)
- [Email delivery runbook](../ops/runbooks/email-delivery-and-verification.md)
- [Upload runbook](../ops/runbooks/chunked-uploads.md) (uploads only)

## Drupal-first operating model

1. Maintain the canonical section list in AllanaCrusis and mirror the active
   sections as Drupal groups.
2. Assign each member to the appropriate section group through the current
   Drupal membership process.
3. Store distributed files using Drupal's private file scheme and publish
   them through content restricted to the appropriate group.
4. Link members to their Drupal section area for routine access.
5. Use AllanaCrusis tokenized ZIP delivery for exceptions until the Drupal
   workflow covers them.

This plan does not assume automatic file transfer or account synchronization
between the applications.

## Revalidate before rollout

The earlier Drupal checks were against `acwe-dev` in July 2026 and should be
treated as historical, not as evidence of the current production configuration.
Before relying on the workflow, verify:

- Private file storage is enabled for the relevant content.
- Group membership actually controls access to the files, not only to the
  page linking to them.
- Section groups and member assignments match the current roster.
- Librarians can publish, replace, and remove files without exposing public
  URLs.
- A member of one section cannot retrieve another section's files, including
  through a direct URL.

## Acceptance criteria

- Members can find and download current materials for their assigned section
  after signing in.
- A member outside a section cannot access its files.
- A librarian can publish routine section materials without sending
  per-recipient links.
- The AllanaCrusis fallback remains documented and usable for cases not yet
  supported by Drupal.

## Deferred

Do not add OTP gates, trusted-device cookies, link-reuse changes, device
handoff flows, or expiry reminders as part of this direction. Reconsider those
only if current support evidence shows the fallback token workflow needs them.

For the current user-facing replacement-link guidance, see
[distribution help](../docs/distribution.md).
