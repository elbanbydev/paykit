# Changelog

All notable changes to Paykit (called Tahseel up to 0.4.0) are documented here. This project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

Nothing yet.

## [0.8.10] - 2027-01-02

### Security

- **The audit page said the dependency set had no advisories. Running the check found eleven.** `composer audit` in this repository on Jan 2, 2027 reported advisories in `symfony/http-foundation`, `symfony/http-kernel`, `symfony/mime`, `symfony/mailer`, `symfony/routing`, `symfony/error-handler`, `guzzlehttp/guzzle`, `league/commonmark`, `nesbot/carbon`, `egulias/email-validator` and `nette/utils`, several of them high. All eleven are transitive runtime dependencies of the `illuminate/*` components rather than anything Paykit pins itself, every one had a patched release, and a fresh resolution now reports none with or without `--no-dev` - but the page's claim was stronger than the package can make, because this repository commits no lock file and has no pinned set to speak for. It says what is actually checked now, and where. `docs/security-audit.md` records the count, the packages and the versions, English and Arabic.

### Added

- **`composer audit` now runs in CI, in a job called `Dependency advisories`, on a fresh resolution of the requirements.** It ran nowhere before: `tests/Feature/SecurityAttackTest.php` had a skipped test whose message read "Run `composer audit` in CI; it needs the network and is covered there", and `ci.yml` had no such step - so the page kept a clean result from Dec 16 while a batch of Symfony and Guzzle advisories landed in between. The skip is now a test that reads the workflow and both audit pages and fails if the job disappears, and `CiClaimsTest` holds both READMEs to the new job.

### Fixed

- **Two claims on the audit page now point at the tests that carry them.** The currency-scale line said the inbound half lived in `CurrencyScaleTest.php`; it is in the Tap and MyFatoorah gateway tests, and the page names them now. And the uploads line says a proof is stored under a UUID with the guessed extension - true in the code, pinned by no test until `ManualPanelTest` started asserting the stored filename.

## [0.8.9] - 2026-12-31

### Changed

- **The Tabby section now says what Tabby needs before it will take a payment.** Three things were true in the driver and missing from the page: `createPayment()` refuses before any request leaves your app unless the buyer has a name, an email and a mobile number; a session Tabby's pre-scoring rejects comes back with no checkout URL and the driver raises a `GatewayException` carrying Tabby's own reason, so a decline can happen before the customer ever sees a page; and every session is sent with a `shipping_address` (Dubai / Dubai / 00000 until the three `TABBY_SHIPPING_*` values are set) and with `tax_amount`, `shipping_amount` and `discount_amount` fixed at `0.00`, so a price that has to be split into a separate tax or shipping line is not expressible today. The optional settings Tabby reads are listed, and the buyer-history defaults that feed Tabby's score (`registered_since` 2020-01-01, `loyalty_level` 0) are named as defaults instead of left to be discovered. English and Arabic.

### Added

- `tests/Feature/TabbyEnvKeysDocumentedTest.php` walks the `tabby` block in `config/paykit.php` and requires every `TABBY_*` key the config reads to appear in the Tabby section of both READMEs, and holds the buyer fields `createPayment()` refuses without to the exceptions the driver throws.

- `tests/Feature/DocsLinksTest.php` checks every markdown file a reader can open, English and Arabic: a relative link has to resolve to a file that exists, an `#anchor` link has to resolve to a heading in its target, and a path written in backticks has to name a real file. On Dec 29 a pointer in troubleshooting sent readers to a section that did not exist and nothing noticed for weeks - a broken markdown link would at least have shown as a dead link, but the rot that bit here was prose, so both shapes are checked now. Nothing in the docs was broken when this was added; it is the guard, not a fix.

### Fixed

- **The changelog had two `## [Unreleased]` headings and, in fifteen released sections, a "Nothing yet." line above real entries.** The placeholder is meant to say "no entries yet" and was never removed when the entries arrived, so released sections read as if nothing shipped. The placeholders are gone, and `tests/Feature/ChangelogStructureTest.php` now refuses a second Unreleased heading, a placeholder sitting above entries, a section with no entries and no placeholder, and version headings out of order.

## [0.8.8] - 2026-12-29

### Fixed

- **The troubleshooting page sent people debugging a Paymob HMAC to a field list that was not there.** Its entry says "concatenated over Paymob's 20 signed fields in Paymob's order; `docs/sandboxes.md` shows the exact field list" - and that page had test cards and nothing else. The list is now in the Paymob section of `docs/sandboxes.md`, English and Arabic, in the order the driver signs them, including Paymob's own spelling of `error_occured` with a note that it is theirs. That is the difference between a five-minute fix and an afternoon for anyone whose digest never matches.

### Added

- `tests/Feature/PaymobHmacFieldsDocumentedTest.php` compares the documented list to `PaymobSignature::FIELDS` in both languages, in order. Paymob is one of only two drivers that has run against the real service, so its HMAC recipe is the one a merchant is most likely to be debugging when they open that page.

## [0.8.7] - 2026-12-28

### Added

- **Troubleshooting now answers the three questions the new `paykit:check` warnings raise.** A warning that says "add a throttle" or "point this at a persistent store" leaves a merchant with the next question unasked, so the page now has entries for: callbacks that stop arriving after a throttle is added (a limit too tight for the peak answers 429 and the gateway retries or gives up - count a busy hour and set the limit above it); the same callback dispatched twice or an old one overwriting newer state (the dedupe and ordering store is a cache store, `array` and `null` forget between requests, and `file` on several servers keeps one memory per server); and `paykit:check` reporting that the manual panel has no CSRF token (put the `web` group back on `paykit.drivers.manual.panel.middleware`). English and Arabic.

## [0.8.6] - 2026-12-27

### Fixed

- **Two of `paykit:check`'s warnings named a problem without naming the setting to change.** A gateway URL over plain HTTP said which URL and which driver but not where it is set, and the public-disk warning for manual receipts said "use a private disk" without saying which key. Both now name it - `paykit.drivers.<driver>.<key>` and `paykit.drivers.manual.proof.disk` - so a merchant reading the block in a deploy log knows what to edit without going back to the docs.

### Added

- `tests/Feature/CheckCommandTest.php` now reads all seven warnings as a set: one test configures every problem at once and asserts all seven fire, and another fails if any warning stops naming the setting to change. The warnings were added one at a time, by different sessions, and nothing had ever looked at them together.

## [0.8.5] - 2026-12-26

### Added

- **`paykit:check` now warns when the manual panel is registered without the `web` middleware group.** The panel's approve, reject and reopen forms are ordinary POSTs, and without `web` there is no CSRF token on them: a signed-in reviewer could be made to submit one from another site. The audit has listed that as residual risk since the panel existed, with the honest note that the package cannot stop an application from replacing the middleware list - this is the half a command can see. The warning names the middleware actually configured and says what to add. It only fires when the panel is enabled and an ability is named, because without both of those the routes are not registered at all. Warning only, as always: `paykit:check` still exits 0.

## [0.8.4] - 2026-12-25

### Fixed

- **The Capture section said Paymob was the only driver that could capture, and it is not.** It read "Paymob is the only driver that documents it" and then "every other driver refuses - `Paykit::capture()` raises `UnsupportedOperationException` for Kashier, Fawry and Geidea", naming three drivers as though they were all the rest. `SupportsCapture` is implemented by Paymob, **PayPal** and **Tabby**, the table's own Capture column says so, and the PayPal section already showed a working capture call. A merchant on PayPal or Tabby would have read the section and concluded capture was not available to them. The section now names all three, keeps Paymob's card-authorization limits, and adds what each of the other two does: PayPal captures the whole approved order and refuses an amount rather than silently capturing everything; Tabby takes an optional amount and sends `reference_id: capture-{transactionId}` so a retried capture stays one capture. The remaining 24 drivers are described as the remaining 24, with Square, Klarna and Tamara named as drivers whose capture this package does not wrap. English and Arabic.

### Added

- `tests/Feature/ReadmeCapabilityClaimsTest.php` now holds the prose to the same contracts as the table: every driver that implements `SupportsCapture` has to be named in the section that explains capture, in both languages. The table was pinned and the prose beside it was not, which is how the two came apart.

## [0.8.3] - 2026-12-24

### Added

- **The quickstart now covers refunds.** It went install, configure, first payment, callbacks - and then jumped to the manual driver, so a shop following it to take money had nothing on giving it back. The new step shows `Paykit::refund()` for a full refund and a partial one, says which id addresses it (the transaction id from the callback, or the order id from the session), that `pending()` is a real answer because many gateways confirm asynchronously through `PaymentRefunded`, that Paykit does not cap a partial amount for you and a gateway refuses one larger than what is left, and that a driver which cannot refund throws `UnsupportedOperationException` rather than pretending. English and Arabic.

### Fixed

- **The quickstart's manual-panel step defined the Gate ability and never said it has to be named.** The panel routes register only when `paykit.drivers.manual.panel.ability` names an ability, so a merchant who followed that page exactly - define the gate, done - got a 404 with no explanation. The step now shows `PAYKIT_MANUAL_PANEL_ABILITY=manage-payments` next to the `Gate::define`, says the routes are not registered at all when it is empty, and points at the warning `paykit:install --gateway=manual` already prints. Both languages.
- The same section said the manual driver "needs a migration" and told you to publish and run one. `paykit:install` creates those tables and the service provider loads the migrations itself, so it now says that and keeps publishing as the optional route it is.

### Added (tests)

- `tests/Feature/QuickstartCoversMoneyPathsTest.php` fails if the quickstart stops documenting refunds in either language, or stops naming the panel ability.

## [0.8.2] - 2026-12-23

### Fixed

- **The README's callback section never told anyone to compare the amount.** `matchesAmount()` existed and was mentioned in exactly one place - the security audit - while the README and the quickstart both showed a `PaymentSucceeded` listener that reads `$event->event->amount->minor` and marks the order paid. A merchant following that example fulfils whatever amount the callback carries. The signature proves the callback came from the gateway; it does not prove the amount is the one the order expects, and the package stores no orders, so that comparison is the one check only the application can make. Both pages, English and Arabic, now show it as a step of their own, with `matchesAmount()` comparing the minor amount and the currency together and what to do on a mismatch - fulfil nothing and look at it.

### Added

- `tests/Feature/AmountCheckDocumentedTest.php` fails if a rewrite drops that advice from the README or the quickstart in either language, so the one check the package cannot make for you cannot quietly stop being documented.

## [0.8.1] - 2026-12-22

### Added

- **`paykit:check` now warns when webhook deduplication and ordering sit on a cache store that forgets between requests.** The audit lists "dedupe and ordering need a shared cache" as residual risk, and the `array` and `null` stores are the case where neither works at all: a repeated callback is dispatched again and an old one can overwrite newer state. The warning names the store, says what breaks, and points at `paykit.webhooks.store`. It stays a warning, it is silent when webhooks are off, and it is silent when both `deduplicate` and `ordering` are turned off. The multi-server `file` case stays documented rather than warned about, because a command cannot see how many servers an application runs - the audit says so.

## [0.8.0] - 2026-12-21

### Added

- **`paykit:check` now warns when the webhook route has no throttle at all.** The security audit has listed "the webhook route is not rate limited by default" as residual risk for as long as it has existed, and the answer was a README recommendation nobody was reminded of. The warning says what an unthrottled route costs - a signature hash per rejected request, and no cap on how many a stranger can send - and says in the same breath that a throttle has to be sized for the merchant's own peak, because one that is too tight drops real callbacks. It stays a warning: it never fails the command, and it is silent when `paykit.webhooks.enabled` is off. README, quickstart and the audit's residual-risk item, English and Arabic, say so.

### Fixed

- The residual-risk list in the security audit had its last two items in the wrong order: 10 appeared before 9. Both languages now read 1 to 10.

## [0.7.8] - 2026-12-20

### Fixed

- **The README described CI as it was before 0.7.3.** It said GitHub Actions "runs the same three checks on PHP 8.2, 8.3, 8.4 and 8.5", which stopped being true when the formatting check moved out of the version matrix into a job of its own: the matrix now runs static analysis and the suite on each version, and formatting runs once on 8.5. Both languages now say that. Nothing about the package changed - the sentence described the build, and the build had moved.

### Added

- `tests/Feature/CiClaimsTest.php` reads `.github/workflows/ci.yml` and holds the README's claims to it: every PHP version in the matrix has to be named in the README, in both languages; the formatting check has to stay a single job outside the matrix; and the matrix job has to keep running the suite and static analysis. Adding a PHP version to CI without documenting it, or moving a check back into the matrix without saying so, now fails the suite.

## [0.7.7] - 2026-12-19

### Added

- `tests/Feature/CommandsDocumentedTest.php` now checks every markdown file a reader can land on, not just the two commands pages: the README, `docs/*.md` and `docs/ar/*.md` are scanned for `paykit:` command names and the test fails when one is not a command the package registers. A typo in the quickstart or in troubleshooting was invisible before this - prose is not code, so nothing compiled it. The scan skips `elbanbydev/paykit:dev-main`, which is a package name and a version constraint. Today every mention in every page is a real command, so the test passes on the first run; what it buys is that the next one cannot be wrong.

### Fixed

- **The README told readers the package was at v0.4.0.** Both the English and the Arabic README opened with "Status: v0.4.0, experimental" - three minor releases after that stopped being true, on the first status line a merchant reads, directly under a badge showing the real version. It now says "experimental, and every release so far is 0.x" instead of naming a version that has to be remembered. The same stale line was in `docs/ar/README.md`, fixed there too.
- **Five of the seven English documentation pages had no link to their Arabic version, and none of the Arabic pages linked back.** A reader on the English troubleshooting page had no way to reach the Arabic one; an Arabic reader had no way back to English. Every page in `docs/` and `docs/ar/` now ends its opening paragraph with a link to its counterpart, and the two READMEs link each other.

### Added

- `tests/Feature/DocsLanguageParityTest.php` holds both halves of that: every English page has an Arabic page with the same name and the other way round, every page links its counterpart, and the READMEs link each other. A page added in one language alone now fails the suite instead of quietly existing in one language only.

## [0.7.6] - 2026-12-16

### Changed

- The security audit's dependencies section now carries the result of a second check, dated, instead of leaving the Dec 14 numbers reading as the current state. `composer audit` in this repository reports no advisories at all on Dec 16, with or without `--no-dev`: a full `composer update` resolved `laravel/framework` 12.77.0, `nesbot/carbon` 3.15.2 and `guzzlehttp/guzzle` 7.19.0, each past the ranges the first run flagged. The section says plainly that this is this repository's own tree and not a statement about a merchant's application, where those versions are still theirs to update. English and Arabic.

## [0.7.5] - 2026-12-15

### Added

- **[docs/commands.md](docs/commands.md), and its Arabic counterpart, list every artisan command the package ships** - what each one does, every flag it takes, what it exits with, when to run it and how to schedule the two that belong on a schedule. Until now each command was documented only where it happened to come up in the README, so `paykit:manual:expire` and `paykit:manual:prune-proofs` had no page of their own and no single place listed all five. The page states what each command does *not* do as well: `paykit:check` reads configuration and cannot tell you whether a key is correct, `paykit:smoke` leaves its payment unfinished, and `paykit:manual:prune-proofs` deletes receipt files but never a payment row. The README links it from the installation section, English and Arabic. `tests/Feature/CommandsDocumentedTest.php` walks `src/Console`, asks the console kernel what is actually registered, and fails if the page and the code disagree in either direction - so a new command cannot ship undocumented and a deleted one cannot stay in the page.

## [0.7.4] - 2026-12-14

### Security

- **`composer.json` now refuses to install beside a Guzzle that misreads response headers.** `composer audit --no-dev` on this repository reported two advisories in the HTTP client every gateway call goes through: below 7.17.4 it treats response header lines as separate headers, and below 7.17.1 it discloses proxy credentials to a tunnelled origin. Paykit reads status codes and bodies from gateway responses through that client, so both reach its path - this repository's own lock was on 7.17.0 when the check ran. The package now declares a conflict with `guzzlehttp/guzzle` below 7.17.4 and with 8.0.0 up to 8.6.3, so an application that tries to install Paykit next to an affected client gets a resolution error naming the package instead of a silent install. It is a constraint on resolution, not a runtime check, and it does not touch the framework and Carbon advisories the same audit reported - those are the application's versions to update. The security audit has a new section on dependencies, English and Arabic, that says all of this including what the package cannot fix.

## [0.7.3] - 2026-12-13

### Added

- `tests/Feature/ReadmeCapabilityClaimsTest.php` holds the driver table's Refund / void and Capture columns to the code, in both directions and both languages. A driver declares refund, void and capture support by implementing `SupportsRefunds`, `SupportsVoids` or `SupportsCapture`; the test builds each driver from the real manager, compares what it declares with what its row says, and fails if a driver claims a capability it does not have or loses a claim it does. It cannot check the words a driver uses to describe how a refund or a capture behaves - only that the yes/no is right.

### Changed

- **The Capture column now says "no capture" on the drivers that have none.** Ten of them described how they confirm a payment's status - `server-side fetchPaymentStatus() after the return`, `placeOrder() after the customer authorises`, and so on - without ever saying that the driver does not implement capture at all, which is a column a merchant reads to decide whether they can take the money in two steps. Each of those rows now starts with `no capture:`, English and Arabic. Paymob, PayPal and Tabby, the three that do implement it, are unchanged.

### Fixed

- **CI went red on PHP 8.2 for every change, and a developer on PHP 8.2 could not install the dev dependencies at all.** `laravel/pint` 1.30.5 and later require PHP 8.3, so `composer update` on the 8.2 job could not resolve; the versions that still support 8.2 are affected by GHSA-x3fj-vxgr-g763 (arbitrary file write outside the project, medium). Rather than pin a formatter with a known advisory into the dev dependencies, Paykit no longer depends on pint: the formatting check moved to its own CI job on PHP 8.5, which installs the current pint, and `composer format` uses a globally installed `pint`. Nothing about the package changed - `require` and the supported PHP range are untouched.

## [0.7.2] - 2026-12-12

### Fixed

- **A currency's minor unit was assumed to be a hundredth, so two kinds of currency were charged the wrong amount.** `Money` multiplied and divided by 100 for every currency it was given. That is right for the piastre, the cent and the halala, and wrong for both ends of ISO 4217. A Kuwaiti dinar amount built the documented way, from the smallest unit, was sent to the gateway ten times too large: 1500 fils is 1.500 KWD and went out as `15.00`. A currency with no minor unit went out a hundred times too large: 1000 yen was sent to Stripe as `100000`. Amounts coming back from a gateway were rounded to hundredths, so a real fils callback stopped matching the amount the order was for and `matchesAmount()` said no on a payment that was correct. The scale now comes from ISO 4217's minor-unit table in `Paykit\Support\Currency`: three decimals for KWD, BHD, OMR, JOD and the other dinars, none for JPY, KRW, VND, CLP and their neighbours, two for everything else. `Money::of()`, `toMinor()`, `toMajor()`, `toDecimalString()`, `format()`, the manual payment label and CSV export, and the drivers that kept their own scale list (Tap's signed-amount formatter, Tabby, Tamara, and MyFatoorah's rounding) all read that one table now. An amount carrying more decimals than its currency has is refused rather than rounded, because a payment that silently becomes a different amount is worse than an exception. `tests/Feature/CurrencyScaleTest.php` follows one amount of each shape to the wire format, and `tests/Unit/MoneyTest.php` pins the parsing. Nothing changes for a two-decimal currency; this is a behaviour change only where the old behaviour was wrong.
- **An idempotency key was shared across gateways, so a retry on a fallback gateway returned the first gateway's session.** `IdempotentCreation` stored the session under `sha1($key)` alone. A merchant whose primary gateway was down and who retried the same order on a second gateway with the same key got back a session for the gateway they had abandoned: no payment through the one they asked for, and an application that thinks it created one. The key is now scoped to the driver that used it, so the same key on two gateways is two payments and the same key on one gateway is still one. `tests/Feature/IdempotencyScopeTest.php` covers the two-gateway case, the repeat on one gateway, and the fallback after a failed attempt released its claim. Custom drivers registered through `Paykit::extend()` keep the old unscoped behaviour unless they pass a scope.

## [0.7.1] - 2026-12-12

### Added

- `tests/Feature/ReadmeLiveTestClaimsTest.php` pins the README's most load-bearing claim - that Kashier and Paymob are the only drivers that ever ran against a real provider - in both directions and in both languages. It fails if a driver's row stops saying whether it was live-tested, if any driver other than those two claims a live run, if a driver that never ran live stops saying so, or if the intro sentence in the README or the quickstart names anyone outside that pair. The live pair lives in one clearly labelled constant in the test, because which drivers have run live is a fact only a person can update; everything else is read from the README itself.
- `tests/Feature/ReadmeDriverTableTest.php` pins the README's driver table to the code, in English and Arabic. It fails if a driver Paykit ships has no row in either table, if a row names a driver that no longer exists, if a driver has two rows, if the two tables disagree, or if the three places the README states the count (`Twenty-seven drivers so far`, `all 27 of them`, `الـ 27 كلهم`) stop matching the number of drivers. Nothing here changes behaviour; the reason it exists is that hand-kept lists in this package have drifted from the code twice - `paykit:check`'s key table missed 19 of the 27 drivers, and the README said Paykit was not on Packagist for a release after it was - and the driver table is the one a merchant reads first. A driver added or renamed now breaks the suite until the table follows.

### Changed

- **The driver table now states each driver's live-testing status on its own row**, English and Arabic. It said so for 22 of the 27 rows; Fawry, Geidea, Paymob, Kashier and the manual driver left it to the blockquote above the table or to their own section, so a merchant scanning the table could not tell which drivers had never been run against the real service - including two of them, Fawry and Geidea, whose rows read as if they had. Every row now ends with one of three statuses: `run against the real service in test mode`, `fixture-tested only, no live run yet`, or `exercised by the test suite only` for the manual driver. What each driver supports is unchanged.

## [0.7.0] - 2026-12-10

### Added

- **`php artisan paykit:install`**, the step that was missing between `composer require` and a working install. It publishes `config/paykit.php` (and leaves an existing file alone unless you pass `--force`), creates the manual-transfer tables, and prints the environment block for the gateway you are starting with - every variable that driver reads, in the order it reads them, with empty values - plus the callback URL to register in that gateway's dashboard and the three commands to run next. `--gateway=` defaults to your configured default gateway and is checked against the 27 drivers Paykit ships before anything is written. It never writes to `.env` and never prints a key: values belong in `.env`, not in a command's output where they land in a shell history. It never runs migrations on its own in production, printing `php artisan migrate --force` instead, because running every migration in an application is the application's call, not a package's; `--no-migrate` skips the question everywhere. `paykit:smoke` now shares the same webhook-URL resolution instead of keeping its own copy. The README installation section, EN and AR, is now this command first and `vendor:publish` as the by-hand route. `tests/Feature/InstallCommandTest.php` covers each of those paths, and `tests/Feature/SmokeCommandAllDriversTest.php` runs `paykit:smoke` against all 27 drivers to prove none of them throws past the command or prints a stack trace at a merchant.

## [0.6.2] - 2026-12-09

### Fixed

- **`paykit:check` rejected 19 of the 27 drivers.** Its key table stopped at the eight drivers that existed in 0.2.0, so an app whose default gateway was Stripe, PayPal, Adyen, Mollie, Square, Xendit or any of the other later drivers got a hard failure saying that gateway was "not one of the drivers Paykit ships" - from the first command the README tells you to run. The table now covers all 27 drivers, with the keys each one actually requires and the environment variable for each, taken from the drivers' own configuration checks rather than a second opinion. `paykit:smoke` uses the same table, so its key check now works for those drivers too. The manual driver reports `no keys needed` instead of being called unconfigured. A test walks every gateway class in `src/Gateways` and fails if one is missing from the table, so the two cannot drift again.

## [0.6.1] - 2026-12-08

### Added

- `tests/Feature/HostileCallbackShapeTest.php`: 26 gateway routes, each posted six hostile shapes (empty body, a body that is not a callback, the signature as an array in the query string, the signature as a header, nulls where values belong, arrays where scalars belong). Every one answers a 4xx and dispatches nothing - the failure it rules out is a 500, which turns an uncaught `TypeError` inside a driver into a stack trace and a gateway retry. The security audit lists it under what was attacked and held, EN and AR.

### Changed

- Every signature comparison in the package - 29 of them across 22 files, in all 26 gateway drivers - now goes through `Paykit\Support\Signature::equals()`, which hashes both sides to a fixed 32 bytes before comparing them with `hash_equals()`. Before, a comparison returned as soon as the two strings had different lengths, so how long an answer took said whether the length of the presented signature was right. Every driver still normalises its input exactly as before: no signature recipe changed, and the 705 tests that existed before this change pass untouched. An empty signature is now never a match, whichever side it is on. `tests/Feature/SecurityAttackTest.php` (I4) fails if `hash_equals()` appears anywhere in `src/` outside the helper, and `tests/Unit/SignatureTest.php` covers the helper itself. The security audit's timing residual risk is closed, EN and AR, and says plainly that this was defence in depth rather than a live hole.

### Fixed

- The installation section still said Paykit was not on Packagist and told you to add the repository and require `dev-main`. It now gives `composer require elbanbydev/paykit` - verified against Packagist, which serves v0.6.0 and every tag before it - with the VCS route kept for tracking the branch, and it says that `php artisan migrate` creates the manual-transfer tables because the service provider loads the migrations itself.
- The requirements line and the suite note said CI runs PHP 8.2, 8.3 and 8.4. It runs 8.5 as well.

## [0.6.0] - 2026-12-06

### Added

- **Webhook decision log**, off by default (`PAYKIT_WEBHOOKS_LOG`, `PAYKIT_WEBHOOKS_LOG_CHANNEL`). When it is on, every callback writes one line to the application log: the decision (`accepted`, `duplicate`, `stale`, `rejected`, `invalid`), the gateway, the normalised status, the merchant reference, the gateway's order id and transaction id, the reason for a refusal, and the source address - at `info` for a callback that was taken and `warning` for one that was refused. That answers "the gateway says it called us, what happened to it?" without a debugger and without asking the provider for their delivery log. The gateway payload is never written: a callback body can carry cardholder data, and the security audit states what is written and what is not. `paykit:check` now prints whether the log is on and which channel it writes to. With the log off - the default - nothing changes.

## [0.5.0] - 2026-12-05

**Tahseel is now Paykit.** Same code, same drivers, same behaviour; only the name changed. This is a breaking release for anyone who installed `elbanbydev/tahseel`, because every public name moved. Entries below this one keep the old names as they were written at the time.

### Upgrading from Tahseel 0.4.x

1. `composer remove elbanbydev/tahseel && composer require elbanbydev/paykit`. The old package is not updated any more.
2. Replace the namespace: `Tahseel\` becomes `Paykit\` (`use Tahseel\...` statements, the `Tahseel` facade and alias, `TahseelManager`, `TahseelException`, `FakeTahseelManager`, `TahseelServiceProvider`).
3. Config: publish `config/paykit.php` and move your values over from `config/tahseel.php`, then delete the old file. The config key is `paykit.*`, not `tahseel.*`.
4. Env vars: every `TAHSEEL_*` variable is now `PAYKIT_*` (for example `PAYKIT_GATEWAY`, `PAYKIT_WEBHOOKS_PATH`, `PAYKIT_MANUAL_PANEL_LOCALE`). Gateway credential variables such as `PAYMOB_*` and `STRIPE_*` are unchanged. The old names are not read as a fallback.
5. **Webhook URLs move** from `/tahseel/webhooks/{gateway}` to `/paykit/webhooks/{gateway}`. Either update the URL in each gateway dashboard, or keep the old URL by setting `PAYKIT_WEBHOOKS_PATH=tahseel/webhooks/{gateway}`. Do this before deploying or webhooks will return 404. The manual-transfer routes move the same way (`tahseel/manual` to `paykit/manual`, override with `PAYKIT_MANUAL_PROOF_PATH`), and so do the route names (`tahseel.*` to `paykit.*`) and the view namespace (`tahseel::` to `paykit::`).
6. Artisan commands: `tahseel:check`, `tahseel:smoke`, `tahseel:manual:expire`, `tahseel:manual:prune-proofs` are now `paykit:*`. Update your scheduler entries.
7. Database: run `php artisan migrate`. The manual-transfer tables `tahseel_manual_payments` and `tahseel_manual_events` are renamed in place to `paykit_manual_payments` and `paykit_manual_events` with their rows kept. Back up first.
8. Cache: keys prefixed `tahseel:` (idempotency records, webhook replay markers) are not carried over. In-flight idempotency keys and replay protection restart empty; a webhook redelivered across the upgrade can be processed once more.
9. Published views or translations under `resources/views/vendor/tahseel` need to move to `resources/views/vendor/paykit` (same for `lang/vendor`).

### Changed

- Package renamed from `elbanbydev/tahseel` to `elbanbydev/paykit`, repository renamed to `elbanbydev/paykit`, README, EN and AR docs, CI badge and issue templates updated. The Arabic docs no longer carry the Arabic product name.

## [0.4.0] - 2026-12-04

Thirteen more gateways since 0.3.0, taking the package from fourteen drivers to twenty-seven (twenty-six gateways plus manual transfers), every one of them verified against its published documentation and fixture-tested. The package is still experimental: only Kashier and Paymob have ever run against a real provider account, and the README says so driver by driver.

New in this release: Flutterwave, PayTabs, Klarna, Square, Xendit, Telr, Viva.com, PayU, Adyen, Mercado Pago, Mollie, Tabby and Tamara. The three gateway conventions that vary per provider - minor versus major units, refund-full semantics, and the webhook authentication scheme - are each handled the way that provider documents them rather than assumed, and every driver states in the README what it does not wrap.

### Added

- **Tamara driver** (`Tahseel::gateway('tamara')`), the eighteenth international driver and the second buy-now-pay-later one, for Saudi Arabia, the UAE, Bahrain, Kuwait and Oman: hosted checkout session via `POST /checkout` with major-unit `{amount, currency}` objects, consumer, items, risk assessment and the three merchant redirect urls; notifications authenticated the way Tamara documents it - an HS256 JWT signed with the merchant's notification token, arriving both as `Authorization: Bearer` and as the `tamaraToken` query parameter, verified in the driver with a constant-time compare, an expiry check and a refusal of any other algorithm; the documented event set mapped and an unknown event refused; `approved` reported pending and `authorised` paid, with the documented `authorise()` call exposed as `authorise()`; refunds through `/payments/simplified-refund/{orderId}` requiring their amount; config + `TAMARA_*` env vars, and 16 fixture tests. Capture is not wrapped, and the README says why. Fixture-tested only, no live account has run it yet.
- **Tabby driver** (`Tahseel::gateway('tabby')`), the seventeenth international driver and the first buy-now-pay-later one, for the UAE and Saudi Arabia: hosted checkout session via `POST /api/v2/checkout` with decimal-string amounts, buyer, shipping address and order items, redirecting to the hosted page url from `configuration.available_products`; a `rejected` pre-scoring answer reported as a refusal rather than a fake checkout page; webhooks authenticated the only way Tabby documents it - the custom header you register, compared in constant time, with no body signature claimed; lowercase webhook statuses and uppercase retrieve statuses both read, the documented status set closed; `AUTHORIZED` reported pending and only captured (`CLOSED`) payments paid, with capture implemented; refunds requiring their amount because Tabby has no amount-less full refund; region-pinned base URL, config + `TABBY_*` env vars, and 14 fixture tests. Fixture-tested only, no live account has run it yet.
- **PayU driver** (`Tahseel::gateway('payu')`), the sixteenth international driver, on the European PayU Global platform (secure.payu.com - explicitly not PayU India): OAuth2 client-credentials token as a form post to `/pl/standard/user/oauth/authorize`, `POST /api/v2_1/orders` with lowest-unit string amounts, the merchant reference as `extOrderId`, notify and continue urls, and the `redirectUri` returned as the checkout url; notifications verified as documented - MD5 of the raw body concatenated with the POS's second key, parsed out of `OpenPayu-Signature`, constant-time, a body without raw bytes refused, and an algorithm the docs do not show refused rather than approximated; the closed status set honoured (`COMPLETED` paid, `PENDING`/`WAITING_FOR_CONFIRMATION` pending, `CANCELED` failed, anything else refused); refunds through `POST /api/v2_1/orders/{orderId}/refunds` with the amount omitted for a full refund as documented, reporting pending unless PayU says the refund is final; config + `PAYU_*` env vars, and 15 fixture tests. Fixture-tested only, no live account has run it yet.
- **Viva.com driver** (`Tahseel::gateway('viva')`), the fifteenth international driver (a Greek acquirer with a wide European footprint), on Smart Checkout: OAuth2 client-credentials token from the accounts host, `POST /checkout/v2/orders` on the API host with MINOR-unit amounts and the 4-digit payment source, the 16-digit order code kept as a string and turned into the documented `?ref={OrderCode}` checkout url; webhooks verified over the raw body - hex HMAC-SHA-256 in `Viva-Signature-256` with the documented SHA-1 `Viva-Signature` as fallback, constant-time, a body without raw bytes refused - reading only the documented events (1796, 1797, 1798, 4865) and requiring the event and the transaction's own `StatusId` to agree, with the closed status set honoured (`F` paid, `A`/`C` pending, `R` refunded, `E`/`X` failed, anything else refused) and the ISO numeric currency code mapped before Money; config + `VIVA_*` env vars, and 13 fixture tests. Refunds are not wrapped and there is no transaction re-read; the docs say both. Fixture-tested only, no live account has run it yet.
- **Telr driver** (`Tahseel::gateway('telr')`), the fourteenth international driver and a Gulf acquirer (UAE, Saudi Arabia and the wider region), on the hosted payment page: `POST /gateway/order.json` with method `create`, store id and auth key in the body as documented, MAJOR-unit decimal-string amounts, the `order.ref` + `order.url` pair returned as the checkout url; transaction advice verified exactly as Telr documents it - SHA1 of the secret key followed by the fourteen transaction fields colon-joined in order, percent-encoded values decoded first, a missing field contributing an empty value, compared in constant time - with the documented status set honoured (`A` paid, `H` authorised-but-held pending, `D`/`C`/`E` failed, anything else refused); `fetchPaymentStatus()` through the documented `check` method with the status text matched and an unrecognised one refused; config + `TELR_*` env vars, and 16 fixture tests. Refunds are not wrapped and the docs say so. Fixture-tested only, no live account has run it yet.
- **Xendit driver** (`Tahseel::gateway('xendit')`), the thirteenth international driver and the South-East Asia specialist (Indonesia, the Philippines, Malaysia, Thailand, Vietnam, Singapore), on Payment Sessions in `PAYMENT_LINK` mode rather than the legacy Invoice API: `POST /sessions` with Basic auth (secret key as username, empty password) and the documented `api-version` header, smallest-unit amounts, the hosted `payment_link_url` returned as the checkout url; webhooks authenticated the way Xendit documents them - the dashboard's token echoed verbatim in `x-callback-token`, compared in constant time, no HMAC - and only the documented `payment_session.completed` / `payment_session.expired` events read, with a completed event re-checked against the session's own status so a session that is not `COMPLETED` comes through pending, and the closed status set honoured with anything else refused; refunds through `POST /refunds` keyed by Xendit's `payment_id`, amount required, reason mapped to the documented enum (`REQUESTED_BY_CUSTOMER` unless a documented code is passed), `SUCCEEDED`/`PENDING`/`FAILED` mapped and pending refunds left to their own webhook; config + `XENDIT_*` env vars, and 16 fixture tests. No fetch-on-callback, stated plainly. Fixture-tested only, no live account has run it yet.
- **Square driver** (`Tahseel::gateway('square')`), the twelfth international driver (US, Canada, UK, Ireland, Australia, Japan, France, Spain), on the hosted Checkout product: `POST /v2/online-checkout/payment-links` with a pinned `Square-Version` header, MINOR-unit amounts, the merchant reference carried back as the payment `note`; notifications verified exactly as Square documents them - HMAC-SHA-256 of the notification URL followed by the raw body under the subscription's signature key, base64, in `x-square-hmacsha256-signature`, constant-time, and the docs' own published example vector as a fixture test - then the authenticated `GET /v2/payments/{id}` read decides the status, a body without raw bytes is refused rather than reconstructed, and the documented `APPROVED`/`PENDING`/`COMPLETED`/`CANCELED`/`FAILED` set is honoured with `APPROVED` (authorised, not captured) coming through as pending; refund notifications parsed (`APPROVED` refunded, `PENDING` pending, `REJECTED`/`FAILED` failed); refunds through `POST /v2/refunds` with the required amount, addressed by the Square payment id, idempotency key kept inside Square's 45-character limit; `fetchPaymentStatus()`, config + `SQUARE_*` env vars, and 18 fixture tests. Fixture-tested only, no live account has run it yet.
- **Klarna driver** (`Tahseel::gateway('klarna')`), the eleventh international driver and the BNPL specialist (Sweden and the Nordics, most of Europe, the UK, the US), on the documented hosted payment page product: `POST /payments/v1/sessions` for the purchase session, then `POST /hpp/v1/sessions` for the page the customer pays on, MINOR-unit amounts, and the third step Klarna documents made explicit instead of hidden - `placeOrder($authorizationToken, $request)` creates the order that is actually paid, returns the Klarna `order_id`, and maps the fraud assessment (`REJECTED` fails, `PENDING` stays pending); callbacks carry no HMAC, so the documented one-time token in the `status_update` url is compared in constant time and the session is then re-read through the authenticated API, a post without the token is refused before any API call, and the session's closed status set is honoured with anything else refused rather than guessed; refunds with the required `refunded_amount` and the documented `Klarna-Idempotency-Key` header, addressed by Klarna's own order id; the `{{session_id}}` / `{{authorization_token}}` placeholders are sent literally as Klarna documents them rather than percent-encoded; config + `KLARNA_*` env vars, and 16 fixture tests. No `fetchPaymentStatus()`, and the callback carries no amount, so amounts are compared from `placeOrder()`. Fixture-tested only, no live account has run it yet.
- **PayTabs driver** (`Tahseel::gateway('paytabs')`), the Gulf's own processor (Saudi Arabia, UAE, Egypt, Oman, Jordan, Kuwait, Qatar, Morocco, Iraq), on the hosted payment page product: `POST /payment/request` page creation with the `redirect_url` hop, MAJOR-unit amounts, callbacks verified as documented (hex HMAC-SHA-256 of the whole raw body under the profile's Server Key, in the `Signature` header, constant-time), the browser return post's different documented recipe offered as `verifyReturnSignature()` and never trusted for money, the closed status set honoured - only `A` is paid, `H` (anti-fraud hold) and `P` (pending) come through as pending, `V`/`E`/`D`/`X` fail, and a code outside the set is refused instead of guessed; refunds with the required amount addressed by the original `tran_ref` (a `P` result is a manual refund still pending), `fetchPaymentStatus()` through `POST /payment/query`, the docs' own return-URL signature vector as a fixture test, config + `PAYTABS_*` env vars, and 26 fixture tests. Fixture-tested only, no live account has run it yet.
- **Flutterwave driver** (`Tahseel::gateway('flutterwave')`), the African specialist beyond Paystack's four countries (Nigeria, Ghana, Kenya, South Africa, Uganda, Rwanda, Tanzania, Francophone West Africa), on the hosted Checkout product: `POST /v3/payments` link creation with the `data.link` redirect, MAJOR-unit amounts (the third major-unit driver: whole amounts as integers, anything with kobo as a decimal string, so nothing is rounded through a float), webhooks that carry no HMAC - the dashboard's secret hash is echoed verbatim in `verif-hash`, compared in constant time, and then the documented `GET /v3/transactions/{id}/verify` decides the truth, so a forged call can never mark anything paid and a failed payment (which also arrives as `charge.completed`) is read from the data, never from the event name; refund notifications handled as their own flat PascalCase shape and settled through `GET /v3/refunds/{id}`; refunds with the documented status vocabulary where `completed` is initiated-not-finished and only `completed-*` is refunded; `fetchPaymentStatus()`, config + `FLUTTERWAVE_*` env vars, and 25 fixture tests. Fixture-tested only, no live account has run it yet.
- **Adyen driver** (`Tahseel::gateway('adyen')`), the global enterprise specialist, on Checkout API v71 sessions: hosted-checkout session creation with the documented `Idempotency-Key` header, MINOR-unit amounts (back to the usual convention after Mercado Pago and Mollie), Standard webhooks verified exactly as documented (base64 HMAC-SHA-256 of the colon-joined `pspReference:originalReference:merchantAccountCode:merchantReference:value:currency:eventCode:success` payload, keyed by the hex-decoded Customer-Area HMAC key, constant-time, every item verified before any is parsed - the official docs' worked example is a fixture test), async refunds that report pending until the `REFUND` webhook (amount required, no empty-body full refund), config + `ADYEN_*` env vars, and 17 fixture tests. No `fetchPaymentStatus()`: Adyen settles status by webhook. Fixture-tested only, no live account has run it yet.
- **Mercado Pago driver** (`Tahseel::gateway('mercadopago')`), the Latin America specialist, on hosted Checkout Pro: preference creation with `init_point` redirect (never `sandbox_init_point`, per the docs), MAJOR-unit decimal amounts (the first gateway that flips the minor-unit convention), notifications verified exactly as documented (`x-signature` manifest `id:{data.id};request-id:{x-request-id};ts:{ts};`, HMAC-SHA-256, constant-time, 300s tolerance) then the payment fetched as the source of truth, refunds with the documented `X-Idempotency-Key` header, `fetchPaymentStatus()`, config + `MERCADOPAGO_*` env vars, and 16 fixture tests. Fixture-tested only, no live account has run it yet.
- **Mollie driver** (`Tahseel::gateway('mollie')`), the Europe specialist (iDEAL, Bancontact, SEPA, Klarna, cards, PayPal and dozens more), on the hosted checkout page: payment creation with the `_links.checkout` redirect, MAJOR-unit 2-decimal string amounts (the second driver that flips the minor-unit convention), deliberately unsigned webhooks verified by the documented authenticated fetch (the POST carries only the payment id, so a fake call can never mark anything paid), refunds with the required amount object on full and partial alike (a full refund fetches the payment's own amount first), `fetchPaymentStatus()`, config + `MOLLIE_*` env vars, and 22 fixture tests. Fixture-tested only, no live account has run it yet.

### Fixed

- The Arabic README's driver count still said sixteen while seventeen drivers were listed, and the English one called seventeen drivers "seventeen" while naming sixteen plus `manual`; both now read the full count with Flutterwave in the list (and again with PayTabs).

## [0.3.0] - 2026-12-03 (experimental pre-release)

International expansion: the wording rebrand plus nine new gateways - MyFatoorah, Tap, HyperPay, Checkout.com, PayPal, Stripe, Paystack, Moyasar and Razorpay - taking the package from five drivers to fourteen, every one of them documented-signature-verified and fixture-tested.

### Added

- **MyFatoorah driver** (`Tahseel::gateway('myfatoorah')`), the first Gulf gateway: SendPayment invoice links, signed webhook v2 events (payment and refund status) verified against the `myfatoorah-signature` header, refund requests, config + `MYFATOORAH_*` env vars, and 16 fixture tests. Fixture-tested only, no live account has run it yet.
- **Tap driver** (`Tahseel::gateway('tap')`), the second Gulf gateway: hosted charges via the Charges API (`src_all`), `hashstring` webhook verification with the amount formatted to the currency's ISO scale (3 decimals for KWD/BHD/OMR/JOD, empty labels kept), refunds by charge id (amount required), config + `TAP_*` env vars, and 16 fixture tests with independently computed signatures. Fixture-tested only, no live account has run it yet.
- **HyperPay driver** (`Tahseel::gateway('hyperpay')`), the third Gulf gateway: server-to-server checkout preparation for the COPYandPAY widget (form-encoded, Bearer token, merchant reference as `merchantTransactionId`), AES-256-GCM webhook decryption where the GCM tag is the signature (raw hex and JSON-wrapper bodies; the webhook controller now hands unparseable bodies to the driver as `_raw`), documented result-code families mapped to statuses, refunds as backoffice calls, config + `HYPERPAY_*` env vars, and 14 fixture tests including the official docs' decryption vector. Fixture-tested only, no live account has run it yet.
- **Checkout.com driver** (`Tahseel::gateway('checkoutcom')`), the fourth Gulf/MENA gateway: Hosted Payments Page creation (minor-unit integer amounts), `Cko-Signature` webhook verification as HMAC-SHA-256 over the raw request body (the webhook controller now hands the raw body to drivers as `_raw`), documented event-type mapping with everything else refused, async refunds (202 + `payment_refunded` webhook), config + `CHECKOUTCOM_*` env vars, and 15 fixture tests with independently computed signatures. Fixture-tested only, no live account has run it yet.

- **PayPal driver** (`Tahseel::gateway('paypal')`), the first international driver: Orders v2 create/approve/capture, webhooks verified through PayPal's own `verify-webhook-signature` endpoint (no shared-secret scheme exists to implement), refunds by capture id, config + `PAYPAL_*` env vars, and fixture tests. No EGP support; fixture-tested only, no live account has run it yet.
- **Stripe driver** (`Tahseel::gateway('stripe')`): hosted Checkout Sessions, `Stripe-Signature` verification exactly as documented (HMAC-SHA-256 of `{t}.{raw body}` under the `whsec_` secret, constant-time, any-matching-v1 for rotation, 5-minute replay tolerance, v0 discarded as the documented test-only scheme), refunds by payment intent id, config + `STRIPE_*` env vars, and fixture tests. Fixture-tested only, no live account has run it yet.
- **Paystack driver** (`Tahseel::gateway('paystack')`), the first African specialist (Nigeria, Ghana, South Africa, Kenya): hosted checkout via transaction initialize, `verifyTransactionStatus()` for the post-redirect check, queued refunds that report pending until the `refund.processed` webhook, and both documented webhook schemes (current `Paystack-Signature` with `whsec_` + 300s tolerance, and legacy `x-paystack-signature` under the API secret key), config + `PAYSTACK_*` env vars, and 19 fixture tests. Fixture-tested only, no live account has run it yet.
- **Moyasar driver** (`Tahseel::gateway('moyasar')`), the Saudi specialist: one API for mada/cards/Apple Pay/Samsung Pay/STC Pay/SADAD, merchant-generated `given_id` as the documented idempotency, card source with the 3DS `transaction_url` as the checkout url, STC Pay as a documented source type (OTP on the customer's phone), synchronous refunds, `fetchPaymentStatus()`, and webhook verification exactly as documented (the shared secret token echoed in `secret_token`, compared in constant time), config + `MOYASAR_*` env vars, and 20 fixture tests. Fixture-tested only, no live account has run it yet.
- **Razorpay driver** (`Tahseel::gateway('razorpay')`), the India specialist, on the documented hosted product: Payment Links (`POST /v1/payment_links`, unique 40-char `reference_id`, `short_url` redirect), `X-Razorpay-Signature` webhook verification (HMAC-SHA-256 of the raw body under the webhook secret, constant-time), the documented browser-callback signature via `verifyCallbackSignature()`, `fetchPaymentStatus()`, refunds with the documented `X-Refund-Idempotency` header (pending until `refund.processed`), config + `RAZORPAY_*` env vars, and 17 fixture tests. Fixture-tested only, no live account has run it yet.
- The manual review panel now speaks Arabic: it follows the app's locale, and `TAHSEEL_MANUAL_PANEL_LOCALE=ar` forces an Arabic, right-to-left panel (headings, buttons, statuses and decision messages). Wording lives in publishable lang files (`tahseel-lang`).
- Issue templates (bug report, gateway-behaviour correction) and a pull-request template on GitHub.

### Fixed

- The panel cut the list off at 200 payments with no way to see older ones; it now paginates (50 per page, filter and search kept across pages).
- The README status line still named v0.2.1 after v0.2.2 shipped (English and Arabic).

### Added (continued)

- `tahseel:manual:prune-proofs {--days=30}` deletes stored receipts of decided (approved/rejected) manual payments older than the given age. A receipt is personal data; keeping it after the decision only widens the damage of a leak. Open payments are never touched.
- `Tahseel::fake()` for a merchant's own tests: swaps every driver for a recording stand-in (no credentials, no network), with `assertCreated` / `assertRefunded` / `assertVoided` / `assertCaptured` / `assertNothingCreated`. It refuses to parse webhooks on purpose: only a real driver can verify a signature.
- A troubleshooting guide ([docs/troubleshooting.md](docs/troubleshooting.md), and [docs/ar/troubleshooting.md](docs/ar/troubleshooting.md)) built from the problems this package has actually met: the v0.2.1 dedupe bug, declined Paymob sandbox cards, panel gating, expired-with-receipt payments, volatile idempotency stores and upgrade notes.
- `tahseel:check` now also warns (without failing) about: a gateway base/callback URL that is not HTTPS, `APP_URL` over plain HTTP in production (callbacks would arrive unencrypted), the idempotency store sitting on a volatile cache driver (`array`/`null`, so a retried request could open a second payment), and manual receipts configured onto the `public` disk.

### Changed

- Package wording is now general, never country-scoped: README, docs and metadata describe a payments package for any market rather than an Egypt-only one.
- Static analysis now runs at PHPStan level 8 (was 6): the service provider resolves config, cache and events through their contracts instead of array access on the container, the smoke command no longer blind-casts mixed option values, the webhook guard's clock parsing checks the parser's result before reading it, and the dedupe TTL tolerates a non-numeric config value by falling back to the default instead of casting it.

## [0.2.2] - 2026-12-01 (experimental pre-release)

Hardening from an offline security review of the v0.2.1 additions, plus a dedicated review of every payment state transition across all five drivers. **v0.2.1 had a real bug: the webhook dedupe key did not include the payment status, so the success callback was dropped as a "duplicate" for every gateway that reuses one transaction id (Fawry, and Paymob cash/wallet). Upgrade from v0.2.1.**

### Fixed (state-transition review)

- **A status change on the same transaction id is no longer dropped as a replay.** Paymob reports pending then success on one transaction id, Fawry keeps one `fawryRefNumber` from NEW to PAID, Geidea keeps the PAY transaction id throughout; in each case the success callback was answered `duplicate` and `PaymentSucceeded` never dispatched. The dedupe key now includes the normalised status.
- **Fawry out-of-order protection now runs**: `paymentTime` is epoch milliseconds and is read as such (a date parser cannot read it, so the stale check silently never applied).
- **Geidea out-of-order protection now runs**: events carry the signed per-callback `timeStamp` instead of the order's constant `createdDate`.
- **A Geidea refund callback now raises `PaymentRefunded`** instead of reading as a second success (Geidea keeps the signed status at `Success` and puts `Refunded` in `detailedStatus`, per its sample callbacks; `detailedStatus` is unsigned and trusted only in that direction).
- **Kashier refuses a signed status it does not know** with a 400 instead of dispatching it as pending, and maps documented refund/void status names.
- Manual driver: proof submission now holds the row lock and re-checks under it, so an expiry landing during the upload wins (previously the payment came back to `awaiting_review` after `PaymentFailed` was dispatched). A refused upload is deleted from the disk, and a resubmitted screenshot deletes the file it replaces.

### Added

- Manual driver: a rejected or expired payment can be **reopened** by a human (`ManualPayments::reopen`, panel Reopen button). One with proof goes back to review, one without starts a fresh window, the audit trail records it, and the application hears `PaymentPending` so it can un-fail the order. Approved payments stay final.

### Fixed (state-transition review, continued)

- The panel now shows Approve/Reject for an `awaiting_review` payment whose window closed (the backend has allowed that decision since the review pass; the view hid the buttons).

### Fixed (v0.2.1 additions review)

- Manual driver: a transfer reference is now normalised (trimmed, inner whitespace collapsed, uppercased) before the duplicate check and storage, so `TRX 12`, `trx12` and ` TRX12 ` count as the same reference.
- Manual driver: the duplicate-reference check now runs before the proof upload is stored, so a refused proof leaves no orphan file on the disk.
- Manual driver: a duplicate hit through the database unique index (two requests racing past the check) raises `DuplicateTransferReferenceException` like a normal duplicate, instead of a raw database error.
- Manual driver: `ManualPaymentAwaitingReview` now fires before the audit row is written, and an audit write that fails is reported and swallowed instead of breaking the payment flow.
- Panel search: `_` and `%` typed into the search box are now literal characters, not LIKE wildcards (the query uses an explicit `ESCAPE '!'`).

### Changed

- Manual driver: `tahseel:manual:expire` now expires only payments nobody answered (`pending`). A payment whose receipt already arrived (`awaiting_review`) is left for a human, and the panel can still approve or reject it after the window. This reverses the v0.1 note that an expired payment cannot be approved at all; the new `expire_awaiting_review` config (off by default) restores the old sweep if you want it.

## [0.2.1] - 2026-11-30 (experimental pre-release)

Automatic confirmation from SMS was moved out of the release (it is kept on the branch `feature/sms-ingest`) until it has been checked against texts received on a real phone. Everything that stays is optional and off by default.

### Removed from the release

- The signed `POST /tahseel/manual/incoming` endpoint, the matcher, the pattern parser, the optional Vodafone Cash / e& / Orange / InstaPay presets and unique-amount tagging. The columns and table they used (`payable_minor`, `matched_at`, `matched_via`, `receipt_number`, `tahseel_manual_incoming`) are gone with them, and so is the panel's "Approve all matched".

### Fixed

- v0.2.0 registered the panel CSV export and the audit history routes even when their switches were off (still behind the panel's Gate ability). They are now registered only when switched on.
- "One receipt per payment" now rests on the customer's transfer reference (a unique index on `transfer_reference`). The v0.2.0 migration `2026_12_01_000000` is replaced by one with the same timestamp and a new name; if you already ran the v0.2.0 one, roll it back first.

### Kept

- Manual driver: per-method `min_minor`/`max_minor`, `expired` status and `tahseel:manual:expire`, 409 on a reused transfer reference, several receiving accounts, append-only audit trail (`tahseel_manual_events`), `ManualPaymentAwaitingReview` event, customer status endpoint, panel search and formula-safe CSV export, `InstaPayLink` strict validator (format unverified).

## [0.2.0] - 2026-11-30 (experimental pre-release)

Manual driver (Vodafone Cash, InstaPay) upgrades. Everything new is optional and off by default. None of the transfer-text handling has been checked against a text received on a real phone.

### Added

- Manual driver: per-method `min_minor`/`max_minor`, opt-in unique-amount tagging, `expired` status and `tahseel:manual:expire`, one receipt number per payment (409 on reuse).
- (Moved to `feature/sms-ingest` in 0.2.1.) Signed `POST /tahseel/manual/incoming` for transfer texts forwarded from the merchant's phone, with a pattern parser and a matcher that only matches an exact single open amount, logs fingerprints only, and moves to review (auto-approve is off by default).
- Everything in this section is off by default and switched on by config. Optional transfer-text presets (`incoming.presets`, `tahseel:manual:patterns`) each carry a public source and a confidence level; none is verified on a real phone.
- Manual driver: append-only audit trail (`tahseel_manual_events`), `ManualPaymentAwaitingReview` event, customer status endpoint, panel search/filters/CSV export (formula-safe)/bulk approve of matched payments, and several receiving accounts per method.
- `InstaPayLink` strict validator (format unverified).

## [0.1.1] - 2026-11-30 (experimental pre-release)

### Changed

- Package description in `composer.json` now names every driver (it said Paymob only). No code changes.

## [0.1.0] - 2026-11-30 (experimental pre-release)

Experimental. Verified against a real provider test mode: Kashier (checkout, redirect signature, refund) and Paymob (session creation, redirect HMAC). Geidea, Fawry and the manual driver are fixture/test-suite verified only. See `docs/sandboxes.md`.

### Fixed after the first real provider runs

- Kashier: `merchantRedirect` is required by the real API, and the redirect signature is computed over raw (unencoded) values.
- Paymob: the customer-return redirect is now verifiable through `PaymobSignature::verifyRedirect()`.

### Added

- A `manual` driver for Vodafone Cash, InstaPay and any other transfer a customer makes directly: `Tahseel::createPayment($request, 'manual')` opens a payment and returns an unguessable reference plus the account to transfer to.
- The customer's proof endpoint, `POST {proof_path}/{reference}/proof`, taking a transfer reference and an optional receipt upload, stored on a private disk and rate limited.
- An approval panel for manual payments behind a Gate ability: the list, the receipt, and approve/reject, with the amount read from the stored row and one event per decision. The panel routes are not registered until an application names the ability.
- `ManualPayment` model, `ManualPaymentStatus`, and a publishable migration (`tahseel-migrations`) and views (`tahseel-views`).
- Kashier driver on the v3 payment sessions API: hosted checkout URL, HMAC-SHA256 webhook verification through `x-kashier-signature`, and redirect signature verification through `KashierSignature::verifyRedirect()`.
- `Money::toDecimalString()` for gateways that take decimal amounts.
- The `Gateway` contract takes request headers, because Kashier signs in a header while Paymob signs in the query string.
- `PaymentSession::$clientSecret` is nullable, since a hosted session has no client secret.
- Fawry driver for pay-at-outlet reference numbers: charge request with Fawry's plain SHA-256 signature, and Server To Server Notification V2 verification through `messageSignature`.
- `PaymentSession::$paymentReference` and `$expiresAt` for gateways that hand the payer a number instead of a URL.
- `PaymentRequest::$method` and `LineItem::$id`, plus `UnsupportedOperationException` for methods a driver deliberately does not implement.
- Geidea driver: create-session call with Geidea's HMAC-SHA256 request signature, hosted checkout URL, and callback verification over the returned `order` object.
- Refunds and voids behind two optional contracts, `SupportsRefunds` and `SupportsVoids`, with `Tahseel::refund()` and `Tahseel::void()` raising `UnsupportedOperationException` for a driver that does not implement them.
- Paymob refund and void on the acceptance API, with the optional API-key `auth_token`.
- Kashier refund and void through `PUT /v3/orders/{orderId}` on the FEP host, with `KASHIER_OPERATION_BASE_URL`.
- Fawry refund, and its Cancel Unpaid Order API behind `void()`.
- Geidea refund with Geidea's own refund signature order.
- `RefundRequest`, `VoidRequest` and `OperationResult`.
- Capture behind an optional `SupportsCapture` contract, with `CaptureRequest` and `Tahseel::capture()`. Paymob implements it on `POST /api/acceptance/capture`, full or partial, addressed by the authorization's transaction id. Every other driver raises `UnsupportedOperationException`.

- `php artisan tahseel:check` prints one row per driver (ok, missing with the env variable, or not configured) plus the webhook route, and exits non-zero when the default gateway or a half-configured driver is incomplete.
- A transport failure (timeout, dropped connection) now raises a `GatewayException` that says the outcome is unknown instead of leaking a cURL error, through a shared `HandlesTransportFailures` trait in every client.
- `WebhookGuard` drops a callback that is older than one already handled for the same order, returning `{"status":"stale"}`, so a retried `PENDING` never overwrites a `SUCCEEDED`. Callbacks with no readable timestamp are never treated as stale, and the check can be turned off with `tahseel.webhooks.ordering`.
- Duplicate detection keys on the transaction id, falling back to the payload hash for callbacks that carry no transaction id.
- `php artisan tahseel:smoke` starts one real payment through a driver and prints the endpoint, reference, session, checkout URL or reference number, and the callback URL, so a merchant can prove their own keys work. It charges nothing, warns when the endpoint is not obviously a test host, and exits non-zero with the gateway's own message when the keys are rejected.

### Changed

- `PaymentSession` puts `checkoutUrl` before `clientSecret`.
- Webhook deduplication, ordering and the cache store they use are now config keys under `tahseel.webhooks` (`deduplicate`, `ordering`, `store`, `dedupe_ttl`).

## Initial groundwork (folded into 0.1.0)

Paymob only, intentions only.

### Added

- `Tahseel\Data\Money`, `Customer`, `LineItem`, `PaymentRequest`, `PaymentSession`, `WebhookEvent` and the `PaymentStatus` enum.
- `Tahseel\Contracts\Gateway` plus a `TahseelManager` driver registry with `Tahseel::extend()` for custom drivers.
- Paymob driver on the Intention API: `POST /v1/intention/` with `Authorization: Token sk_...`, and a Unified Checkout URL built from the public key and client secret.
- HMAC-SHA512 verification of the transaction processed callback over Paymob's 20 signed fields, compared in constant time.
- Webhook endpoint at `tahseel/webhooks/{gateway}` with replay protection, `WebhookReceived` plus `PaymentSucceeded`, `PaymentPending`, `PaymentFailed`, `PaymentRefunded` and `PaymentVoided` events.
- Idempotent payment creation through a cache-backed store.
- Pest suite with recorded Paymob fixtures, Larastan level 6 and Pint.
