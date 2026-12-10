# TBT Test Publisher
Version 0.1.0 — WordPress 6.x, PHP 8.0+.

Publish a test in one form under **TBT → Test Publisher** (Tools when Hub
is inactive). Only site administrators with publishing and upload permissions
can save. Select an existing media image, enter title, optional excerpt, and
the provider shortcode/URL, then publish. Entries use category 525 and the
existing tile query. Manage Publisher entries below the form; ordinary posts
are not altered. The source provider remains responsible for attempts, scoring
and its own access rules.

## Installation / deployment
- A normal plugin folder, `tbt-test-publisher/tbt-test-publisher.php`.
- GitHub Actions uses the same FTPS sync convention as TBT Test Maker.
  Required repository secrets: FTP_SERVER, FTP_USERNAME, FTP_PASSWORD,
  FTP_SERVER_DIR (e.g. /tbt-test-publisher/ for the chrooted TBT account).
- After review and merge, first installation requires a manual workflow run
  with allow_create checked; optionally dry_run first. Or install a ZIP first
  and let subsequent main merges update it. Activate in WordPress once.
- The first automatic push deploy fails safely if the folder is not installed.
  Updates use incremental sync and verify the main PHP filename; no wiping.
  FTPS uses the existing TBT host configuration (loose certificate validation),
  not plain FTP. Use strict certificate validation if supported by the host.
- No credentials in source; only secret references. No activation on upload.
- If the plugin is disabled, published catalogue posts still exist; embedded
  shortcodes use normal WordPress rendering and URL entries stop redirecting.
  Do not delete the source provider until its entries have been migrated.

## Tests
`php tests/test-source.php`, PHP lint, `node --check assets/js/admin.js`.
See [approved specification and manual test checklist](docs/SPEC-0.1.0.md).
