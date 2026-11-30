# FeeXRay
A fee transperency web app for investors based in Canada and US. Built with PHP, MySQL, HTML5, CSS and Javascript

Use `public/` as the web document root.

## Password reset email

For an existing database, apply `database/migrations/002_password_resets.sql`. New installations get the table from `database/schema.sql`.

Set `APP_URL` in `.env` to the app's public HTTPS URL (HTTP is accepted on localhost for development). Set `RESET_FROM_EMAIL` to the verified sender address for your mail provider.

For Mailjet, run `composer install` and set `MAILJET_API_KEY` and `MAILJET_SECRET_KEY` in `.env`. `MAILJET_SENDER_NAME` is optional and defaults to FeeXRay. The sender address must be verified for that Mailjet account. Keep the credentials in `.env` and use placeholders in `.env.example`.

When both Mailjet keys are empty, FeeXRay uses the PHP web runtime's `mail()` transport. On XAMPP for Windows, configure `SMTP` and `smtp_port` in `php.ini` for a relay that accepts PHP's connection, then restart Apache. A local mail catcher can receive these emails during development.
