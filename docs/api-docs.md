---
layout: default
title: "API Documentation"
---

# API Documentation

*Coming Soon*

AllanaCrusis API documentation will be available here for developers who want to integrate with the system or build custom tools.

## Available endpoints

### Program export

Exports a playgram (program playlist) as a printable concert program.

```
GET /index.php?action=fetch_program_export&id_playgram={id}&format=json|text
```

Implemented in `src/includes/fetch_program_export.php` and reached through the front controller like the other `fetch_` actions.

| Parameter | Required | Description |
|---|---|---|
| `id_playgram` | yes | ID of the playgram to export |
| `format` | no | `json` (default) or `text` |

**Access:** requires a logged-in session with the `librarian` or `administrator` role. Otherwise the endpoint returns `401` (not logged in) or `403` (insufficient role).

**Encoding:** responses are always UTF-8 (`Content-Type: ...; charset=UTF-8`), and JSON is not `\u`-escaped, so accented names such as composers' names are returned as-is.

**JSON response**

```json
{
  "success": true,
  "data": {
    "playgram": { "id_playgram": 12, "name": "Fall 2026", "description": "..." },
    "concerts": [
      { "date": "2026-11-08", "venue": "Performing Arts Center", "conductor": "A. Conductor", "notes": "..." }
    ],
    "items": [
      {
        "order": 1,
        "catalog_number": "M101",
        "title": "Title",
        "composer": "Composer",
        "arranger": null,
        "title_display": "Title",
        "composer_display": "Composer",
        "arranger_display": null,
        "editor": null,
        "duration_seconds": 245,
        "duration": "00:04:05",
        "description": "...",
        "program_notes": "..."
      }
    ]
  }
}
```

The stored fields (`title`, `composer`, `arranger`, `date`) keep the library's sort form ("Suppé, Franz von", "Rhapsody, A"). The `*_display` fields give the printed reading form ("Franz von Suppé", "A Rhapsody"); `arranger_display` is surname only, and each concert also has `date_display` ("Saturday, October 24"). `items` are ordered by `comp_order`. `program_notes` is the composition's `performance_notes` field. Concerts are ordered by date.

**Text response**

The playgram name and description, then one line per concert (`date — venue — Conductor: name`) with its notes. Then one line per piece in program order, using the display forms, followed by the piece's program notes and a blank line:

```
Title — Composer, arr. Arranger
Program notes for the piece.
```

The composer and arranger parts are omitted when empty.

**Errors:** `400` invalid or missing `id_playgram` or unknown `format`; `404` playgram not found. JSON errors have the form `{"success": false, "message": "..."}`; text errors are plain text.

## Planned API features

- **REST API**: JSON endpoints for all major functions
- **Authentication**: Token-based API access
- **Webhooks**: Event notifications for system changes
- **SDKs**: Client libraries for popular programming languages

## Current integration options

While the formal API is in development, you can:

1. **Database Access**: Direct database queries for read operations
2. **File System**: Access to uploaded files and exports
3. **Custom Extensions**: Modify the existing PHP codebase

For more information about current integration possibilities, contact your system administrator.

---

*This documentation will be updated as the API development progresses.*