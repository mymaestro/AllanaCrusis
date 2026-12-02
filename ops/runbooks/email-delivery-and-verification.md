# Email delivery and verification

## Outbound email

Email is sent through the shared `f_sendEmail()` helper. By default, the
application uses PHP `mail()`. To use authenticated SMTP, configure the
`MAIL_SMTP_*` constants in the server's `config/config.php`; keep credentials
out of source control. The available settings and provider examples are in
`config/config.example.php`.

When SMTP is configured, production deployments need Composer dependencies
installed (`composer install --no-dev`). A configured SMTP transport that
cannot load PHPMailer or connect to its server fails and is logged; it does
not silently fall back to `mail()`.

After changing mail configuration, verify delivery using an appropriate test
account and check application logs for the transport and result.

## Part-delivery resends

The CLI resend tool is `scripts/parts_resender.php`. Run it from the application
root and review its options with:

```bash
php scripts/parts_resender.php --help
```

Use `--dry-run` to validate a resend before sending. When resending from an
existing token, the default is to create a fresh token; `--reuse-token` is only
for an existing token that is still unused and unexpired.

## Registration email verification

Pending registrations are stored in `password_reset` with
`request_type='email_verification'`. Verification links expire after one hour.
The cleanup script also removes expired password-reset requests.

Run cleanup periodically; a daily cron job is suitable:

```cron
0 2 * * * /usr/bin/php /absolute/path/to/AllanaCrusis/scripts/cleanup_verification.php
```

Use the PHP executable and absolute application path for the server. Confirm
the job's output and application logs after setup.

To check pending requests without retrieving token data, an operator with
database access can run:

```sql
SELECT request_type, COUNT(*) AS pending
FROM password_reset
WHERE password_reset_expires >= UNIX_TIMESTAMP()
GROUP BY request_type;
```
