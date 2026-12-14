<?php
/**
 * FMCE Node Status
 * German texts: English text of the code => translation. Missing texts stay English.
 * Placeholders in {braces} must stay unchanged.
 *
 * @category File
 * @package  NodeStatus
 * @author   Frank Maroke
 * @license  https://www.apache.org/licenses/LICENSE-2.0 Apache License, Version 2.0
 * @link     https://fmce.de
 *
 * Copyright 2023-2026 FMCE Concept UG
 * @author   FMCE Concept UG
 * @link     https://fmce.de
 * @author   Frank Maroke
 * @link     https://github.com/FMaroke/node-status
 * CoAuthor: Claude / Claude Code - Opus 5.5
 * Part of FMCE Node Status, a derivative of https://github.com/craigwatson/bitcoind-status
 *
 * Compatible with PHP 8.0+, optimised for PHP 8.4 / 8.5.
 *
 * SPDX-License-Identifier: Apache-2.0
 */

declare(strict_types=1);

return [
    // Header, page frame
    'Skip to content' => 'Zum Inhalt springen',
    'Switch to light theme' => 'Zu hellem Design wechseln',
    'Switch to dark theme' => 'Zu dunklem Design wechseln',
    'Go to top' => 'Nach oben',
    'Screenshot: {title}' => 'Bildschirmfoto: {title}',
    'Live status of a Bitcoin full node.' => 'Aktueller Status eines Bitcoin Full Nodes.',

    // Notices
    'No data has been collected yet. The values appear a few minutes after the collector has been started (cron job, see README).'
        => 'Es wurden noch keine Daten gesammelt. Die Werte erscheinen wenige Minuten nach dem Start des Collectors (Cronjob, siehe README).',
    'The Bitcoin node is currently not reachable.' => 'Der Bitcoin-Node ist derzeit nicht erreichbar.',
    'The values shown are from {time}.' => 'Die angezeigten Werte sind vom {time}.',
    'Please report this to {email}.' => 'Bitte melden Sie das an {email}.',
    'last update {ago}' => 'letzte Aktualisierung {ago}',
    'no data yet' => 'noch keine Daten',
    'Blockchain data' => 'Blockchain-Daten',
    'Network data' => 'Netzwerkdaten',
    'Peer list' => 'Peer-Liste',
    'Network height (blockchain.info)' => 'Blockhöhe des Netzwerks (blockchain.info)',
    'Connection chart' => 'Chart Verbindungen',
    'Peer chart' => 'Chart Peers',
    'Fee chart' => 'Chart Gebühren',
    'Price chart' => 'Chart Kurs',
    'Price chart (CoinMarketCap)' => 'Chart Kurs (CoinMarketCap)',
    'Node uptime' => 'Laufzeit des Nodes',
    'Free disk space' => 'Freier Speicherplatz',
    'Peer locations (ip2location.io)' => 'Standorte der Peers (ip2location.io)',
    'Node ranking (btcnodes.io)' => 'Rang des Nodes (btcnodes.io)',

    // Key figures and node details
    'Node status' => 'Node-Status',
    'Node Details' => 'Node-Details',
    'No node data available yet.' => 'Noch keine Node-Daten verfügbar.',
    'Connections' => 'Verbindungen',
    'Node height' => 'Blockhöhe des Nodes',
    'Node height ({percent} % of the network)' => 'Blockhöhe des Nodes ({percent} % des Netzwerks)',
    'Network height' => 'Blockhöhe des Netzwerks',
    'Difficulty' => 'Schwierigkeit (Difficulty)',
    'Node IP address' => 'IP-Adresse des Nodes',
    'Node version' => 'Version des Nodes',
    'Protocol version' => 'Protokollversion',
    'Bitcoin daemon was restarted' => 'Neustart des Bitcoin-Dienstes',
    'Node location' => 'Standort des Nodes',
    'btcnodes.io rank' => 'Rang bei btcnodes.io',
    'Peer index' => 'Peer-Index',
    'node page at btcnodes.io' => 'Node-Seite bei btcnodes.io',
    'Not listed at btcnodes.io.' => 'Nicht bei btcnodes.io gelistet.',
    'Not listed.' => 'Nicht gelistet.',
    'Free disk space for blockchain' => 'Freier Speicherplatz für die Blockchain',
    'Last updated' => 'Letzte Aktualisierung',
    'Currently not available.' => 'Derzeit nicht verfügbar.',
    '{value} (previous: {previous})' => '{value} (vorher: {previous})',
    'n/a' => 'k. A.',

    // Charts
    'Charts' => 'Charts',
    'Chart: {title}' => 'Chart: {title}',
    'Peers by client ({n} days)' => 'Peers nach Client ({n} Tage)',
    'Other' => 'Andere',
    'Estimated fee ({n} block)' => 'Geschätzte Gebühr ({n} Block)',
    'Estimated fee ({n} blocks)' => 'Geschätzte Gebühr ({n} Blöcke)',
    'Fee (sat/vB, {mode})' => 'Gebühr (sat/vB, {mode})',
    'conservative' => 'konservativ',
    'economical' => 'sparsam',
    'Bitcoin price' => 'Bitcoin-Kurs',
    '{chart}: no data yet.' => '{chart}: noch keine Daten.',
    '{chart}: collecting data ({count} of {min} data points).' => '{chart}: Daten werden gesammelt ({count} von {min} Messpunkten).',
    'The chart cannot be shown at the moment.' => 'Der Chart kann gerade nicht angezeigt werden.',
    'Show values as table' => 'Werte als Tabelle anzeigen',
    '{chart}: values' => '{chart}: Werte',
    'Each row covers {period}.' => 'Jede Zeile umfasst {period}.',
    'Each row covers {period}: average, in brackets the lowest and highest value.'
        => 'Jede Zeile umfasst {period}: Durchschnitt, in Klammern der niedrigste und höchste Wert.',
    'Time zone: {zone}.' => 'Zeitzone: {zone}.',
    'Period from' => 'Zeitraum ab',
    'Average' => 'Durchschnitt',
    'Lowest' => 'Tiefstwert',
    'Highest' => 'Höchstwert',

    // Peer table
    'Connected Peers' => 'Verbundene Peers',
    'Show' => 'Einblenden',
    'Hide' => 'Ausblenden',
    'The peer list is currently not available.' => 'Die Peer-Liste ist derzeit nicht verfügbar.',
    'No peers connected.' => 'Keine Peers verbunden.',
    'Click on a column header to sort the table:' => 'Ein Klick auf eine Spaltenüberschrift sortiert die Tabelle:',
    'Currently connected peers' => 'Derzeit verbundene Peers',
    'IP' => 'IP',
    'Time Connected' => 'Verbindungsdauer',
    'Version / Client' => 'Version / Client',
    'Last Send' => 'Zuletzt gesendet',
    'Last Receive' => 'Zuletzt empfangen',
    'Ping (ms)' => 'Ping (ms)',
    'Bytes Sent' => 'Gesendet',
    'Bytes Received' => 'Empfangen',
    'Direction' => 'Richtung',
    'Inbound' => 'Eingehend',
    'Outbound' => 'Ausgehend',
    'Unavailable' => 'k. A.',
    'Peer table pages' => 'Seiten der Peer-Tabelle',
    'First page' => 'Erste Seite',
    'Previous page' => 'Vorherige Seite',
    'Next page' => 'Nächste Seite',
    'Last page' => 'Letzte Seite',
    'Page {page} of {pages} · Peers {first}–{last} of {total}' => 'Seite {page} von {pages} · Peers {first}–{last} von {total}',
    'All {total} peers' => 'Alle {total} Peers',
    'Rows:' => 'Zeilen:',
    'All' => 'Alle',

    // Links, donation, footer, cookie notice
    'Node Links' => 'Node-Links',
    'Donate' => 'Spenden',
    'Please support this Bitcoin node by donating to {address}' => 'Bitte unterstützen Sie diesen Bitcoin-Node mit einer Spende an {address}',
    'QR code for the Bitcoin donation address' => 'QR-Code für die Bitcoin-Spendenadresse',
    'Powered by {link}, an open-source status page for Bitcoin-based nodes.' => 'Erstellt mit {link}, einer Open-Source-Statusseite für Bitcoin-basierte Nodes.',
    'Based on {original} by Craig Watson (Apache License 2.0), {line}modified by {fmce}.{end}'
        => 'Basiert auf {original} von Craig Watson (Apache License 2.0), {line}weiterentwickelt von der {fmce}.{end}',
    'Please send donations for this software to: {address}' => 'Spenden für diese Software bitte an: {address}',
    'Footer links' => 'Links im Footer',
    'Our websites' => 'Unsere Websites',
    'Imprint' => 'Impressum',
    'Privacy policy' => 'Datenschutz',
    'Fork me on GitHub' => 'Quellcode auf GitHub',
    'IP Geolocation by {link}.' => 'IP-Geolokalisierung von {link}.',
    'Node ranking by {link}.' => 'Rangliste der Nodes von {link}.',
    '© {years} FMCE Concept UG, licensed under the {license}.' => '© {years} FMCE Concept UG, lizenziert unter der {license}.',
    'Cookie notice' => 'Cookie-Hinweis',
    'This site only uses technical cookies: they remember your dark/light choice and that you have seen this notice. No tracking.'
        => 'Diese Seite verwendet nur technische Cookies: Sie merken sich Ihre Wahl des Designs und dass Sie diesen Hinweis gesehen haben. Kein Tracking.',
    'OK' => 'OK',

    // Error page
    'Status page temporarily unavailable' => 'Statusseite vorübergehend nicht verfügbar',
    'Please try again in a few minutes.' => 'Bitte versuchen Sie es in einigen Minuten erneut.',

    // Durations ("5 days") and times in the past ("5 days ago")
    '{n} year' => '{n} Jahr',
    '{n} years' => '{n} Jahre',
    '{n} year ago' => 'vor {n} Jahr',
    '{n} years ago' => 'vor {n} Jahren',
    '{n} month' => '{n} Monat',
    '{n} months' => '{n} Monate',
    '{n} month ago' => 'vor {n} Monat',
    '{n} months ago' => 'vor {n} Monaten',
    '{n} day' => '{n} Tag',
    '{n} days' => '{n} Tage',
    '{n} day ago' => 'vor {n} Tag',
    '{n} days ago' => 'vor {n} Tagen',
    '{n} hour' => '{n} Stunde',
    '{n} hours' => '{n} Stunden',
    '{n} hour ago' => 'vor {n} Stunde',
    '{n} hours ago' => 'vor {n} Stunden',
    '{n} minute' => '{n} Minute',
    '{n} minutes' => '{n} Minuten',
    '{n} minute ago' => 'vor {n} Minute',
    '{n} minutes ago' => 'vor {n} Minuten',
    '{n} second' => '{n} Sekunde',
    '{n} seconds' => '{n} Sekunden',
    '{n} second ago' => 'vor {n} Sekunde',
    '{n} seconds ago' => 'vor {n} Sekunden',
    '{n} day, {time}' => '{n} Tag, {time}',
    '{n} days, {time}' => '{n} Tage, {time}',
    '{n} day, {time} ago' => 'vor {n} Tag, {time}',
    '{n} days, {time} ago' => 'vor {n} Tagen, {time}',
];
