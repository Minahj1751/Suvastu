# Email / SMTP Setup & Troubleshooting

All outbound mail (landowner notifications, OTP codes, password-change notices)
goes through **PHPMailer over authenticated SMTP with TLS**. PHP `mail()` is not
used for application mail.

## Configuration (.env)

```
SMTP_HOST=smtp.yourdomain.com     # e.g. mail.yourdomain.com
SMTP_PORT=587                    # 587 = STARTTLS, 465 = SSL
SMTP_ENCRYPTION=tls              # tls | ssl | none (none only for local relay)
SMTP_USERNAME=you@yourdomain.com
SMTP_PASSWORD=your-mailbox-password
SMTP_FROM_EMAIL=noreply@yourdomain.com   # should match the authenticated mailbox/domain
SMTP_FROM_NAME="Suvastu Real Estate"
MAIL_RECIPIENT=admin@yourdomain.com      # where enquiries + OTPs go
```

On cPanel shared hosting the simplest option is usually the **local mailbox**:
create `noreply@yourdomain.com` in cPanel → Email Accounts, then use
`smtp.yourdomain.com:587` with those credentials.

## Test procedure

1. CLI (SSH): `php tools/send-test-mail.php you@example.com`
2. No SSH: temporarily create `public/mail-test.php` that calls
   `Mailer::send($to, 'test', '<p>hi</p>')`, run once, delete the file.
3. Check `app/storage/logs/app-YYYY-MM-DD.log` for `SMTP send failed` entries —
   the log contains the PHPMailer error (credentials are never logged).

## Deliverability: SPF, DKIM, DMARC

Successful SMTP acceptance **does not guarantee inbox placement**. To reduce
spam-foldering for `yourdomain.com`:

- **SPF** — publish a TXT record authorizing your mail server:
  `v=spf1 +a +mx include:_spf.yourhost.com ~all` (use the exact include your
  host provides; cPanel → Email Deliverability can generate it).
- **DKIM** — enable in cPanel → Email Deliverability → "Authenticate" for the
  domain; the panel publishes the DKIM TXT record automatically.
- **DMARC** — publish `_dmarc.yourdomain.com` TXT, e.g.
  `v=DMARC1; p=none; rua=mailto:dmarc@yourdomain.com` (start with `p=none`,
  tighten later).

Without these, OTP/reset emails may land in spam even though SMTP succeeded.

## Troubleshooting

| Symptom | Likely cause |
|---|---|
| `SMTP send failed` / auth error | Wrong username/password, or host requires SSL on 465 instead of TLS on 587 — try `SMTP_ENCRYPTION=ssl`, `SMTP_PORT=465` |
| Connection timeout | Host blocks outbound 587/465 — ask host to open it, or use the host's local relay (`localhost:25`) |
| Mail sent but in spam | Missing SPF/DKIM/DMARC; `From` domain differs from authenticated domain |
| OTP never arrives | Check `MAIL_RECIPIENT`/account email; check logs; rate limit may have throttled requests |
| Works locally, fails on host | Host SMTP restrictions; some hosts require their own smarthost settings |
