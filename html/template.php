<?php
/**
 * FMCE Node Status
 * Main template.
 *
 * @category File
 * @package  NodeStatus / BitcoinStatus
 * @author   Craig Watson <craig@cwatson.org>
 * @license  https://www.apache.org/licenses/LICENSE-2.0 Apache License, Version 2.0
 * @link     https://github.com/craigwatson/bitcoind-status
 *
 * Modifications Copyright 2023-2026 FMCE Concept UG
 * @author   FMCE Concept UG
 * @link     https://fmce.de
 * @author   Frank Maroke
 * @link     https://github.com/FMaroke/node-status
 * CoAuthor: Claude / Claude Code - Opus 5.5
 *
 * This file has been modified by FMCE Concept UG:
 * - Compatible with PHP 8.0+, optimised for PHP 8.4 / 8.5,
 * - collector status: notices for missing, outdated or failed data,
 * - BTC/USD price chart, chart notices while data is being collected,
 * - date, time, numbers and bytes formatted with the display formats of
 *   config.php (formatNumber, formatDateTime, formatBytes, formatDuration),
 * - peer table sorts by raw values (sorttable_customkey), independent of the format,
 * - background refresh (js/refresh.js) instead of <meta http-equiv="refresh">:
 *   changing parts are marked with liveStart()/liveEnd(),
 * - imprint and privacy links in the footer, cookie notice (all switchable in config.php),
 * - page cache message only with 'debug' => true, inside the refreshed area,
 * - peer table shown in pages (js/peer-pager.js, 'peers_per_page'),
 * - long peer user agents shortened ('peer_agent_max_length'), full text as tooltip,
 * - search engines and link previews: meta generator, Open Graph preview image,
 *   JSON-LD structured data, "Powered by" line in the footer,
 * - semantic HTML5 markup,
 * - accessibility,
 * - new CSS grid layout,
 * - local QR code generation,
 * - dynamic chart loading from the chart registry,
 * - output escaping and theme-aware node link images,
 * - user agents with separators (formatUserAgent), "n/a" for missing peer times
 *   and versions, sort hint only together with the table,
 * - footer: IP2Location note only with active geolocation, FMCE donation line
 *   always shown (NODE_STATUS_DONATION_ADDRESS),
 * - "node not reachable" only counts node jobs that are enabled,
 * - canonical URL and admin e-mail only if valid, logo without a second
 *   reading of the page title (alt="", link with aria-label), repository URL
 *   from NODE_STATUS_REPO,
 * - all charts drawn by one script (js/charts.js) from the chart registry
 *   (data-chart), aria-label with title and latest value, IP cell without
 *   line break between flag and address,
 * - unknown 'timezone' in config.php: notice only with 'debug' => true,
 * - address column sorts by network, then address (Tor/I2P/CJDNS marked),
 * - rank and peer index at btcnodes.io ('display_btcnodes_info'), link to the
 *   node page (only with 'display_ip'), footer line "Node ranking by btcnodes.io"
 *   only while the collector job is enabled,
 * - every peer table column has a fixed sort type (sorttable_alpha /
 *   sorttable_numeric) and a sort key: client and version, inbound/outbound,
 * - FMCE web kit (css/fmce-design.css): header, page head with the title, footer,
 *   theme button, Top button and cookie notice as on the FMCE websites; logos and
 *   node link images for both themes (themeImages), so the theme changes without reload,
 * - key figures in the page head, charts over the full width, node details as cards,
 *   peer table scrolls sideways on narrow screens (address column stays visible),
 *   node links and donation below the peer table, Bitcoin icon from web3icons,
 * - charts with TradingView Lightweight Charts from the own server (js/fmce-charts.js),
 *   title and latest value as text, values of every chart as a table to fold out,
 * - links to other sites of the operator carry language and theme ('link_params_hosts'),
 *   list of these sites in the footer ('footer_sites'); both off by default,
 * - texts translated with t() (php/language.php), language switch in the header, hreflang links.
 *
 * SPDX-License-Identifier: Apache-2.0
 */

// ---------- Page logic (before any HTML output) ----------
// Theme: default from config, overridden by the visitor's choice (cookie set by js/node-status.js).
$theme     = (($config['css_style'] ?? 'dark') === 'dark') ? 'dark' : 'light';
if (isset($_COOKIE['theme']) && in_array($_COOKIE['theme'], ['dark', 'light'], true)) {
    $theme = $_COOKIE['theme'];
}
$language   = pageLanguage();
$themeLabel = t(($theme === 'dark') ? 'Switch to light theme' : 'Switch to dark theme');

// Header logo: path (relative to the web root) from config 'site_logo_dark' / 'site_logo_light'.
// A missing key falls back to the other variant; without a logo the header shows the page title.
$logoDark  = (string) ($config['site_logo_dark'] ?? $config['site_logo_light'] ?? '');
$logoLight = (string) ($config['site_logo_light'] ?? $config['site_logo_dark'] ?? '');
// Slogan next to the logo (config 'site_slogan'): '|' starts a new line
$sloganLines = array_filter(array_map('trim', explode('|', (string) ($config['site_slogan'] ?? ''))), 'strlen');
$canonicalUrl = languageUrl($language);   // '' without a valid 'canonical_url'
$logoHref     = $canonicalUrl;
$otherLanguages = array_values(array_diff(getLanguages($config), [$language]));
$adminEmail   = filter_var((string) ($config['admin_email'] ?? ''), FILTER_VALIDATE_EMAIL);   // false if not valid
// Collector status (read on every request, not from the page cache)
$collectorStatus = getCollectorStatus($config, time());
$collectorJobs   = getCollectorConfig($config)['jobs'];
$nodeMissing     = !empty($data['node_data_missing']) || !isset($data['blocks']);
$showDebug       = ($config['debug'] ?? false) === true;

// Notices about missing or outdated data (texts without technical details;
// error messages only with 'debug' => true, they can contain host names)
$dataNotices = [];
// Unknown time zone name in config.php: only for the admin, like the error texts
$timezoneWarning = $showDebug ? getTimezoneWarning($config) : '';
if ($timezoneWarning !== '') {
    $dataNotices[] = 'Configuration: ' . $timezoneWarning . '.';
}
if ($collectorStatus['never_run']) {
    $dataNotices[] = t('No data has been collected yet. The values appear a few minutes after the collector has been started (cron job, see README).');
} else {
    // Node jobs that are switched off (e.g. a chart that is not shown) never report a problem
    $rpcJobs     = ['blockchaininfo', 'networkinfo', 'peerinfo', 'connections', 'peercount', 'fee'];
    $rpcJobs     = array_values(array_filter($rpcJobs, fn($job) => $collectorJobs[$job]['enabled']));
    $failedJobs  = array_column($collectorStatus['problems'], 'job');
    $nodeOffline = $rpcJobs !== [] && !array_diff($rpcJobs, $failedJobs);   // all enabled node jobs have a problem
    if ($nodeOffline) {
        $since = isset($data['data_time']) ? ' ' . t('The values shown are from {time}.', ['time' => formatDateTime((int) $data['data_time'])]) : '';
        $dataNotices[] = t('The Bitcoin node is currently not reachable.') . $since;
    }
    foreach ($collectorStatus['problems'] as $problem) {
        if ($nodeOffline && in_array($problem['job'], array_merge($rpcJobs, ['uptime']), true)) {
            continue;   // already covered by the "not reachable" notice
        }
        $age  = $problem['last_success'] ? t('last update {ago}', ['ago' => elapsedTime($problem['last_success'], true)]) : t('no data yet');
        $text = t($problem['label']) . ': ' . $age . '.';
        if ($showDebug && $problem['error'] !== '') {
            $text .= ' Error: ' . $problem['error'];
        }
        $dataNotices[] = $text;
    }
    if ($showDebug && $nodeOffline) {
        foreach ($collectorStatus['problems'] as $problem) {
            if ($problem['error'] !== '') {
                $dataNotices[] = $problem['label'] . ' error: ' . $problem['error'];
                break;
            }
        }
    }
}

$pageTitle = $config['title_text'] ?? $default_app_title ?? 'Bitcoin Node Status';
$introText = $config['intro_text'] ?? 'not_set';
$logoHtml  = themeImages($logoDark, $logoLight, (string) $pageTitle);
$hasIntro  = ($introText !== 'not_set' && $introText !== '');
$metaDescription = $hasIntro ? $introText : t('Live status of a Bitcoin full node.');

// Search engines and link previews (preview image, structured data)
$shareImage     = getShareImage();
$structuredData = getStructuredData($pageTitle, $metaDescription, $shareImage);

$hasDonation = isset($config['donation_address']) && $config['donation_address'] !== 'not_set';

// Background refresh (0 = off)
$refresh = getRefreshSettings();

// Legal links (only valid http(s) URLs) and cookie notice
$legalLinks = [];
if (($config['display_imprint'] ?? true) === true && preg_match('#^https?://#i', (string) ($config['imprint_url'] ?? ''))) {
    $legalLinks[] = ['label' => t('Imprint'), 'url' => addLinkParams((string) $config['imprint_url'], $language, $theme, true)];
}
if (($config['display_privacy'] ?? true) === true && preg_match('#^https?://#i', (string) ($config['privacy_url'] ?? ''))) {
    $legalLinks[] = ['label' => t('Privacy policy'), 'url' => addLinkParams((string) $config['privacy_url'], $language, $theme, true)];
}
$privacyUrl       = (($config['display_privacy'] ?? true) === true) ? addLinkParams((string) ($config['privacy_url'] ?? ''), $language, $theme, true) : '';
$footerSites      = getFooterSites($language);
$chartDataUrl     = pagePrefix() . 'chartdata.php?lang=' . $language . '&stat=';   // + chart id, also for js/refresh.js
$showCookieNotice = ($config['display_cookie_notice'] ?? true) === true && !isset($_COOKIE['cookie_notice']);

// Charts: drop incomplete registry entries
$active_charts = [];
if (($data['chart_data']['display'] ?? false) === true) {
    $active_charts = array_filter(
        $data['chart_data']['chart_registry'] ?? [],
        fn($c) => is_array($c) && isset($c['stat'], $c['config'], $c['title'], $c['aria'])
    );
}
$chartNotices = (isset($data['chart_data']['notices']) && is_array($data['chart_data']['notices'])) ? $data['chart_data']['notices'] : [];

// Node links: keep valid entries only. An image whose name contains _dark. or _light.
// is used per theme if the other variant exists, otherwise for both themes.
// Image paths (img/...) are relative to the web root, which is the parent
// directory of the html/ folder this template lives in.
$webRoot   = dirname(__DIR__);
$nodeLinks = [];
$rawLinks  = is_array($config['node_links'] ?? null) ? $config['node_links'] : [];
foreach ($rawLinks as $link) {
    if (empty($link['name']) || empty($link['link']) || !preg_match('#^https?://#i', $link['link'])) {
        continue;
    }
    $image  = (string) ($link['image'] ?? '');
    $images = [];
    foreach (['dark', 'light'] as $variant) {
        $themed = str_replace(['_dark.', '_light.'], '_' . $variant . '.', $image);
        $images[$variant] = is_file($webRoot . '/' . ltrim($themed, '/')) ? $themed : $image;
    }
    $nodeLinks[] = [
        'name'  => $link['name'],
        'link'  => addLinkParams($link['link'], $language, $theme),
        'image' => ($image !== '') ? themeImages($images['dark'], $images['light'], (string) $link['name']) : '',
    ];
}

?>
<!DOCTYPE html>
<html lang="<?php echo $language; ?>" data-theme="<?php echo $theme; ?>" data-brand="cryptcoin">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo escHtml($pageTitle); ?></title>
  <meta name="description" content="<?php echo escHtml($metaDescription); ?>">
<?php if ($refresh['interval'] > 0) { ?>
  <!-- Without JavaScript the page reloads itself; with JavaScript js/refresh.js updates it -->
  <noscript><meta http-equiv="refresh" content="<?php echo max(60, $refresh['interval']); ?>"></noscript>
<?php } ?>
  <meta name="theme-color" content="<?php echo $theme === 'dark' ? '#0b1a24' : '#f4f7f9'; ?>">
<?php if ($canonicalUrl !== '') { ?>
  <link rel="canonical" href="<?php echo escHtml($canonicalUrl); ?>">
  <meta property="og:url" content="<?php echo escHtml($canonicalUrl); ?>">
<?php } ?>
<?php if ($otherLanguages && $canonicalUrl !== '') { /* the same page in every language */
    foreach (getLanguages($config) as $code) { ?>
  <link rel="alternate" hreflang="<?php echo $code; ?>" href="<?php echo escHtml(languageUrl($code)); ?>">
<?php } ?>
  <link rel="alternate" hreflang="x-default" href="<?php echo escHtml(languageUrl(getLanguages($config)[0])); ?>">
<?php } ?>
  <meta property="og:type" content="website">
  <meta property="og:locale" content="<?php echo ($language === 'en') ? 'en_US' : $language . '_' . strtoupper($language); ?>">
  <meta property="og:title" content="<?php echo escHtml($pageTitle); ?>">
  <meta property="og:description" content="<?php echo escHtml($metaDescription); ?>">
<?php if ($shareImage !== null) { ?>
  <!-- Preview image for links in social media and messengers -->
  <meta property="og:image" content="<?php echo escHtml($shareImage['url']); ?>">
  <meta property="og:image:width" content="<?php echo $shareImage['width']; ?>">
  <meta property="og:image:height" content="<?php echo $shareImage['height']; ?>">
<?php if ($shareImage['type'] !== '') { ?>
  <meta property="og:image:type" content="<?php echo escHtml($shareImage['type']); ?>">
<?php } ?>
  <meta property="og:image:alt" content="<?php echo escHtml(t('Screenshot: {title}', ['title' => $pageTitle])); ?>">
  <meta name="twitter:card" content="summary_large_image">
<?php } ?>
  <meta name="generator" content="<?php echo escHtml('FMCE Node Status ' . NODE_STATUS_VERSION); ?>">
<?php if ($structuredData !== '') { ?>
  <!-- Structured data for search engines (schema.org); not executed by the browser -->
  <script type="application/ld+json">
<?php echo $structuredData; ?>

  </script>
<?php } ?>
  <link rel="icon" href="<?php echo pagePrefix(); ?>img/web3icons/btc.png" type="image/png" sizes="96x96">
  <link rel="icon" href="<?php echo pagePrefix(); ?>img/web3icons/btc.svg" type="image/svg+xml">

  <?php /* Fonts of the first screen load together with the CSS, so the text does not jump */ ?>
  <link rel="preload" href="<?php echo pagePrefix(); ?>fonts/Poppins-Regular.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?php echo pagePrefix(); ?>fonts/Poppins-Medium.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?php echo pagePrefix(); ?>fonts/Poppins-Bold.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?php echo escHtml(asset('css/fmce-design.css')); ?>">
  <link rel="stylesheet" href="<?php echo escHtml(asset('css/style.css')); ?>">
  <link rel="stylesheet" href="<?php echo escHtml(asset('css/flags.css')); ?>">
<?php if ($active_charts) { ?>
  <link rel="stylesheet" href="<?php echo escHtml(asset('css/fmce-charts.css')); ?>">
  <noscript><link rel="stylesheet" href="<?php echo escHtml(asset('css/nojs.css')); ?>"></noscript>
<?php } ?>

  <script defer src="<?php echo escHtml(asset('js/sorttable.js')); ?>"></script>
  <script defer src="<?php echo escHtml(asset('js/node-status.js')); ?>"></script>
  <script defer src="<?php echo escHtml(asset('js/peer-pager.js')); ?>"></script>
<?php if ($refresh['interval'] > 0) { ?>
  <script defer src="<?php echo escHtml(asset('js/refresh.js')); ?>"></script>
<?php } ?>
<?php if ($active_charts) { ?>
  <script defer src="<?php echo escHtml(asset('js/vendor/lightweight-charts-5.3.0/lightweight-charts.standalone.production.js')); ?>"></script>
  <script defer src="<?php echo escHtml(asset('js/fmce-charts.js')); ?>"></script>
<?php foreach ($active_charts as $chart) { ?>
  <script defer src="<?php echo escHtml($chartDataUrl . rawurlencode($chart['stat'])); ?>"></script>
<?php } ?>
  <script defer src="<?php echo escHtml(asset('js/charts.js')); ?>"></script>
<?php } ?>
</head>
<body id="top">
  <a class="fm-skip-link" href="#container"><?php echo escHtml(t('Skip to content')); ?></a>

<header class="fm-header">
  <div class="fm-container fm-header__inner">
<?php
$brandClass   = 'fm-header__logo site-brand' . ($logoHtml === '' ? ' site-brand--text' : '');
$brandContent = ($logoHtml !== '') ? $logoHtml : '<span class="site-brand__name">' . escHtml($pageTitle) . '</span>';
if ($sloganLines) {
    $brandContent .= '<span class="site-brand__slogan">';
    foreach ($sloganLines as $line) {
        $brandContent .= '<span class="site-brand__line">' . escHtml($line) . '</span> ';
    }
    $brandContent .= '</span>';
}
if (preg_match('#^https?://#i', (string) $logoHref)) { ?>
    <a class="<?php echo $brandClass; ?>" href="<?php echo escHtml($logoHref); ?>"><?php echo $brandContent; ?></a>
<?php } else { ?>
    <span class="<?php echo $brandClass; ?>"><?php echo $brandContent; ?></span>
<?php } ?>
    <div class="fm-header__tools">
<?php foreach ($otherLanguages as $code) { /* no aria-label: the visible word is the name */ ?>
      <a class="fm-lang-switch" href="<?php echo escHtml(languagePath($code)); ?>" hreflang="<?php echo $code; ?>" lang="<?php echo $code; ?>"><?php echo escHtml(languageName($code)); ?></a>
<?php } ?>
      <?php /* hidden until js/node-status.js runs: without JavaScript the button would do nothing */ ?>
      <button type="button" class="fm-icon-btn" data-theme-toggle data-label-to-light="<?php echo escHtml(t('Switch to light theme')); ?>" data-label-to-dark="<?php echo escHtml(t('Switch to dark theme')); ?>" aria-label="<?php echo escHtml($themeLabel); ?>" title="<?php echo escHtml($themeLabel); ?>" hidden>
        <svg class="fm-icon fm-theme-dark-only" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4.5" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
        <svg class="fm-icon fm-theme-light-only" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
      </button>
    </div>
  </div>
</header>

<main id="container" tabindex="-1" data-refresh="<?php echo (int) $refresh['interval']; ?>" data-refresh-peers="<?php echo (int) $refresh['peers_every']; ?>" data-chart-url="<?php echo escHtml($chartDataUrl); ?>">

<section class="fm-section site-hero" aria-labelledby="page-title">
  <div class="fm-container fm-grid">
    <div class="fm-span-8 site-hero__text">
      <h1 id="page-title"><?php echo escHtml($pageTitle); ?></h1>
<?php if ($hasIntro) { ?>
      <p class="fm-lead"><?php echo escHtml($introText); ?></p>
<?php } ?>
    </div>
    <aside class="fm-span-4" aria-labelledby="figures-title">
      <div class="fm-card site-figures">
        <h2 id="figures-title" class="fm-label site-figures__title"><img src="<?php echo pagePrefix(); ?>img/web3icons/btc.svg" alt="" width="24" height="24"> <?php echo escHtml(t('Node status')); ?></h2>
        <div id="live-top"><?php liveStart(); ?>
<?php if ($nodeMissing) { ?>
          <p class="fm-card__text"><?php echo escHtml(t('No node data available yet.')); ?></p>
<?php } else { ?>
          <dl class="site-figures__list">
            <div class="fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Connections')); ?></dt><dd class="fm-stat__value"><?php echo escHtml(formatNumber($data['connections'] ?? null)); ?></dd></div>
            <div class="fm-stat"><dt class="fm-stat__label"><?php
              $showPercent = ($config['display_max_height'] ?? false) === true && isset($data['node_height_percent']);
              echo escHtml($showPercent
                  ? t('Node height ({percent} % of the network)', ['percent' => formatNumber($data['node_height_percent'], 2)])
                  : t('Node height')); ?></dt><dd class="fm-stat__value"><?php echo escHtml(formatNumber($data['blocks'])); ?></dd></div>
          </dl>
<?php } ?>
        <?php liveEnd('top'); ?></div>
      </div>
    </aside>
  </div>
</section>

<div class="fm-container">
  <div id="live-notices"><?php liveStart(); ?>
<?php /* Page cache message (e.g. "Configuration or software version has changed"): only for the admin
         ('debug' => true). It is part of the refreshed area, so it disappears
         with the next background refresh. */
if (isset($cache_message) && $showDebug) { ?>
  <p class="cache small"><?php echo escHtml($cache_message); ?></p>
<?php } ?>
<?php if ($dataNotices) { ?>
  <div class="notice-warn" role="status">
<?php foreach ($dataNotices as $notice) { ?>
    <p><?php echo escHtml($notice); ?></p>
<?php } ?>
<?php if ($nodeOffline ?? false) { if ($adminEmail !== false) { ?>
    <p><?php echo tHtml('Please report this to {email}.', ['email' => '<a href="mailto:' . escHtml($adminEmail) . '">' . escHtml($adminEmail) . '</a>']); ?></p>
<?php } } ?>
  </div>
<?php } ?>
  <?php liveEnd('notices'); ?></div>
</div>

<?php /* Charts according to the configuration (also shown if the node is offline). The element
         live-chart-notices is always part of the page: js/refresh.js expects every part. */ ?>
<section class="fm-section site-section<?php echo ($active_charts || $chartNotices) ? '' : ' site-section--empty'; ?>" aria-label="<?php echo escHtml(t('Charts')); ?>">
  <div class="fm-container">
<?php if ($active_charts || $chartNotices) { ?>
    <div class="fm-trace" aria-hidden="true"></div>
    <h2 class="site-section__title"><?php echo escHtml(t('Charts')); ?></h2>
<?php } ?>
<?php if ($active_charts) { ?>
  <div id="charts" class="charts" data-format="<?php echo escHtml((string) json_encode(getChartFormat())); ?>">
<?php foreach ($active_charts as $key => $chart) { /* js/charts.js draws every element with data-chart */ ?>
    <article id="<?php echo escHtml($key); ?>" class="fm-card fm-chart" data-chart="<?php echo escHtml((string) json_encode($chart['config'])); ?>" data-updated="<?php echo (int) ($chart['updated'] ?? 0); ?>">
      <header class="fm-chart__head">
        <h3><?php echo escHtml($chart['heading']); ?></h3>
        <p class="fm-chart__price"><span class="fm-chart__value fm-num" data-chart-last><?php echo escHtml($chart['last'] ?? ''); ?></span></p>
      </header>
      <div class="fm-chart__body">
<?php /* The legend and the empty plot area reserve the room of the chart, so nothing moves
         when js/fmce-charts.js replaces them */
$legend = in_array($chart['config']['legend'], ['top', 'bottom', 'right'], true) ? $chart['config']['legend'] : 'none'; ?>
        <div class="fmce-chart fmce-chart--legend-<?php echo $legend; ?>" role="group" aria-label="<?php echo escHtml($chart['aria']); ?>" data-chart-canvas>
<?php if ($legend !== 'none') { ?>
          <ul class="fmce-chart-legend"><?php foreach ($chart['series'] as $series) {
              echo '<li><span class="fmce-chart-swatch"></span><span>' . escHtml($series['name']) . '</span>'
                 . ($series['value'] !== '' ? '<strong>' . escHtml($series['value']) . '</strong>' : '') . '</li>';
          } ?></ul>
<?php } ?>
          <div class="fm-chart__canvas"></div>
        </div>
        <p class="fm-chart__empty" data-chart-empty hidden><?php echo escHtml(t('The chart cannot be shown at the moment.')); ?></p>
      </div>
      <details class="site-values">
        <summary><?php echo escHtml(t('Show values as table')); ?></summary>
        <div id="live-values-<?php echo escHtml($key); ?>"><?php liveStart(); ?>
          <p class="fm-small"><?php echo escHtml($chart['values']['note']); ?></p>
          <div class="fm-table-wrap site-values__table" role="region" aria-label="<?php echo escHtml(t('{chart}: values', ['chart' => $chart['heading']])); ?>" tabindex="0">
            <table class="fm-table fm-table--compact">
              <thead><tr><?php foreach ($chart['values']['head'] as $i => $head) { echo '<th scope="col"' . ($i > 0 ? ' class="fm-r"' : '') . '>' . escHtml($head) . '</th>'; } ?></tr></thead>
              <tbody>
<?php foreach ($chart['values']['rows'] as $row) { ?>
                <tr><?php foreach ($row as $i => $cell) { echo ($i === 0) ? '<th scope="row">' . escHtml($cell) . '</th>' : '<td class="fm-r">' . escHtml($cell) . '</td>'; } ?></tr>
<?php } ?>
              </tbody>
            </table>
          </div>
        <?php liveEnd('values-' . $key); ?></div>
      </details>
    </article>
<?php } ?>
  </div>
<?php } ?>
  <div id="live-chart-notices"><?php liveStart(); ?>
<?php if ($chartNotices) { ?>
  <ul class="chart-notices small">
<?php foreach ($chartNotices as $notice) { ?>
    <li><?php echo escHtml($notice); ?></li>
<?php } ?>
  </ul>
<?php } ?>
  <?php liveEnd('chart-notices'); ?></div>
  </div>
</section>

<section class="fm-section site-section" aria-labelledby="details-title">
  <div class="fm-container">
    <div class="fm-trace" aria-hidden="true"></div>
    <h2 id="details-title" class="site-section__title"><?php echo escHtml(t('Node Details')); ?></h2>
    <div id="live-stats"><?php liveStart(); ?>
<?php if ($nodeMissing) { ?>
    <p class="fm-card__text"><?php echo escHtml(t('No node data available yet.')); ?></p>
<?php } else { ?>
    <dl class="site-details">
<?php if (isset($data['max_height']) === true) { ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Network height')); ?></dt><dd class="site-details__value"><?php echo escHtml(formatNumber($data['max_height'])); ?></dd></div>
<?php } ?>
<?php if (isset($data['difficulty']) && is_numeric($data['difficulty'])) { ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Difficulty')); ?></dt><dd class="site-details__value"><?php echo escHtml(formatNumber($data['difficulty'], 3)); ?></dd></div>
<?php } ?>
<?php if (!empty($config['display_ip'])) { ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Node IP address')); ?></dt><dd class="site-details__value"><?php echo escHtml($data['node_ip']); ?></dd></div>
<?php } ?>
<?php if (!empty($config['display_version']) && isset($data['subversion'])) { ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Node version')); ?></dt><dd class="site-details__value"><?php echo escHtml(formatUserAgent($data['subversion'])); ?></dd></div>
<?php } ?>
<?php if (!empty($config['display_protocolversion']) && isset($data['protocolversion'])) { ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Protocol version')); ?></dt><dd class="site-details__value"><?php echo escHtml($data['protocolversion']); ?></dd></div>
<?php } ?>
<?php if (array_key_exists('bitcoind_uptime', $data)) { /* null = not available */ ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Bitcoin daemon was restarted')); ?></dt><dd class="site-details__value"><?php echo is_int($data['bitcoind_uptime'] ?? null) ? escHtml(formatDuration($data['bitcoind_uptime'], true)) : escHtml(t('Currently not available.')); ?></dd></div>
<?php } ?>
<?php if (isset($data['ip_location']) && strcmp($data['ip_location']['country_code'] ?? 'blank', 'blank') != 0) {
    $flagCode = preg_replace('/[^a-z0-9-]/', '', strtolower($data['ip_location']['country_code'])); ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Node location')); ?></dt><dd class="site-details__value"><img src="<?php echo pagePrefix(); ?>img/blank.gif" class="flag flag-<?php echo $flagCode; ?>" alt=""> <?php echo escHtml(countryName($data['ip_location']['country_code'], (string) ($data['ip_location']['country_name'] ?? ''))); ?></dd></div>
<?php } ?>
<?php if (array_key_exists('btcnodes', $data)) { /* null = no data yet */
    $bn = $data['btcnodes'];
    if ($bn === null || (($bn['listed'] ?? false) && ($bn['rank'] === null || $bn['peer_index'] === null))) {
        $bnRank  = t('Currently not available.');
        $bnIndex = t('Currently not available.');
    } elseif (!$bn['listed']) {
        $bnRank  = t('Not listed at btcnodes.io.');
        $bnIndex = t('Not listed.');
    } else {
        $bnRank  = formatWithPrevious($bn['rank'], $bn['rank_previous'], 0);
        $bnIndex = formatWithPrevious($bn['peer_index'], $bn['peer_index_previous'], 4);
    } ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('btcnodes.io rank')); ?></dt><dd class="site-details__value"><?php echo escHtml($bnRank); ?></dd></div>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Peer index')); ?></dt><dd class="site-details__value"><?php echo escHtml($bnIndex); ?><?php
      if ($bn !== null) {
          // Age of the data and link: node page "https://btcnodes.io/nodes/<ip>-<port>/" (checked by
          // the maintainer, 2026-11-23), but only if the page shows the node IP anyway (display_ip)
          $bnUrl = ($bn['node'] !== null && !empty($config['display_ip'])) ? 'https://btcnodes.io/nodes/' . $bn['node'] . '/' : 'https://btcnodes.io/'; ?><span class="fm-small site-details__note"><?php echo escHtml(t('last update {ago}', ['ago' => elapsedTime($bn['time'], true)])); ?>, <a href="<?php echo escHtml($bnUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo escHtml(($bnUrl === 'https://btcnodes.io/') ? 'btcnodes.io' : t('node page at btcnodes.io')); ?></a></span><?php } ?></dd></div>
<?php } ?>
<?php if (isset($data['free_disk_space'])) { ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Free disk space for blockchain')); ?></dt><dd class="site-details__value"><?php echo is_int($data['free_disk_space'] ?? null) ? escHtml(formatBytes($data['free_disk_space'])) : escHtml(t('Currently not available.')); ?></dd></div>
<?php } ?>
<?php if (!empty($data['data_time'])) { ?>
    <div class="fm-card fm-stat"><dt class="fm-stat__label"><?php echo escHtml(t('Last updated')); ?></dt><dd class="site-details__value"><?php
      echo escHtml(formatDateTime((int) $data['data_time'])); ?><span class="fm-small site-details__note"><?php echo escHtml(elapsedTime((int) $data['data_time'], true)); ?></span></dd></div>
<?php } ?>
    </dl>
<?php } /* end: node data available */ ?>
    <?php liveEnd('stats'); ?></div>
  </div>
</section>

<?php if (($config['display_peer_info'] ?? false) === true && array_key_exists('peers', $data)) { ?>
<section class="fm-section site-section" aria-labelledby="peers-title">
  <div class="fm-container">
  <div class="fm-trace" aria-hidden="true"></div>
  <div class="site-section__head">
    <h2 id="peers-title"><?php echo escHtml(t('Connected Peers')); ?></h2>
    <?php /* hidden until js/node-status.js runs: without JavaScript the button would do nothing */ ?>
    <button type="button" id="peerslink" class="fm-btn fm-btn--secondary fm-btn--sm" aria-expanded="true" aria-controls="peerstable" data-label-show="<?php echo escHtml(t('Show')); ?>" data-label-hide="<?php echo escHtml(t('Hide')); ?>" hidden><?php echo escHtml(t('Hide')); ?></button>
  </div>

  <div id="peerstable" data-per-page="<?php echo max(0, (int) ($config['peers_per_page'] ?? 10)); ?>">
    <div id="live-peers"><?php liveStart(); ?>
<?php if (!is_array($data['peers'])) { ?>
    <p class="fm-card__text"><?php echo escHtml(t('The peer list is currently not available.')); ?></p>
<?php } elseif (!$data['peers']) { ?>
    <p class="fm-card__text"><?php echo escHtml(t('No peers connected.')); ?></p>
<?php } else { ?>
    <p class="fm-small sort-hint"><?php echo escHtml(t('Click on a column header to sort the table:')); ?></p>
    <div class="fm-table-wrap site-peers" role="region" aria-labelledby="peers-title" tabindex="0">
      <table class="fm-table sortable">
        <caption class="fm-visually-hidden"><?php echo escHtml(t('Currently connected peers')); ?></caption>
        <thead>
          <tr>
<?php /* Every column names its sort type (sorttable_alpha / sorttable_numeric): sorttable.js
         would otherwise guess "numeric" for every column. The cells carry the sort keys. */ ?>
            <th scope="col" class="sorttable_alpha ip"><?php echo escHtml(t('IP')); ?></th>
            <th scope="col" class="sorttable_numeric"><?php echo escHtml(t('Time Connected')); ?></th>
            <th scope="col" class="sorttable_alpha"><?php echo escHtml(t('Version / Client')); ?></th>
            <th scope="col" class="sorttable_numeric"><?php echo escHtml(t('Last Send')); ?></th>
            <th scope="col" class="sorttable_numeric"><?php echo escHtml(t('Last Receive')); ?></th>
            <th scope="col" class="sorttable_numeric fm-r"><?php echo escHtml(t('Ping (ms)')); ?></th>
            <th scope="col" class="sorttable_numeric fm-r"><?php echo escHtml(t('Bytes Sent')); ?></th>
            <th scope="col" class="sorttable_numeric fm-r"><?php echo escHtml(t('Bytes Received')); ?></th>
            <th scope="col" class="sorttable_alpha dir"><?php echo escHtml(t('Direction')); ?></th>
          </tr>
        </thead>
        <tbody>
<?php
$now   = time();
$naKey = 99999999999;   // sort key for "n/a": behind every real value (ascending)
foreach ($data['peers'] as $peer) {
    // Flag (only if geo data is available and not "blank")
    $flagHtml = '';
    if (isset($peer['geo_data']) && is_array($peer['geo_data'])
        && strcmp($peer['geo_data']['country_code'] ?? 'blank', 'blank') != 0) {
        $flagCode = preg_replace('/[^a-z0-9-]/', '', strtolower($peer['geo_data']['country_code']));
        $flagName = escHtml(countryName($peer['geo_data']['country_code'], (string) ($peer['geo_data']['country_name'] ?? '')));
        $flagHtml = '<img src="' . pagePrefix() . 'img/blank.gif" class="flag flag-' . $flagCode . '" title="' . $flagName . '" alt="' . $flagName . '"> ';
    }

    // Peer values are normalised by parsePeers(): ints, float|null, string, bool.
    // Version and user agent, e.g. "70016, Satoshi 29.2.0 / Knots 20251010";
    // a missing part (version 0, empty user agent) is left out.
    $version    = ($peer['version'] > 0) ? (string) $peer['version'] : '';
    $agent      = formatUserAgent($peer['subver']);
    // Long user agents (uacomment) are shortened; the full text is shown as tooltip
    $agentShort = shortenText($agent, $config['peer_agent_max_length'] ?? 40);
    $agentFull  = implode(', ', array_filter(array($version, $agent), 'strlen'));
    $agentText  = implode(', ', array_filter(array($version, $agentShort), 'strlen'));
    $agentKey   = peerAgentSortKey($peer['subver'], $peer['version']);   // client, version, protocol; "n/a" last
    // Times: "n/a" if the peer did not report them (0 after normalising)
    $times = array();
    foreach (array('conntime', 'lastsend', 'lastrecv') as $key) {
        $times[$key] = ($peer[$key] > 0)
            ? array('text' => elapsedTime($peer[$key]), 'sort' => $now - $peer[$key])
            : array('text' => t('n/a'), 'sort' => $naKey);
    }
    // Displayed values are formatted; sorttable_customkey keeps the raw values for sorting
    $pingMs  = ($peer['pingtime'] !== null) ? $peer['pingtime'] * 1000 : null;
    $ping    = ($pingMs !== null) ? formatNumber($pingMs, 2) : t('Unavailable');
?>
          <tr>
            <td class="ip" sorttable_customkey="<?php echo escHtml($peer['addr_sort'] ?? ''); ?>"><?php echo $flagHtml . escHtml($peer['addr']); ?></td>
            <td sorttable_customkey="<?php echo $times['conntime']['sort']; ?>"><?php echo escHtml($times['conntime']['text']); ?></td>
<?php if ($agentFull === '') { ?>
            <td class="site-peers__agent" sorttable_customkey="<?php echo escHtml($agentKey); ?>"><?php echo escHtml(t('n/a')); ?></td>
<?php } elseif ($agentShort !== $agent) { ?>
            <td class="site-peers__agent" sorttable_customkey="<?php echo escHtml($agentKey); ?>"><span class="shortened" title="<?php echo escHtml($agentFull); ?>"><?php echo escHtml($agentText); ?></span></td>
<?php } else { ?>
            <td class="site-peers__agent" sorttable_customkey="<?php echo escHtml($agentKey); ?>"><?php echo escHtml($agentFull); ?></td>
<?php } ?>
            <td sorttable_customkey="<?php echo $times['lastsend']['sort']; ?>"><?php echo escHtml($times['lastsend']['text']); ?></td>
            <td sorttable_customkey="<?php echo $times['lastrecv']['sort']; ?>"><?php echo escHtml($times['lastrecv']['text']); ?></td>
            <td class="fm-r" sorttable_customkey="<?php echo ($pingMs !== null) ? round($pingMs, 2) : 999999; ?>"><?php echo escHtml($ping); ?></td>
            <td class="fm-r" sorttable_customkey="<?php echo $peer['bytessent']; ?>"><?php echo escHtml(formatBytes($peer['bytessent'])); ?></td>
            <td class="fm-r" sorttable_customkey="<?php echo $peer['bytesrecv']; ?>"><?php echo escHtml(formatBytes($peer['bytesrecv'])); ?></td>
<?php if ($peer['inbound']) { ?>
            <td class="dir dir-in" sorttable_customkey="inbound"><span aria-hidden="true">&#x25BC;</span><span class="fm-visually-hidden"><?php echo escHtml(t('Inbound')); ?></span></td>
<?php } else { ?>
            <td class="dir dir-out" sorttable_customkey="outbound"><span aria-hidden="true">&#x25B2;</span><span class="fm-visually-hidden"><?php echo escHtml(t('Outbound')); ?></span></td>
<?php } ?>
          </tr>
<?php } ?>
        </tbody>
      </table>
    </div>
<?php } ?>
    <?php liveEnd('peers'); ?></div>
    <nav id="peer-pager" class="fm-pager site-pager" aria-label="<?php echo escHtml(t('Peer table pages')); ?>" data-texts="<?php echo escHtml((string) json_encode([
      'first' => t('First page'), 'previous' => t('Previous page'), 'next' => t('Next page'), 'last' => t('Last page'),
      'status' => t('Page {page} of {pages} · Peers {first}–{last} of {total}'), 'allPeers' => t('All {total} peers'),
      'rows' => t('Rows:'), 'all' => t('All'),
    ])); ?>" hidden></nav>
  </div>
  </div>
</section>
<?php } // end peer info ?>

<?php if ($nodeLinks || $hasDonation) { ?>
<div class="fm-section site-section">
  <div class="fm-container">
    <div class="fm-trace" aria-hidden="true"></div>
    <div class="site-support">
<?php if ($nodeLinks) { ?>
      <nav class="fm-card site-support__links" aria-labelledby="links-title">
        <h2 id="links-title" class="fm-h3"><?php echo escHtml(t('Node Links')); ?></h2>
        <ul>
<?php foreach ($nodeLinks as $nl) { ?>
          <li><a href="<?php echo escHtml($nl['link']); ?>" target="_blank" rel="noopener noreferrer"><?php echo ($nl['image'] !== '') ? $nl['image'] : escHtml($nl['name']); ?></a></li>
<?php } ?>
        </ul>
      </nav>
<?php } ?>
<?php if ($hasDonation) { ?>
      <section class="fm-card site-support__donation" aria-labelledby="donate-title">
        <h2 id="donate-title" class="fm-h3"><?php echo escHtml(t('Donate')); ?></h2>
        <p>
          <?php echo tHtml('Please support this Bitcoin node by donating to {address}', [
              'address' => '<a href="https://mempool.space/address/' . rawurlencode($config['donation_address']) . '" target="_blank" rel="noopener noreferrer">' . escHtml($config['donation_address']) . '</a>',
          ]); ?>

        </p>
        <?php echo generateDonationImage(); ?>
      </section>
<?php } ?>
    </div>
  </div>
</div>
<?php } ?>
</main>

<footer class="fm-footer">
  <div class="fm-container">
    <div class="fm-grid">
      <div class="fm-span-8 site-footer__about">
<?php $newTab = ' target="_blank" rel="noopener noreferrer"'; ?>
        <p><?php echo tHtml('Powered by {link}, an open-source status page for Bitcoin-based nodes.', ['link' => '<a href="' . escHtml(NODE_STATUS_REPO) . '"' . $newTab . '>FMCE Node Status</a>']); ?></p>
        <p><?php echo tHtml('Based on {original} by Craig Watson (Apache License 2.0), {line}modified by {fmce}.{end}', [
            'original' => '<a href="' . escHtml(NODE_STATUS_ORIGINAL_REPO) . '"' . $newTab . '>Bitcoin Daemon Status Page (bitcoind-status)</a>',
            'fmce'     => '<a href="' . escHtml(addLinkParams('https://fmce.de/', $language, $theme)) . '"' . linkTarget('https://fmce.de/') . '>FMCE Concept UG</a>',
            'line'     => '<span class="site-footer__line">',
            'end'      => '</span>',
        ]); ?></p>
        <p><?php echo tHtml('Please send donations for this software to: {address}', ['address' => '<a href="https://mempool.space/address/' . rawurlencode(NODE_STATUS_DONATION_ADDRESS) . '"' . $newTab . '>' . escHtml(NODE_STATUS_DONATION_ADDRESS) . '</a>']); ?></p>
      </div>
<?php $showGithub = ($config['display_github_notice'] ?? false) === true;
if ($legalLinks || $showGithub || $footerSites) { ?>
      <nav class="fm-span-4 site-footer__links" aria-label="<?php echo escHtml(t('Footer links')); ?>">
<?php if ($legalLinks || $showGithub) { ?>
        <ul>
<?php foreach ($legalLinks as $legal) { ?>
          <li><a href="<?php echo escHtml($legal['url']); ?>"<?php echo linkTarget($legal['url']); ?>><?php echo escHtml($legal['label']); ?></a></li>
<?php } ?>
<?php if ($showGithub) { ?>
          <li><a href="<?php echo escHtml(NODE_STATUS_REPO); ?>" target="_blank" rel="noopener noreferrer"><?php echo escHtml(t('Fork me on GitHub')); ?></a></li>
<?php } ?>
        </ul>
<?php } ?>
<?php if ($footerSites) { ?>
        <ul aria-label="<?php echo escHtml(t('Our websites')); ?>">
<?php foreach ($footerSites as $site) { ?>
          <li><a href="<?php echo escHtml(addLinkParams($site['link'], $language, $theme)); ?>"<?php echo linkTarget($site['link']); ?>><?php echo escHtml($site['name']); ?></a></li>
<?php } ?>
        </ul>
<?php } ?>
      </nav>
<?php } ?>
    </div>
<?php /* Chart library and data sources (same switches as the collector jobs) */
$showGeoSource = $collectorJobs['geolocation']['enabled'];
$showBtcnodes  = $collectorJobs['btcnodes']['enabled'];
if ($showGeoSource || $showBtcnodes || $active_charts) { ?>
    <div class="site-footer__sources fm-small">
<?php if ($active_charts) { /* text of the library's NOTICE file: required by its licence */ ?>
      <p>Charts: <a href="https://www.tradingview.com/" target="_blank" rel="noopener noreferrer">TradingView Lightweight Charts™</a>, Copyright (c) 2025 TradingView, Inc.</p>
<?php } ?>
<?php if ($showGeoSource) { ?>
      <p><?php echo tHtml('IP Geolocation by {link}.', ['link' => '<a href="https://www.ip2location.io"' . $newTab . '>IP2Location.io</a>']); ?></p>
<?php } ?>
<?php if ($showBtcnodes) { ?>
      <p><?php echo tHtml('Node ranking by {link}.', ['link' => '<a href="https://btcnodes.io/"' . $newTab . '>btcnodes.io</a>']); ?></p>
<?php } ?>
    </div>
<?php } ?>
    <div class="fm-footer__legal">
      <?php echo tHtml('© {years} FMCE Concept UG, licensed under the {license}.', [
          'years'   => '2023–2026',
          'license' => '<a href="https://www.apache.org/licenses/LICENSE-2.0"' . $newTab . '>Apache License 2.0</a>',
      ]); ?>

    </div>
  </div>
</footer>

<button type="button" class="fm-to-top" data-to-top aria-label="<?php echo escHtml(t('Go to top')); ?>" title="<?php echo escHtml(t('Go to top')); ?>" hidden>
  <svg class="fm-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 19V5M5 12l7-7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
</button>
<?php if ($showCookieNotice) { /* hidden without JavaScript: it could not be closed */ ?>

<div class="fm-cookie-notice" data-cookie-notice role="region" aria-label="<?php echo escHtml(t('Cookie notice')); ?>" hidden>
  <p><?php echo escHtml(t('This site only uses technical cookies: they remember your dark/light choice and that you have seen this notice. No tracking.')); ?><?php
  if (preg_match('#^https?://#i', (string) $privacyUrl)) { ?> <a href="<?php echo escHtml($privacyUrl); ?>"<?php echo linkTarget($privacyUrl); ?>><?php echo escHtml(t('Privacy policy')); ?></a><?php } ?></p>
  <button type="button" class="fm-btn fm-btn--primary fm-btn--sm" data-cookie-notice-ok><?php echo escHtml(t('OK')); ?></button>
</div>
<?php } ?>
</body>
</html>
