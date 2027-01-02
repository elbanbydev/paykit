# Security and logic audit

An attack pass against this package, run the way an outside attacker would: a threat model first ([threat-model.md](threat-model.md)), then tests that try each attack, then a fix and a regression test for everything that broke. Arabic version: [docs/ar/security-audit.md](ar/security-audit.md).

Every attack below is a test in `tests/Feature/SecurityAttackTest.php`. Run them with:

```bash
vendor/bin/pest --filter=SecurityAttackTest
```

## Findings

Seven things were wrong. All seven are fixed, each with a test that fails if the fix is removed.

| # | Severity | Finding | Fix |
| --- | --- | --- | --- |
| F-01 | High | **Idempotency race.** `createPayment()` read the idempotency key, called the gateway, then wrote the key. Two requests carrying the same key that arrived together both read nothing and both created a payment: a double charge. | The store now hands out an atomic claim before the gateway is called. The loser waits for the winner's session and, if it never appears, throws `ConcurrentPaymentException` instead of charging again. The claim is released when the call fails, so a retry still works. |
| F-02 | Medium | **URL injection through redirect and callback URLs.** `notificationUrl` and `redirectionUrl` were passed to the gateway unvalidated, so a `javascript:`, `file:` or `data:` URL could be handed to the gateway and then to the customer's browser wearing the gateway's name. | Only absolute `http` and `https` URLs are accepted now; anything else throws `InvalidPaymentRequestException`. |
| F-03 | Medium | **Integer overflow on absurd amounts.** `Money::of()` accepted a numeric string of any length, so 30 nines overflowed the minor-unit integer and the amount became a float (or a `TypeError`), not a rejection. | More than 12 digits of major units is refused. 999,999,999,999.99 is far past any real payment and still fits in 64 bits. |
| F-04 | Low | **Control characters in a payment reference.** A reference with a newline was accepted and went into gateway payloads, signatures and logs. | References containing control characters are refused. |
| F-05 | Low | **Unknown gateway name returned 500.** `POST /paykit/webhooks/not-a-gateway` let Laravel's `InvalidArgumentException` escape, producing a 500 and a stack trace in the log. | It answers 404 with a short JSON body. |
| F-06 | Low | **The idempotency store could not be replaced.** The manager built it privately, so an application with a Redis-backed queue or a custom store had no way in. | `Paykit\Contracts\IdempotencyStore` is bound in the container as a singleton and can be swapped. |
| F-07 | High | **A currency's minor unit was assumed to be a hundredth.** `Money` multiplied and divided by 100 for every currency, so a KWD amount built from minor units was sent to the gateway ten times too large (1500 fils, which is 1.500 KWD, went out as `15.00`), and a zero-decimal currency went out a hundred times too large (1000 JPY was sent to Stripe as `100000`). Inbound amounts were rounded to hundredths, so a real fils callback no longer matched the order's amount. | The scale now comes from ISO 4217's minor-unit table in `Paykit\Support\Currency`: 3 decimals for KWD, BHD, OMR, JOD and the other dinars, 0 for JPY, KRW, VND, CLP and their neighbours, 2 for everything else. `Money::of()`, `toMinor()`, `toDecimalString()`, `format()` and the three drivers that kept their own scale list (Tap, Tabby, Tamara, plus MyFatoorah's rounding) all read that one table. An amount with more decimals than its currency has is refused, not rounded. This closes C2 in the threat model. |

One improvement came out of the amount-tampering attack rather than a bug: the package cannot compare a callback's amount with the order, because it does not store orders. What it can do is make the check one line, so `WebhookEvent::matchesAmount(Money $expected)` now exists and the README says to call it before fulfilling anything.

## What was attacked and held

Each line is a test that would fail if the protection disappeared.

**Signature verification.** No signature, an empty signature, a signature made with another secret, a signature from another gateway, a truncated signature, a padded signature and an upper-case Paymob HMAC were all tried. Paymob is read from the `hmac` query parameter only, Kashier from the `x-kashier-signature` header only, Fawry from `messageSignature` in the body, Geidea from `signature` in the body. Putting the signature where the driver does not look is rejected. Every comparison goes through `Paykit\Support\Signature::equals()`, which hashes both sides to a fixed length before `hash_equals`, so neither a byte-by-byte attack nor a length probe against a correct signature is available.

**Currency scale.** A KWD amount of 1.500 was followed from `Money::minor(1500, 'KWD')` to the Tap and MyFatoorah wire formats a 1000 JPY amount to Stripe's `unit_amount`, in `tests/Feature/CurrencyScaleTest.php`, with the same 1.500 KWD read back out of a signed Tap and MyFatoorah callback in those drivers' own tests. Each one would have been a payment for ten or a hundred times the money before the scale became the currency's own.

**Tampering after signing.** A valid Paymob, Kashier, Fawry and Geidea callback was each modified after signing (the amount changed to 1) and re-posted. All four are rejected, because the signature covers the amount.

**Replay and ordering.** The same callback twice dispatches once. A re-signed payload with the same transaction id but a different body is dropped as a duplicate. An older callback that arrives after a newer one is dropped as stale. A callback with no timestamp is never called stale, which is the honest choice: without a timestamp there is nothing to order by.

**Mass assignment and the panel.** `ManualPayment` is guarded with `['*']`, so nothing from a request can be filled. Posting `amount_minor`, `currency` and `status` alongside an approval changes none of them. The panel answers 403 with no signed-in user and 403 without the Gate ability; both write routes carry the `web` middleware, which carries CSRF; an unknown reference is a 404; approving twice dispatches one event; an expired payment cannot be approved; the decision is taken under a row lock so two clicks cannot both settle.

**Uploads.** A PHP file renamed to look like a receipt is rejected by the MIME rule, an oversized file is rejected by the size rule, the stored name is a UUID with the guessed extension, the directory is the payment's own reference, and the disk is private. Proofs are streamed only through the panel route, behind the same ability, and a traversal reference is a 404.

**Hostile gateway responses.** A response that is not JSON becomes a `GatewayException` rather than a crash. A 500 from the gateway becomes a `GatewayException` and releases the idempotency claim.

**Malformed shapes on every driver.** Twenty-six gateway routes, each posted six hostile bodies - an empty body, a body that is not a callback, the signature sent as an array in the query string, the signature sent as a header, nulls where values belong, and arrays where scalars belong - answer a 4xx and dispatch nothing. The failure this rules out is the 500: an uncaught `TypeError` inside a driver becomes a stack trace in the log and a retry from the gateway, and the body is attacker-controlled. `tests/Feature/HostileCallbackShapeTest.php` is the test.

**Secrets.** No exception message contains a secret key, an API password or the expected signature. `paykit:check` prints configuration state, never values.

**Language level.** No `unserialize`, `eval`, `shell_exec`, `passthru`, `proc_open` or `popen` anywhere in `src/`, asserted by a test that scans the tree.

**Dependencies.** `composer audit` on a fresh resolution of `composer.json` reports no advisories, and it runs on every push in CI (the `Dependency advisories` job) so this line cannot go stale between hand-run audits the way it did in December. The repository commits no lock file, so there is no pinned set to audit: what CI audits is what an application resolving these requirements today would install.

## Residual risk

Stated plainly, because a clean audit report is a lie.

1. **Ordering is atomic only where the cache can lock.** The stale check now runs under a short lock on stores that support locks (Redis, database, file, array, Memcached). On a store that cannot lock, it stays read-then-write, so two callbacks in the same instant can both count as fresh. Both carry valid signatures, so the exposure is a rare double dispatch of an out-of-order pair, not a forgery.
2. **The package cannot police the amount.** It does not store orders. `matchesAmount()` makes the right check easy; it does not make it mandatory. An application that ignores it can still fulfil a callback for the wrong amount. The README's callback section and the quickstart now show that comparison as a step of their own, in both languages, with what a mismatch should do; a test fails if a rewrite drops it. It is still the application's check to make.
3. **CSRF depends on the middleware list.** The panel ships with `['web']`, which includes `ValidateCsrfToken`, and a test pins that. An application that replaces the middleware list with something without CSRF removes the protection, and the package will not stop it - but `paykit:check` now warns when the panel is registered without the `web` group, so the change is visible before someone finds it the hard way.
4. **The webhook route is not rate limited by default.** Each rejected request still costs a hash. The route takes middleware from config, and a `throttle` there is recommended in the README, but it is not forced: a throttle that is wrong for a busy merchant silently drops real callbacks, which is worse. `paykit:check` warns when the route has no throttle at all, and says in the same breath that a throttle has to be sized for the merchant's own peak, so the warning does not push anyone into the failure it is trying to prevent.
5. **Dedupe and ordering need a shared cache.** With the `array` or `file` cache on more than one server, each server keeps its own memory and the same callback can be dispatched once per server. The README says so, and `paykit:check` warns when the store resolves to `array` or `null`, where it does not work at all - the multi-server `file` case is not something a command can see from configuration.
6. **No antivirus on uploads.** A PDF that is also a malicious document passes the MIME check. Serve proofs with `Content-Disposition: attachment` (which the panel does) and do not render them in the panel's own origin.
7. **The panel's authority is the application's.** The package asks a Gate ability. Whether that ability is scoped tightly enough (a cashier versus an owner) is the application's decision.
8. **No live gateway was ever contacted.** Every driver's shape is verified against its own documentation and against a local mock, not against the provider's servers. See [sandboxes.md](sandboxes.md) for what is still unproven.
9. **Timing (closed in 0.6.1).** Every comparison now goes through `Paykit\Support\Signature::equals()`, which hashes both sides to a fixed 32 bytes before `hash_equals()`. Neither the length nor the contents of a presented signature change how long the answer takes, so the length leak this item used to describe is gone, and a test scans `src/` so a new driver cannot hand-roll `hash_equals()` again.
10. **Paymob's signature does not cover the merchant reference.** Paymob's HMAC is computed over its 20 documented transaction fields, and `merchant_order_id` and `special_reference` are not among them. So the `reference` on a Paymob callback is Paymob echoing back what the merchant sent, not a signed claim about which order the money is for. Someone who has seen one valid callback (a log, a shared staging endpoint) can re-post it with a different reference and the signature still verifies: the transaction id, amount, currency and status cannot change, but which order it is filed against can. What closes it is on the application's side and the package already makes it one line - match the callback to your order by the transaction id or Paymob order id you stored when you created the payment, and compare the amount with `matchesAmount()` before fulfilling anything. A 1 EGP transaction re-pointed at a 500 EGP order fails that comparison. This is Paymob's documented scheme, not a defect the package can patch: adding `merchant_order_id` to the HMAC would reject every real callback.

## v0.2.1 additions: second pass

A separate review of the v0.2.1 additions (audit trail, customer status endpoint, panel search and CSV export, transfer-reference uniqueness, limits, expiry) found six more problems. All six are fixed with tests.

| # | Severity | Finding | Fix |
| --- | --- | --- | --- |
| F-07 | Medium | **The duplicate-reference check ran after the proof upload.** A refused duplicate left its uploaded file on the disk, so repeated junk references filled storage. | The check now runs before any file is stored. |
| F-08 | Medium | **An idempotency key was shared across gateways.** The session was stored under `sha1($key)` with no gateway in the key, so a merchant who retried a failed payment on a fallback gateway with the same key was handed the abandoned gateway's session: no payment through the gateway they asked for, and an application that believes it created one. This is threat-model item E3. | The key is scoped to the driver that used it. The same key on two gateways is two payments; the same key on one gateway is still one. |
| F-08 | Medium | **The duplicate check was case- and space-sensitive.** `TRX 12`, `trx12` and ` TRX12 ` passed the check as three different references even though the unique index on `transfer_reference` may see them as one, depending on the database collation. | References are normalised (trimmed, inner whitespace collapsed, uppercased) before the check and before storage. |
| F-09 | Medium | **A race past the duplicate check surfaced as a raw database error.** Two requests in the same instant both passed the check and the second hit the unique index. | The `QueryException` from the unique index is caught and re-thrown as `DuplicateTransferReferenceException`, the same answer a normal duplicate gets. |
| F-10 | Medium | **An expired payment with a receipt in hand could never be decided.** The window check refused every decision after `expires_at`, including a human approving a receipt that arrived in time. `paykit:manual:expire` also swept `awaiting_review` rows, deleting payments a human was looking at. | The window refusal now applies only to payments nobody answered (`pending`). `expireOverdue()` expires only `pending` rows unless the new `expire_awaiting_review` config (off by default) is turned on. This reverses the v0.1 note that an expired payment can never be approved; it is deliberate, and the README says so. |
| F-11 | Low | **`_` and `%` in panel search were LIKE wildcards.** Searching for a transfer reference containing `_` matched everything one character wide. | Search terms are escaped with an explicit `ESCAPE '!'` clause. |
| F-12 | Low | **A failed audit write broke the payment flow.** The audit insert ran in-line, so a database hiccup on the log table could fail an approval. | Audit writes are wrapped in `try/catch` and reported through Laravel's exception handler instead. The `ManualPaymentAwaitingReview` event now fires before the audit row, so listeners hear about a payment even if the audit table is down. |

Residual risk specific to the v0.2.1 additions, stated plainly:

- **A rejected or expired reference stays used.** A customer who mistypes their transfer reference, gets rejected, and pays again with the same reference is refused. That is the safe direction (the reference is the anti-double-spend key) but support should know it.
- **First-submitter griefing on receipt numbers.** Anyone who learns a payment's unguessable reference can attach any transfer reference to it first. The rate limit on the proof route (`proof_middleware`, default `['web', 'throttle:30,1']`) is the only brake.
- **The status endpoint is unauthenticated.** Anyone holding the unguessable reference can read `status`, `amount` and `expires_at` — nothing else. It is rate limited the same way.
- **Limits are in minor units whatever the currency**, and are enforced at creation only. Changing them later does not touch open payments.
- **The CSV export carries PII** (names, phones, references) behind the panel ability. Formula injection is neutralised; who can open the file is still your Gate.
- **The unique index can fail to build on existing data.** If `transfer_reference` already has duplicates, the migration refuses until they are cleaned up.

## State-transition review (logic pass)

A dedicated review of every payment state transition across all five drivers ([state-transitions.md](state-transitions.md) is the full table) found seven more problems. All seven are fixed with tests in `tests/Feature/StateTransitionTest.php` and `tests/Feature/ManualRulesTest.php`.

| # | Severity | Finding | Fix |
| --- | --- | --- | --- |
| L-01 | Critical | **A status change on the same transaction id was dropped as a replay.** The dedupe key was the transaction id alone. Paymob cash/wallet payments report pending then success on ONE transaction id; Fawry keeps one `fawryRefNumber` from NEW to PAID; Geidea keeps the PAY transaction id from initiated to success. In every case the success callback was answered `duplicate` and `PaymentSucceeded` never dispatched: money arrived and the application was never told. | The dedupe key now includes the normalised status: same transaction, same state, twice, is a replay; a new state is not. |
| L-02 | High | **Fawry ordering never ran.** `paymentTime` is epoch milliseconds, which no date parser reads, so the stale check silently never applied to Fawry. | Epoch numbers are handled directly: 13 digits as milliseconds, 10-11 as seconds. |
| L-03 | High | **Geidea ordering never ran.** Ordering used the order's `createdDate`, constant across its callbacks, so no Geidea callback could ever be older than another. | Geidea events now carry the signed per-callback `timeStamp` (day-first format, parsed as such). |
| L-04 | High | **A Geidea refund callback read as a second success.** Geidea keeps the signed `status` at `Success` on a refund and puts `Refunded` in the unsigned `detailedStatus`, which the parser ignored, so `PaymentRefunded` never fired. | When the signed status is `Success`, a `detailedStatus` of refunded/voided now maps to refunded/voided. detailedStatus is unsigned, so it is trusted only in that direction; this is a documented residual risk below. |
| L-05 | Medium | **Kashier called every unknown status `pending` and dispatched it.** `status` is a signed field, so an unknown value is genuinely new (a refund, a new Kashier state), and labelling it pending misstates the money. | Unknown signed statuses are refused with a 400, like Fawry and Geidea already did; refund/void status names are mapped per Kashier's docs (unverified live). |
| L-06 | Medium | **A proof upload could resurrect an expired manual payment.** `submitProof` read and wrote the row without a lock, so an expiry landing while the screenshot uploaded was overwritten back to `awaiting_review` after `PaymentFailed` had already been dispatched. | Submission now holds the row lock and re-checks decidability under it; a refused upload is deleted from the disk. |
| L-07 | Low | **A resubmitted screenshot orphaned the previous file.** | The replaced file is deleted after the new one saves. |
| L-08 | Medium | **The panel hid the decision buttons for an expired payment with a receipt in hand**, contradicting the rule the backend enforces since the review pass (a receipt-holding payment can be decided however late). The only way to decide one was the API. | The panel now shows Approve/Reject for every `awaiting_review` payment, expired or not. |
| L-09 | Medium | **A rejected or expired manual payment had no way back.** A stranger who attached a receipt number first, or a mistyped reference the human already rejected, locked the real customer out for good. | A human can now reopen a rejected or expired payment (panel button and `ManualPayments::reopen`): proof goes back to review, a fresh window otherwise, the trail records it, and the application hears `PaymentPending`. Approved stays final. |

Residual risk this pass added or restated, plainly:

- **An approved manual payment is final by design**: reversing it is a refund, which the manual driver does not model. A mistaken approval is settled outside the package.
- **Geidea's `detailedStatus` is not signed.** Someone holding a captured genuine callback can replay it with the field flipped to `Refunded`. The signed per-callback timestamp keeps such a replay ordered after the real success, and dedupe keys differ by status so it dispatches once. It cannot turn a refund into a success. Applications that act on refunds should confirm through the Geidea API, which the package's refund call already does.
- **A Paymob refund callback without `merchant_order_id`** orders by Paymob's order id while the success ordered by the merchant reference; the two never compare, so a late success after such a refund still dispatches.
- **Timestamp ties** (two Paymob transactions created in the same second) both dispatch; Paymob gives no finer time.
- **Kashier refund/void status names** come from Kashier's documentation, not a live callback.

## Post-v0.2.2 additions review (Dec 3, 2026)

A short pass over everything added after v0.2.2 (the open pull requests): the Arabic/RTL panel localization, panel pagination, `paykit:check` warnings, `Paykit::fake()`, `paykit:manual:prune-proofs`, the CI changes and the new docs.

Findings, plainly:

- **No new trust boundary was added.** The localization reads a server-side config value; statuses render through the enum; pagination parameters pass through Laravel's paginator and Blade escaping.
- **`paykit:manual:prune-proofs` deletes files named by `proof_path`.** Those paths are generated by the package itself on upload (`Storage::putFile` style server-side names), never taken from a request, so a path like `../../` cannot arrive through the proof route. Only console users can run the command, and only rows whose status is approved or rejected are touched.
- **`Paykit::fake()` is a loaded foot-gun only if called outside tests**: after it runs, `createPayment` returns sessions no gateway ever saw. It swaps nothing on its own; a merchant has to call it. Documented as test-only.
- **The `paykit:check` warnings read config and print**; they change nothing and keep failing only on missing keys, as before.
- The new GitHub issue/PR templates warn against pasting secrets, but templates cannot enforce that.

Residual risk unchanged from the sections above.

## Webhook decision log (Dec 6, 2026)

A new, off-by-default log line per callback (`paykit.webhooks.log.enabled`). What it can and cannot do, plainly:

- **What it writes:** the decision (`accepted`, `duplicate`, `stale`, `rejected`, `invalid`), the gateway name, the normalised status, the merchant reference, the gateway's order id and transaction id, the reason for a refusal, and the source address. Gateway name and reason are truncated (40 and 200 characters) so a crafted route segment or a long exception message cannot flood a log line.
- **What it never writes:** the gateway payload, and anything from it beyond those normalised fields. A callback body can carry cardholder data (Paymob's `source_data.pan`, the card brand, a masked number); a log file is the wrong place for it, and PCI scope grows the moment it lands there. A test posts a real Paymob fixture with the log on and asserts the masked number, the card brand and the payload keys are absent.
- **No new trust boundary.** The values written are the ones already returned to the gateway in the JSON body and already carried by the dispatched events. The refusal reason comes from exceptions that are built without secrets (see "Secrets" above); a test asserts the HMAC secret does not appear.
- **Residual risk, stated plainly:** the log now holds references, transaction ids and source addresses, so it inherits the retention and access rules of whatever channel it writes to - that is the application's log, not the package's. Point it at a channel that is not world-readable, and do not ship those lines to a third-party log service whose retention you have not agreed. With the log off (the default) nothing changes.

## Signature comparison consolidation (Dec 8, 2026)

Every signature comparison in the package - 29 of them across 22 files, in all 26 gateway drivers - now goes through `Paykit\Support\Signature::equals()`.

- **What changed:** both sides are hashed with SHA-256 to 32 bytes, then compared with `hash_equals()`. Before, `hash_equals()` returned as soon as the two strings had different lengths, so how long an answer took said whether the length of the presented signature was right. Paymob and Kashier lower-case the incoming digest before comparing, which made that reachable there; the other drivers inherit the fix without changing their own recipes.
- **What did not change:** every driver still normalises its input exactly as its provider documents (lower-casing hex, trimming, base64 and URL decoding) and compares the same strings it compared before. The 705 tests that existed before this change all pass unchanged, including every per-driver "rejects a bad signature" case; 9 new ones cover the helper and the scan.
- **One new refusal:** an empty signature is never a match, on either side. Every driver already refused a missing header; this makes a future driver that forgets the check fail closed instead of comparing two empty strings.
- **Pinned:** `tests/Feature/SecurityAttackTest.php` (I4) scans `src/` and fails if `hash_equals()` appears anywhere but the helper, so the consolidation cannot quietly erode. `tests/Unit/SignatureTest.php` covers the helper: equal, one byte off, truncated, padded, case-different, empty on either side, and a 100 KB input.
- **Honest scope:** this is defence in depth. The length of a signature is not worth much on its own and no live attack against this package depended on the leak. It is closed because it was the last item on the residual list the package could actually fix.

## Dependencies and advisories (Dec 14, 2026)

Paykit requires seven `illuminate/*` components and nothing else at runtime. It has no HTTP client of its own: every gateway call goes through Laravel's `Http` facade, which uses Guzzle from the application's dependency tree.

`composer audit --no-dev` against this repository's own lock on Dec 14 reported 13 advisories across three packages: `guzzlehttp/guzzle` (2), `laravel/framework` (9) and `nesbot/carbon` (2).

- **The two Guzzle ones reach Paykit's path.** Below 7.17.4 it misreads response header lines as separate headers; below 7.17.1 it discloses proxy credentials to a tunnelled origin. Paykit reads status codes and bodies from gateway responses through that client, so both matter here. This repository's lock was on 7.17.0 when the check ran.
- **The framework and Carbon ones are the application's versions to update.** They include validation and URL-generation fixes that no package can apply from inside; Carbon's are CPU-exhaustion paths in date formatting. `composer audit` in the application is the command that finds them, and this audit does not claim otherwise.
- **What the package does about the Guzzle ones:** `composer.json` now declares a conflict with `guzzlehttp/guzzle` below 7.17.4 and with 8.0.0 up to 8.6.3, so an application that tries to install Paykit beside an affected client gets a resolution error naming the package instead of a silent install. That is a constraint on resolution, not a runtime check: nothing in Paykit inspects the installed Guzzle version when it sends a request.
- **Honest limit:** Paykit cannot patch its dependencies for the application and does not vendor its own HTTP client to escape them. Keeping the application's dependencies patched stays the application's job.

**Checked again on Dec 16, 2026:** the same command in this repository now reports none, with or without `--no-dev`. A full `composer update` resolved `laravel/framework` 12.77.0, `nesbot/carbon` 3.15.2 and `guzzlehttp/guzzle` 7.19.0, each past the ranges the Dec 14 run flagged. That says nothing about your application - it is this repository's own dependency tree, and the framework and Carbon advisories are still fixed only by updating your versions. It is recorded here so the Dec 14 count is not read as the current state.

**Checked again on Jan 2, 2027:** the command reports 11 packages with advisories, with or without `--no-dev` - `symfony/http-foundation`, `symfony/http-kernel`, `symfony/mime`, `symfony/mailer`, `symfony/routing`, `symfony/error-handler`, `guzzlehttp/guzzle`, `league/commonmark`, `nesbot/carbon`, `egulias/email-validator` and `nette/utils`, several of them high. All eleven are transitive runtime dependencies of the `illuminate/*` components rather than anything Paykit pins itself, and every one had a patched release. The working copy this was run in had resolved its tree before the December advisory batch, so the numbers describe a developer's tree, not a merchant's install; after updating it, the same command reports none, with or without `--no-dev`, and the whole suite passes on the new set (`symfony/*` 7.4.28, `guzzlehttp/guzzle` 7.19.2, `league/commonmark` 2.13.3, `nesbot/carbon` 3.17.0, `egulias/email-validator` 4.0.7, `nette/utils` 4.1.7).

That is the third time this check has found a set behind - Dec 14, clean on Dec 16, 11 packages on Jan 2 - and the two-week gap in between is the whole argument for running it in CI. An audit recorded by hand is a photograph, and this page is read months later.

## What this audit did not cover

- The host application: whether it marks the order paid, whether it calls `matchesAmount()`, whether it stores keys outside `.env`, whether its own routes leak.
- The gateways' servers and their key handling.
- MySQL and PostgreSQL row-locking differences: the manual decision uses `lockForUpdate()` and the tests run on SQLite, where the lock is a no-op. The unique index on `reference` is the guarantee that does not depend on the engine.
- Denial of service at the network layer: request size limits, HTTP/2 floods, TLS.
- PCI DSS scope. Card data never reaches this package.
