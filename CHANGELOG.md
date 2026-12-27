# Changelog

## Unreleased

### Fixed
- The collector sends the current version in its user agent (was always `1.0`). The version
  number is now in one place only (`php/data_lib.php`).
- `.htaccess` files no longer use `Options` and `ForceType`. Servers that do not allow them (e.g.
  ISPConfig 3.4.1) answered with HTTP 500 or ignored them and wrote a warning for every request.

## 1.1.0 – 14 December 2026

### Added
- English and German page, each with its own address, language switch, `hreflang` links, texts
  and formats per language (`languages`, `language_config`). Without these keys the page stays English.
- Slogan next to the header logo (`site_slogan`).
- Values of every chart as a table to fold out (average, lowest and highest value per period).
- Links to other sites of the operator can carry language and theme (`link_params_hosts`),
  list of these sites in the footer (`footer_sites`). Both are off by default.
- Data gaps are shown at their true length on the time axis.

### Changed
- Design based on the FMCE web kit 1.3 (`css/fmce-design.css`): header, page head, footer,
  theme button, Top button and cookie notice as on the FMCE websites; `css/style.css` only
  holds the additions of the status page.
- The theme changes without reloading the page.
- Poppins as WOFF2 subset (about 12 KB per weight instead of 72 KB), WOFF files removed.
- Charts with TradingView Lightweight Charts 5.3.0 from the own server instead of Google
  Charts: the page loads nothing from other servers any more. New files `js/fmce-charts.js`
  and `css/fmce-charts.css`; `js/google_corechart.js` removed.
- Key figures in the page head, charts over the full width, node details as cards.
- Peer table on narrow screens: scrolls sideways, the address column stays visible.
- Node links and donation moved below the peer table.
- New preview images (`img/og-image_*.jpg`, German: `img/og-image_de_*.jpg`) and README screenshots.
- Bitcoin icon and favicon from web3icons; unused `img/favicon.png` and `img/logo.png` removed.

### Fixed
- Phones: a long host name in the page title no longer makes the page scroll sideways.
- Screens of about 760 to 960 px: the peer table no longer makes the whole page scroll sideways.

## 1.0.0 – 25 November 2026

First release of FMCE Node Status, a continuation of bitcoind-status by Craig Watson.

### Added
- Collector (`php/collector.php`): one cron job for all data sources, each with its own
  interval, parallel RPC batch, lock file, atomic writes, status (`--status`).
- Charts for estimated fee and Bitcoin price (BTC/USD); all charts from one definition.
- Background refresh of the page, peer table with pages and keyboard sorting.
- Optional rank and Peer Index from btcnodes.io (rate-limited).
- Dark and light theme, display formats for date, time and numbers, time zone setting.
- Imprint and privacy links, cookie notice, preview image and structured data.

### Changed
- PHP 8.0+ (tested with 8.3 to 8.5), `strict_types`, docblocks.
- New configuration file; data files in `data/` instead of `/tmp`.
- Geolocation via ip2location.io, only for public IP addresses.
- Uptime via RPC; free disk space of a remote node via a small helper script.
- Peer addresses: one parser for IPv4, IPv6, Tor, I2P and CJDNS; masking for all formats;
  `hide_dark_peers` hides all peers that are not on the public internet.

### Removed
- `stats.php`, `peercount.php` and the cache scripts (replaced by the collector).
- Google Analytics, jQuery, bitnodes.io data, unused configuration keys.

### Security
- `.htaccess` for Apache 2.4: blocked folders, hidden files and `.git/`, HTTPS redirect,
  security headers, Content Security Policy without `'unsafe-inline'`.
- The page makes no requests to other services; RPC over TLS checks the certificate by default.
- Page cache fingerprint without access data; escaped output everywhere.
