<!-- Copyright (c) 2026 Cass -->
# Acronym glossary

Every acronym and initialism used in Firefly III's first-party code (`app/`, `config/`, `database/`, `routes/`, `resources/views/`, `resources/assets/`, `public/v1/js/ff/`, `tests/`), including identifiers, constants, comments and log messages. Vendored third-party libraries are not included.

"Code form" shows how the acronym appears in the code.

## Finance and banking

| Acronym | Meaning | Code form |
|---|---|---|
| AB | Available budget | `AB` in comments and log messages, `abRepository` |
| BIC | Bank Identifier Code (SWIFT code) | `BIC` account meta field |
| CC | Credit card | `validCCFields`, `cc_type`, `cc_monthly_payment_date` |
| CL | Credit liability (a liability where money is owed to the user) | `CL data` in `AccountFactory` logs |
| EOM | End of month | `daysUntilEOM`, `diffEOM`, `nextUntilEOM` |
| EUR / USD / CHF / UAH | ISO 4217 currency codes: euro, US dollar, Swiss franc, Ukrainian hryvnia | seeders, tests, examples |
| IB | Initial balance | `IB account` in `AccountServiceTrait` logs |
| IBAN | International Bank Account Number | `iban` column, `$iban`, `SEARCH_IBAN` |
| LC | Liability credit | `validateLCSource`, `validateLCDestination` |
| MTD / QTD / YTD | Month to date / quarter to date / year to date | `mtd()`, `ytd()`, period selectors |
| OB | Opening balance | `validOBData`, `OBValidation`, `validateOBSource`, `deleteOBGroup` |
| SEPA | Single Euro Payments Area | `sepa_*` transaction meta fields |
| SEPA BATCH ID | SEPA batch identifier | `sepa_batch_id` |
| SEPA CC | SEPA clearing code | `sepa_cc` |
| SEPA CI | SEPA creditor identifier | `sepa_ci` |
| SEPA CT ID | SEPA end-to-end identifier (credit transfer ID) | `sepa_ct_id` |
| SEPA CT OP | SEPA opposing account identifier | `sepa_ct_op` |
| SEPA DB | SEPA mandate identifier (direct debit) | `sepa_db` |
| SEPA EP | SEPA external purpose | `sepa_ep` |

## Firefly III internal names

| Acronym | Meaning | Code form |
|---|---|---|
| ALE | Audit log entry | `ALERepository`, `ALERepositoryInterface` |
| CLI | Command-line interface | `JournalCLIRepository`, `CLIToken` |
| FF / FF3 | Firefly III | `FF_VERSION`, `FF_BUILD_TIME`, `FF_IS_DEVELOP`, `FF3_FROM` |
| ID | Identifier | `$id`, `accountId`, `user_group_id` |
| CRUD | Create, read, update, delete | comments, e.g. "Moved here from account CRUD" |

## Web, API and security

| Acronym | Meaning | Code form |
|---|---|---|
| 2FA / MFA | Two-factor / multi-factor authentication | `enabledMFA`, `enableMFA`, `2FA` |
| API | Application programming interface | `app/Api`, `withAPIInformation`, `JournalAPIRepository` |
| CORS | Cross-Origin Resource Sharing | `config/cors.php` |
| CSP | Content Security Policy | `$csp`, `disableCSP` |
| CSRF | Cross-site request forgery (token) | `CSRF` in middleware and views |
| CSS | Cascading Style Sheets | assets, comments |
| DOCTYPE | Document type declaration | HTML views |
| HTML | HyperText Markup Language | `$html`, views |
| HTTP | Hypertext Transfer Protocol | `HTTP_*` server variables, `SENTRY_TRACE_HTTP_CLIENT_REQUESTS_ENABLED` |
| IP | Internet Protocol (address) | `$ip`, `NewIPAddressWarningMail` |
| JS | JavaScript | `escape_for_js`, asset paths |
| JSON | JavaScript Object Notation | `$json`, `JSON_THROW_ON_ERROR` |
| LDAP | Lightweight Directory Access Protocol | `User.php`, LDAP configuration migration |
| MIME | Multipurpose Internet Mail Extensions (file type) | `$mime`, attachment `mime` column |
| OAuth | Open Authorization | `OAuthController`, `OAuthKeys`, `OAuthServerException` |
| RFC | Request for Comments (internet standard) | comments citing RFCs |
| RSA | Rivest–Shamir–Adleman (public-key cryptography) | OAuth key generation in `InstallController`, `CreateStuff` |
| SHA | Secure Hash Algorithm | `SHA-1` in `register.js`, hashing |
| SSL | Secure Sockets Layer (now TLS) | database and mail config |
| UA | User agent | `X-UA-Compatible` meta tag |
| UI | User interface | comments |
| URI / URL | Uniform Resource Identifier / Locator | `$uri`, `$url`, `APP_URL`, `REQUEST_URI` |
| UUID / GUID | Universally / globally unique identifier | `$uuid`, `$guid` |
| XML | Extensible Markup Language | `phpunit.xml`, XML output |
| XSS | Cross-site scripting | `SecureHeaders` middleware, `AttachmentController` |

## Data, storage and infrastructure

| Acronym | Meaning | Code form |
|---|---|---|
| ASC / DESC | Ascending / descending sort order | `orderBy(..., 'ASC')` |
| AWS / SQS | Amazon Web Services / Simple Queue Service | `AWS_*` and `SQS_SUFFIX` keys in `config/queue.php` and `config/cache.php` |
| CSV | Comma-separated values | `$csv`, export |
| DB | Database | `DB::`, `DB_CONNECTION` |
| DIR | Directory | `__DIR__`, `DIRECTORY_SEPARATOR` |
| DSN | Data source name (connection string) | `$dsn` |
| ENV | Environment | `.env`, `APP_ENV` |
| EOL | End of line | `PHP_EOL` |
| GMT / UTC / TZ | Greenwich Mean Time / Coordinated Universal Time / time zone | date handling, `TZ` |
| MB / GB | Megabyte / gigabyte | file-size formatting |
| OS | Operating system | debug page |
| PDO | PHP Data Objects (database driver layer) | `$pdo`, `PDO::ATTR_*` |
| PGSQL | PostgreSQL | `PGSQL_SCHEMA` |
| PHP | PHP: Hypertext Preprocessor | `PHP_EOL`, `PHP_SAPI` |
| PSR | PHP Standards Recommendation | `@PSR12` rule set in `.ci/php-cs-fixer` |
| SAPI | Server API (how PHP is run) | `PHP_SAPI` |
| SQL | Structured Query Language | `SQL` comments, `SENTRY_BREADCRUMBS_SQL_QUERIES_ENABLED` |
| TXT | Plain text | file extensions |
| UTF | Unicode Transformation Format (UTF-8) | `UTF-8` encoding |

## Locale and formatting

| Acronym | Meaning | Code form |
|---|---|---|
| LC_ALL / LC_MONETARY / LC_TIME | POSIX locale categories | `setlocale(LC_*)` |
| en_US, en_GB, nl_NL, uk_UA, … | Language and country locale codes (ISO 639 + ISO 3166) | `resources/lang/*`, moment locales |
| YYYY, MM, DD, HH | Year, month, day, hour placeholders in date formats | date-format strings |
| `\QQ` | Quarter number in Carbon date formats | `Navigation::preferredCarbonFormatByPeriod` |
| W3C | World Wide Web Consortium (date format, HTML doctype) | `toW3CString`, mail layout doctype |

## Code quality tools

| Acronym | Meaning | Code form |
|---|---|---|
| FIXME / TODO | Markers for known issues and pending work | comments |
| NPath | NPath complexity (number of execution paths) | `@SuppressWarnings("PHPMD.NPathComplexity")` |
| PHPMD | PHP Mess Detector | `@SuppressWarnings("PHPMD.*")`, `.ci/phpmd` |

## Control characters

`ACK`, `BEL`, `DC1`–`DC4`, `DEL`, `EM`, `ETB`, `NAK`, `SUB`, `SYN` and `FEFF` (the byte-order mark) are ASCII and Unicode control-character names. They appear in the string-sanitising helpers in `app/Helpers/Functions/helpers.php`.
