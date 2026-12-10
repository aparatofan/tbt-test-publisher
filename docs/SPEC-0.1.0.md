# Test Publisher 0.1.0 — approved scope (10 December 2026)

Site administrator publishes a normal WordPress post into category 525 from
TBT Hub → Test Publisher. Required: title, image selected from Media Library
and activity source. Excerpt is optional. The preview is illustrative of the
existing tile, not a change to the Divi category layout. Remember the last
successful source per user. Edit existing Publisher entries using the same
form; do not import, modify or delete legacy category posts.

## Source and access
- TBT Test Maker: one [tbt_test test="slug"] shortcode; require a published
  test, use TBTTM_Urls::test_url() at request time, or render the shortcode in
  the dedicated player view if no player page is configured.
- QSM: one [qsm quiz=ID] shortcode or [mlw_quizmaster quiz=ID]; render directly
  in a minimal page with normal theme header/footer and WordPress content
  pipeline (no article layout).
- Multidecker: HTTPS URL under multidecker.com (including subdomains).
- Other: HTTPS URL or a single registered shortcode, trusted site admin only.
  No HTML, nested or enclosing shortcodes. URLs must not contain credentials.
- The tile uses its original WordPress permalink, so all existing access
  checks run before a temporary redirect or minimal template. No global
  permalink filter; no redirect on previews, feeds, embeds, password-locked
  posts, or unpublished entries. TBT Access's enforcement runs at priority 15;
  publisher responds later. Existing provider permission checks remain intact.
- Metadata _tbtpub_source marks publisher posts; _tbtpub_url stores a URL;
  shortcode sources store canonical shortcode in post_content. No new table.
  No changes to provider data or WordPress access grants.

## Verification
CI: PHP lint + source validation fixtures, JS syntax. Manual on real site:
activate plugin, check submenu and gallery, create each source, verify tile,
edit and verify unchanged legacy posts; test logged-out/locked/authorized
viewer and provider-disabled state. Review PR before release. First deploy
requires explicit manual allow_create (or prior ZIP installation/activation).
