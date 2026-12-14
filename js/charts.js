/**
 * FMCE Node Status - draws all charts of the page.
 * One script for every chart: each element with a data-chart attribute is drawn
 * from the settings PHP writes there (getChartDefinitions in php/data_lib.php,
 * displayChart in php/functions.php) and from its data in window.fmceChartData,
 * which chartdata.php fills. There is no code for a single chart here, so a new
 * chart needs no change in this file. How a chart looks and behaves is set in
 * js/fmce-charts.js; its colours are the CSS variables --chart-* in css/style.css.
 *
 * Copyright 2026 FMCE Concept UG - SPDX-License-Identifier: Apache-2.0
 * CoAuthor: Claude / Claude Code - Opus 5.5
 */
(() => {
  'use strict';

  const holder = document.getElementById('charts');
  if (!holder) return;

  const drawn = new Map();   // chart element => chart of FmceCharts

  /**
   * parseJson Reads a JSON attribute
   *
   * @param {string|undefined} text JSON
   *
   * @return {Object} {} if missing or broken
   */
  function parseJson(text) {
    try {
      return JSON.parse(text || '{}');
    } catch (err) {
      return {};
    }
  }

  /**
   * seriesColors Returns the colours of a chart: fixed first colour, then the palette
   *
   * @param {string} fixed CSS variable ("--chart-accent"), "#rrggbb" or ''
   *
   * @return {string[]} CSS variables or colours
   */
  function seriesColors(fixed) {
    const css    = getComputedStyle(document.documentElement);
    const colors = fixed ? [fixed] : [];
    for (let i = 1; i <= 12 && css.getPropertyValue('--chart-' + i).trim() !== ''; i++) {
      colors.push('--chart-' + i);
    }
    return colors;
  }

  /**
   * drawChart Draws one chart or gives an existing chart its new data
   *
   * Settings (JSON in data-chart): {stat, type, legend, legend_values, decimals,
   * unit, color, axis}.
   * Data: window.fmceChartData[stat], header row first, then [time in ms, value, ...].
   *
   * @param {HTMLElement} el Chart element (with data-chart)
   *
   * @return {void}
   */
  function drawChart(el) {
    const cfg   = parseJson(el.dataset.chart);
    const table = (window.fmceChartData || {})[cfg.stat];
    const empty = el.querySelector('[data-chart-empty]');
    let ok = false;

    if (window.FmceCharts && Array.isArray(table) && table.length > 1) {
      try {
        if (!drawn.has(el)) {
          drawn.set(el, window.FmceCharts.create(el.querySelector('[data-chart-canvas]'), {
            type: cfg.type,
            legend: cfg.legend,
            legendValues: cfg.legend_values,
            decimals: cfg.decimals,
            unit: cfg.unit,
            colors: seriesColors(cfg.color),
            axis: cfg.axis,
            format: parseJson(holder.dataset.format),
          }));
        }
        ok = drawn.get(el).setData(table[0].slice(1).map(String), table.slice(1));
      } catch (err) {
        console.error('Chart #' + el.id + ' failed:', err);
      }
    }
    if (empty) empty.hidden = ok;
  }

  // Used by js/refresh.js after new data for one chart has arrived
  window.fmceDrawChart = drawChart;

  // All scripts are deferred and run in the order of the page, so the library,
  // js/fmce-charts.js and the data of every chart are already loaded here
  holder.querySelectorAll('[data-chart]').forEach(drawChart);
})();
