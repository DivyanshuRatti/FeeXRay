# FeeXRay

FeeXRay is an educational web app that shows how investment fund fees affect a portfolio. Investors enter their holdings, see their estimated annual fees in Canadian dollars, and compare long-term balances at different fee rates. The app uses PHP, MySQL or MariaDB, HTML, CSS, and JavaScript.

## Installation

The steps below use PowerShell and a standard Windows XAMPP installation. You need Git, PHP 8.2 or later with `pdo_mysql`, a running MySQL or MariaDB server, and Composer. Add PHP and Composer to your PATH.

1. Clone the repository and install dependencies.

   ```powershell
   git clone https://github.com/DivyanshuRatti/FeeXRay.git
   cd FeeXRay
   composer install
   Copy-Item .env.example .env
   ```

2. Start MySQL in the XAMPP Control Panel. For a fresh database, import the schema and the 40-fund catalog from the repository root.

   ```powershell
   Get-Content -Raw -Encoding UTF8 database/schema.sql, database/seed.sql |
       & 'C:\xampp\mysql\bin\mysql.exe' --user=root --default-character-set=utf8mb4
   ```

   If your database account has a password, add `--password` to the command to prompt for it. Set `DB_HOST`, `DB_PORT`, `DB_USER`, and `DB_PASS` in `.env` to match your setup. The import creates a database named `feexray`, which matches the default `DB_NAME`. If you already have a FeeXRay database, review the [migrations](database/migrations) and apply the ones pending for your installation.

3. Start the PHP development server. Open [http://localhost:8000](http://localhost:8000) in your browser.

   ```powershell
   php -S localhost:8000 -t public
   ```

   If you use Apache instead, set its document root to the repository's `public/` directory.

### Password reset email

To enable password reset emails locally, set `APP_URL=http://localhost:8000` in `.env` and set `RESET_FROM_EMAIL` to a sender address accepted by your mail provider. Use your site's HTTPS address for a hosted installation. On older databases, apply [the password reset migration](database/migrations/002_password_resets.sql) to create the reset table.

For Mailjet, configure `MAILJET_API_KEY` and `MAILJET_SECRET_KEY` and verify the sender address in your Mailjet account. The optional `MAILJET_SENDER_NAME` defaults to FeeXRay. Keep credentials in `.env` and use placeholders in `.env.example`.

With both Mailjet keys blank, the app uses PHP's `mail()`. On Windows, set `SMTP` and `smtp_port` in `php.ini` to a relay or local mail catcher that accepts PHP's connection, then restart your PHP server.

## Usage

1. Create an account, sign in, and add a portfolio such as a TFSA.
2. Open the portfolio and choose **Add holding**. Search by fund name or ticker, filter by provider or asset class, and sort by name or MER. For a fund outside the catalog, enter its name and MER manually.
3. Try adding `$10,000` of XBB. At the catalog MER of `0.10%`, its estimated first-year fee is `$10.00`. The dashboard also shows your weighted MER, holding allocation, and cumulative fee estimates.
4. Open **Saved projections** to compare ending balances. Enter the number of years and the assumed annual return before fees, then save the scenario. From the dashboard, choose **Preview report** and **Print / Save PDF** to export a portfolio summary through your browser.

Projections are educational estimates. They assume constant returns and fee rates, with no deposits or withdrawals.

Fund data comes from [Vanguard Canada](https://www.vanguard.ca/en/product) and [BlackRock Canada](https://www.blackrock.com/ca/investors/en/products/product-list).

## Contributing

Report bugs or propose changes through [GitHub Issues](https://github.com/DivyanshuRatti/FeeXRay/issues). Include the steps to reproduce, what you expected, and your PHP and database versions.

1. Fork and clone the repository, then create a branch for your change with `git switch -c fix/describe-change`.
2. Run the syntax checks below. The JavaScript check requires Node.js.
3. Test the affected workflow locally. For changes to portfolio or holding forms, sign in with a test account and verify the create, view, edit, and delete flows.
4. Push your branch and open a pull request against `main`. Describe what you changed, how you tested it, and any database migration it requires.

```powershell
git ls-files '*.php' | ForEach-Object { php -l $_; if ($LASTEXITCODE -ne 0) { throw "PHP syntax check failed for $_" } }
git ls-files '*.js'  | ForEach-Object { node --check $_; if ($LASTEXITCODE -ne 0) { throw "JavaScript syntax check failed for $_" } }
```

## License

License terms for FeeXRay are currently unspecified. Contact the project maintainers about permission to reuse or redistribute the code.
