# tests/ — BeMart test framework

BeMart adopts the **BEAR.Skeleton 3-tier test structure**: the same
workflow assertions are written once and exercised at two transport
levels — in-process resource objects and a real HTTP request/response
cycle.

## Layout

```
tests/
├── Resource/      resource-unit tests (page://*, app://*)
├── Auth/          session-adapter tests
├── Module/        Ray.Di wiring tests
├── Router/        canonical resource router tests
├── Hypermedia/    in-process workflow tests
│   ├── CustomerInquiryWorkflowTest.php  semantic inquiry workflow
├── Http/          real-HTTP workflow tests
│   ├── CustomerInquiryWorkflowTest.php  extends Hypermedia\CustomerInquiryWorkflowTest
│   ├── HttpResource.php      ResourceInterface over a koriym/php-server + curl
│   ├── index.php             server entry — dispatches the html-test context directly
│   └── log/                  per-run request/response log (git-ignored)
└── Support/       shared workflow base and test exceptions
```

`be/tests/` holds the Be-domain layer tests and runs in the `resource`
suite.

## The three suites

`phpunit.xml` defines three test suites:

| Suite | Directories | What it proves |
|---|---|---|
| `fake` | `tests/Resource`, `tests/Auth`, `tests/Module`, `tests/Router`, `be/tests` | units behave in isolation |
| `hypermedia` | `tests/Hypermedia` | a full user workflow holds **in-process** |
| `http` | `tests/Http` | the same workflow holds over a **real HTTP / cookie boundary** |

## Workflow postconditions

A workflow test covers one feature area (`feature-*`) against the database;
user stories (`flow-*`) are rows in `tests/Story/LinkStories.php`.

A workflow test is not just "no exception while clicking through".
It should prove the semantic postcondition of the workflow whenever that
postcondition is visible through public affordances.

Default patterns:

- CRUD: create, read back, update, read back, delete, then read none.
- Registration: register, complete, then behave as the registered
  customer through sign-in, signed-in Top, or MyPage.
- Publish/edit flows: write in the admin surface, then read the result
  from the customer-facing or management surface.
- Notification/send flows: the workflow closes through complete,
  receipt/ticket evidence, and a public closure link; mail body, storage,
  and hidden side effects are asserted in Be / Resource / SQL contract
  tests. `CustomerInquiryWorkflowTest` intentionally shows this shape with a
  public `ticketId` because there is no inquiry body readback resource.
- Upload flows: in Resource/Hypermedia tests, use BEAR's `#[InputFile]`
  boundary with `Koriym\FileUpload\FileUpload::fromFile(...)`; in HTTP and
  browser tests, submit the same HTML form as multipart/form-data and prove
  the uploaded state by readback. Reference:
  https://bearsunday.github.io/manuals/1.0/ja/resource_param.html#%E3%83%95%E3%82%A1%E3%82%A4%E3%83%AB%E3%82%A2%E3%83%83%E3%83%97%E3%83%AD%E3%83%BC%E3%83%89%E3%81%AE%E3%83%86%E3%82%B9%E3%83%88

Do not add DB reads to a workflow test only to prove persistence. If the
saved state is not observable through a public resource, put that proof
in the command/storage/SQL contract layer and keep the workflow focused
on the hypermedia journey.

Web+DB completion evidence has a stricter browser-facing contract in
`docs/web-e2e/completion-evidence-rules.md`. In short: an unsafe browser
feature is not green because a page was reachable or a `Location` header
was returned. It is green only after the operation URL came from a public
form/link/rel/Location, the request used the same cookie and CSRF boundary,
and the resulting DB-backed state was read back with screenshot and JSON
evidence. When the browser finds a gap, first express it as a Hypermedia
or HTTP workflow regression, then fix the implementation.

CSRF is a browser boundary, and the tiers treat it as one. In the Fake and
SQL in-process contexts `FakeModule` stands both BEAR.Csrf gates down
(`FakeRequestToken` supplies `FakeCsrfToken`'s token, `AllowedOrigin` is
null), so resource tests never mention `csrfToken`; the gates themselves are
proved once in `tests/Resource/CsrfGateWiringTest.php`. The `hypermedia`
tier runs the real token gate over a real session: the test puts a token
into the session slot (`CsrfSessionKey::DEFAULT_NAME`) and the workflow
submits it as `csrfToken`; the same-origin gate is armed by
`WorkflowDbSession` binding `AllowedOrigin` explicitly in its override module
(`AppModule` installs the gate off by default), and is satisfied by also
binding `FakeRequestOrigin` because an in-process call carries no request
headers.
In the `http` tier only the servers started from `html-sql-index.php` and
`prod-json-index.php` run both gates for real: the client mirrors a token
through the `X-BeMart-Test-Csrf-Token` header and sends
`Sec-Fetch-Site: same-origin` as a browser would, and
`tests/Http/HttpSqlCsrfGateTest.php` proves a missing token or a cross-site
submit is refused with 403. The other HTTP front controllers boot a
`FakeModule` context, so their requests pass the gates without a token.
Rendered forms get their hidden `csrfToken` input from the Twig `csrf_field()`
function, which wraps BEAR.Csrf's `CsrfHiddenInput`;
`tests/Html/CsrfTokenRenderedTest.php` checks every rendered POST form carries
it filled and that no template spells the input by hand.

## Write once, run at two transports

Workflow tests extend `tests/Support/Hypermedia/AbstractWorkflowTest`.
The PHP projection implements `newResource()` with an in-process
`ResourceInterface`; the HTTP projection extends the same workflow class
and swaps only `newResource()` for `HttpResource`. Every workflow
assertion in the base class therefore runs again, unchanged, over real
HTTP. `WorkflowHttpProjectionTest` fails when a workflow has no HTTP
projection.

The two tiers are not redundant. The `hypermedia` tier runs the whole
workflow in one process against one injector — its DI singletons live
for the entire test. The `http` tier issues each request to a real
`php -S` server, where the front controller rebuilds the injector per
request and only the session cookie is carried between calls — exactly
as in production. Bugs where state lives in a request-scoped singleton
instead of the session — e.g. an in-memory cart — are invisible to the
`hypermedia` tier and caught only by the `http` tier.

## HAL follow contract

`follow()` is a GET navigation DSL. It follows a rel from the current
resource response and asserts the next response is `200 OK`.

For the in-process tier, `follow()` delegates to `ResourceInterface::href()`
and BEAR.Resource resolves the rel declared by `#[Link]`. For the HTTP tier,
`HttpResource::href()` reads the rendered HAL representation and follows
`_links.<rel>.href` with GET. HAL links do not carry an HTTP method.

Unsafe or idempotent action transitions such as `do*` therefore do not use
`follow()`. The workflow step calls `post()`, `put()`, `patch()`, or
`delete()` directly with the request payload it knows from the ALPS/profile
contract.

## Running

The suites that need no database run with `DATABASE_URL` emptied:

```bash
DATABASE_URL='' vendor/bin/phpunit --no-coverage                       # all suites
DATABASE_URL='' vendor/bin/phpunit --no-coverage --testsuite hypermedia
DATABASE_URL='' vendor/bin/phpunit --no-coverage --testsuite http
DATABASE_URL='' vendor/bin/phpunit --no-coverage --testsuite hypermedia,http
```

With `DATABASE_URL` empty, 3 prod-DB context tests fail by design
(`tests/EntryPoint`, `tests/Module`); they need a live MariaDB.

### Prerequisite for the `http` suite

The `http` suite starts a `php -S` server through `koriym/php-server`
and issues requests with `curl`; both the PHP binary and `curl` must be
on `PATH`. No separate `php-cgi` binary is needed.

`HttpResource` delegates the server lifecycle to `koriym/php-server` —
the maintained component BEAR's own test tooling uses. The one
BeMart-specific addition is a per-instance curl cookie jar, so the PHP
session survives across the workflow; the skeleton's stock `HttpResource`
targets stateless JSON APIs and omits cookie handling.

### A MySQL of your own

Runs that share one MySQL drop and recreate each other's database. To run
the SQL-backed tests beside another run, start a MySQL for your worktree:

```bash
start=$(bin/test-mysql start) && eval "$start" && composer test   # free port, data under var/mysql/
bin/test-mysql stop
```

Everything SQL-backed reads `DATABASE_URL` (host, port and database), and
the HTTP test servers pick free ports, so two worktrees run side by side.

## Known provisional aspects

These work today but are candidates for future consolidation:

- **Coverage is expanding area by area.** `*WorkflowTest` classes are the
  canonical workflow coverage; older routed HTML shims are not part of this layer.
