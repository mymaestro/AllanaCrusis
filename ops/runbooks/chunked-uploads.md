# Chunked uploads

This runbook covers uploading part PDFs and recording files. It does not cover
downloading generated distribution ZIPs; those use the secure download handler.

## Configuration

Chunk-upload settings are read from the database `config` table when available.
Administrators can update them on the Settings page. Fallbacks in
`config/config.php` and `config/config.example.php` are:

| Setting | Fallback | Purpose |
|---|---:|---|
| `CHUNKED_UPLOAD_ENABLED` | `true` | Enables the chunked uploader |
| `CHUNK_SIZE_MB` | `2` | Size of each request chunk |
| `CHUNKED_UPLOAD_THRESHOLD_MB` | `7` | Files larger than this use chunking |

Values loaded from the database are clamped by the application. Configure
chunk size and threshold to fit the PHP and web-server request limits for the
deployment. Check the PHP configuration used by the web application; command
line PHP may use different settings. Also account for available temporary disk
space.

## How uploads work

The browser uploader in `public/js/chunked-upload.js` sends chunks to
`/index.php?action=upload_chunk`. The handler stores them below
`sys_get_temp_dir()/allanacrusis_uploads/`, assembles the file, and the normal
part or recording handler processes it.

## Troubleshooting

- Check the browser's Network panel for failed requests to
  `/index.php?action=upload_chunk`.
- Check application, PHP, and web-server logs for the corresponding request.
- Confirm the PHP worker can write to the system temporary directory and that
  the filesystem has enough free space.
- Check request-size and timeout limits at PHP and any web-server or proxy
  layer.
- Test both a file below the configured threshold and one above it on a
  non-production instance. Confirm the saved file opens or plays correctly.

Chunk files are removed after assembly. Do not remove temporary upload
directories while uploads may be active. If temporary storage needs cleanup,
identify stale upload directories first and confirm no active upload is using
them.
