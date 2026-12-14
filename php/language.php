<?php
/**
 * FMCE Node Status
 * Languages of the page: choice of the language, translated texts, addresses per language.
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

// How it works:
// - The texts in the code are English. t('Last updated') returns the translation from
//   php/lang/<language>.php, or the English text if there is none.
// - 'languages' in config.php lists the languages of the page. The first one has the
//   main address ("/"), every other one a folder with its code ("/de/").
// - 'language_config' in config.php changes settings per language (title, intro, formats ...).

/**
 * getLanguages Returns the languages of the page, the main language first
 *
 * A language needs a two-letter code and, except English, a file php/lang/<code>.php.
 *
 * @param array $config The complete $config array
 *
 * @return array List of language codes, at least ['en']
 */
function getLanguages(array $config): array {
    $languages = array();
    foreach ((array) ($config['languages'] ?? array()) as $code) {
        if (is_string($code) && preg_match('/^[a-z]{2}$/', $code) && ($code === 'en' || is_file(__DIR__ . '/lang/' . $code . '.php'))) {
            $languages[] = $code;
        }
    }
    return ($languages === array()) ? array('en') : array_values(array_unique($languages));
}

/**
 * pageLanguage Returns the language of the page
 *
 * @param string|null $set Only used by applyLanguage(): new language
 *
 * @return string Language code, e.g. 'de'
 */
function pageLanguage(?string $set = null): string {
    static $language = 'en';

    if ($set !== null) {
        $language = $set;
    }
    return $language;
}

/**
 * pagePrefix Returns the way from the address of this page to the web root
 *
 * Must be put before every relative URL (images, styles, scripts), because the page
 * can be requested as "/" or as "/de/".
 *
 * @param string|null $set Only used by index.php: '../' in a language folder
 *
 * @return string '' or '../'
 */
function pagePrefix(?string $set = null): string {
    static $prefix = '';

    if ($set !== null) {
        $prefix = $set;
    }
    return $prefix;
}

/**
 * applyLanguage Selects the language and applies its settings to $config
 *
 * Settings in 'language_config' replace the ones of the same name in $config. Every
 * language has its own page cache, because the cache contains formatted texts.
 *
 * @param string $requested Language code from the address, '' = main language
 *
 * @return void
 */
function applyLanguage(string $requested): void {
    global $config;

    $languages = getLanguages($config);
    $language  = in_array($requested, $languages, true) ? $requested : $languages[0];
    pageLanguage($language);

    if (count($languages) > 1) {
        $config['format_language'] = $language;   // month names in the charts
    }
    $settings = $config['language_config'][$language] ?? array();
    if (is_array($settings)) {
        $config = array_replace($config, $settings);
    }
    if ($language !== $languages[0] && !empty($config['cache_file'])) {
        // nodestat-status.cache -> nodestat-status-de.cache
        $file = pathinfo((string) $config['cache_file']);
        $config['cache_file'] = $file['dirname'] . '/' . $file['filename'] . '-' . $language
                              . (isset($file['extension']) ? '.' . $file['extension'] : '');
    }
}

/**
 * t Translates a text of the page
 *
 * @param string $text   English text, may contain placeholders such as "{n}"
 * @param array  $values Values for the placeholders, e.g. ['n' => 5]
 *
 * @return string Plain text (escape it for the output)
 */
function t(string $text, array $values = array()): string {
    static $catalogs = array();

    $language = pageLanguage();
    if ($language !== 'en') {
        if (!isset($catalogs[$language])) {
            $file   = __DIR__ . '/lang/' . $language . '.php';
            $loaded = is_file($file) ? require $file : array();
            $catalogs[$language] = is_array($loaded) ? $loaded : array();
        }
        $text = (string) ($catalogs[$language][$text] ?? $text);
    }

    $replace = array();
    foreach ($values as $name => $value) {
        $replace['{' . $name . '}'] = (string) $value;
    }
    return strtr($text, $replace);
}

/**
 * tHtml Translates a text that contains HTML, e.g. a link, as placeholder
 *
 * @param string $text English text with placeholders, e.g. 'Powered by {link}.'
 * @param array  $html HTML for the placeholders (already escaped)
 *
 * @return string HTML: the text is escaped, the placeholders are inserted unchanged
 */
function tHtml(string $text, array $html = array()): string {
    $replace = array();
    foreach ($html as $name => $value) {
        $replace['{' . $name . '}'] = (string) $value;
    }
    return strtr(htmlspecialchars(t($text), ENT_QUOTES, 'UTF-8'), $replace);
}

/**
 * languagePath Returns the address of a language version, relative to the page shown
 *
 * @param string $language Language code from getLanguages()
 *
 * @return string e.g. './', 'de/' or '../'
 */
function languagePath(string $language): string {
    global $config;

    $path = pagePrefix() . (($language === getLanguages($config)[0]) ? '' : $language . '/');
    return ($path === '') ? './' : $path;
}

/**
 * languageUrl Returns the public address of a language version
 *
 * @param string $language Language code from getLanguages()
 *
 * @return string Complete URL, '' if 'canonical_url' is not set
 */
function languageUrl(string $language): string {
    global $config;

    $base = getPublicBaseUrl();
    if ($base === null) {
        return '';
    }
    return ($language === getLanguages($config)[0]) ? (string) $config['canonical_url'] : $base . $language . '/';
}

/**
 * languageName Returns the name of a language in this language, for the language switch
 *
 * @param string $language Language code
 *
 * @return string e.g. 'Deutsch'; the code in capitals if the name is not known
 */
function languageName(string $language): string {
    $names = array('en' => 'English', 'de' => 'Deutsch', 'fr' => 'Français', 'es' => 'Español', 'it' => 'Italiano', 'nl' => 'Nederlands');
    return $names[$language] ?? strtoupper($language);
}

/**
 * countryName Returns the name of a country in the language of the page
 *
 * Needs the PHP extension intl; without it the English name from the data is used.
 *
 * @param string $code Country code, e.g. 'DE'
 * @param string $name English name
 *
 * @return string
 */
function countryName(string $code, string $name): string {
    if (pageLanguage() === 'en' || !class_exists('Locale') || !preg_match('/^[A-Za-z]{2}$/', $code)) {
        return $name;
    }
    $translated = (string) Locale::getDisplayRegion('-' . strtoupper($code), pageLanguage());
    return ($translated === '' || strcasecmp($translated, $code) === 0) ? $name : $translated;
}
