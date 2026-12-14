/**
 * FMCE Charts - the FMCE layer on top of TradingView Lightweight Charts.
 * One place for everything the library does not bring along: colours of the FMCE
 * web kit, legend, tooltip, stacked areas and columns, date and number formats,
 * a true time axis when data are missing. Pages only talk to this file, so the
 * chart library below it can be replaced without touching them.
 *
 * Independent of FMCE Node Status: no element ids, no texts, no data source.
 * Needs the global "LightweightCharts" (version 5, standalone build) and the
 * CSS classes fm-chart* (web kit) and fmce-chart-* (css/fmce-charts.css).
 *
 *   const chart = FmceCharts.create(element, {
 *     type: 'line',            // line, area, stacked_area, column, stacked_column
 *     legend: 'top',           // none, top, bottom, right
 *     legendValues: false,     // true: newest value after every name in the legend
 *     decimals: 2,             // decimals of the values
 *     unit: 'USD',             // shown after the values in the tooltip, '' = none
 *     colors: ['--chart-1'],   // CSS variables or "#rrggbb", one per series
 *     axis: 'auto',            // labels of the time axis: auto, date, time
 *     format: { language, decimal, group, datetime, axis, axis_time },
 *   });
 *   chart.setData(['Price'], [[1731600000000, 98000.5], ...]);   // time in ms, one value per series
 *   chart.remove();
 *
 * Copyright 2026 FMCE Concept UG - SPDX-License-Identifier: Apache-2.0
 * CoAuthor: Claude / Claude Code - Opus 5.5
 */
(() => {
  'use strict';

  const LWC = window.LightweightCharts;
  if (!LWC) return;   // library not loaded: the page shows its "not available" text

  const DAY             = 86400;    // one day in seconds
  const MAX_FILL_POINTS = 20000;    // upper limit for empty points in data gaps

  // Series class and behaviour per chart type
  const TYPES = {
    line:           { series: LWC.LineSeries,      stacked: false, fromZero: false },
    area:           { series: LWC.AreaSeries,      stacked: false, fromZero: true },
    stacked_area:   { series: LWC.AreaSeries,      stacked: true,  fromZero: true },
    column:         { series: LWC.HistogramSeries, stacked: false, fromZero: true },
    stacked_column: { series: LWC.HistogramSeries, stacked: true,  fromZero: true },
  };

  const DEFAULT_FORMAT = {
    language: 'en', decimal: '.', group: ',', datetime: 'yyyy-MM-dd HH:mm:ss', axis: 'MM-dd', axis_time: 'HH:mm',
  };

  /**
   * cssVar Reads a CSS variable of the page (theme colours)
   *
   * @param {string} name     Name with leading "--"
   * @param {string} fallback Value if the variable is not set
   *
   * @return {string}
   */
  function cssVar(name, fallback) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim() || fallback;
  }

  /**
   * resolveColor Turns a colour setting into a colour value
   *
   * @param {string} value CSS variable ("--chart-1") or "#rrggbb"
   *
   * @return {string}
   */
  function resolveColor(value) {
    return value.indexOf('--') === 0 ? cssVar(value, '#4da6e8') : value;
  }

  /**
   * mixColor Mixes a colour with the background (opaque fill of areas)
   *
   * Stacked areas lie on top of each other, so their fill must not be transparent.
   *
   * @param {string} color      "#rrggbb"
   * @param {string} background "#rrggbb"
   * @param {number} share      Share of the colour, 0 to 1
   *
   * @return {string} "#rrggbb", or the colour itself if one of both is no hex colour
   */
  function mixColor(color, background, share) {
    const hex = /^#[0-9a-f]{6}$/i;
    if (!hex.test(color) || !hex.test(background)) return color;
    let mixed = '#';
    for (let i = 1; i < 7; i += 2) {
      const value = parseInt(color.substr(i, 2), 16) * share + parseInt(background.substr(i, 2), 16) * (1 - share);
      mixed += Math.round(value).toString(16).padStart(2, '0');
    }
    return mixed;
  }

  /**
   * formatNumber Formats a number with the configured separators
   *
   * @param {number} value    Number
   * @param {number} decimals Decimal places
   * @param {Object} fmt      Display formats (decimal, group)
   *
   * @return {string}
   */
  function formatNumber(value, decimals, fmt) {
    const parts = Math.abs(value).toFixed(decimals).split('.');
    const whole = parts[0].replace(/\B(?=(\d{3})+$)/g, () => fmt.group);
    const sign  = value < 0 && Number(value.toFixed(decimals)) !== 0 ? '-' : '';
    return sign + whole + (parts[1] ? fmt.decimal + parts[1] : '');
  }

  /**
   * formatDate Formats a time with an ICU pattern, in the time zone of the browser
   *
   * Supports d, M, y, E, H, h, m, s, a, z and text in single quotes.
   *
   * @param {number} time     Unix time in seconds
   * @param {string} pattern  e.g. 'dd.MM.yy HH:mm'
   * @param {string} language Language of month and day names, e.g. 'de'
   *
   * @return {string}
   */
  function formatDate(time, pattern, language) {
    const date = new Date(time * 1000);
    const pad  = (number) => String(number).padStart(2, '0');
    /**
     * name Returns one part of the date as text (month, weekday, AM/PM, time zone)
     *
     * @param {Object} options Options of Intl.DateTimeFormat
     * @param {string} part    Part of the result, e.g. 'month'
     *
     * @return {string}
     */
    const name = (options, part) => {
      let parts;
      try {
        parts = new Intl.DateTimeFormat(language, options).formatToParts(date);
      } catch (err) {
        parts = new Intl.DateTimeFormat('en', options).formatToParts(date);   // unknown language
      }
      const found = parts.find((item) => item.type === part);
      return found ? found.value : '';
    };
    const hour12 = date.getHours() % 12 || 12;
    const tokens = {
      d: () => String(date.getDate()),       dd: () => pad(date.getDate()),
      M: () => String(date.getMonth() + 1),  MM: () => pad(date.getMonth() + 1),
      MMM: () => name({ month: 'short', day: 'numeric' }, 'month'),
      MMMM: () => name({ month: 'long', day: 'numeric' }, 'month'),
      yy: () => pad(date.getFullYear() % 100), yyyy: () => String(date.getFullYear()),
      EEE: () => name({ weekday: 'short' }, 'weekday'), EEEE: () => name({ weekday: 'long' }, 'weekday'),
      H: () => String(date.getHours()), HH: () => pad(date.getHours()),
      h: () => String(hour12), hh: () => pad(hour12),
      mm: () => pad(date.getMinutes()), ss: () => pad(date.getSeconds()),
      a: () => (date.getHours() < 12 ? 'AM' : 'PM'),
      z: () => name({ timeZoneName: 'short' }, 'timeZoneName'),
    };
    return pattern.replace(/'((?:[^']|'')*)'|([a-zA-Z])\2*/g, (match, quoted) => {
      if (quoted !== undefined) return quoted === '' ? "'" : quoted.replace(/''/g, "'");
      return tokens[match] ? tokens[match]() : match;
    });
  }

  /**
   * cleanRows Keeps valid points in ascending order and turns milliseconds into seconds
   *
   * The library needs every time only once and in ascending order.
   *
   * @param {Array}  rows  [[time in ms, value, ...], ...]
   * @param {number} count Number of series
   *
   * @return {Array} [{time, values}, ...]
   */
  function cleanRows(rows, count) {
    const points = [];
    let last = 0;
    (Array.isArray(rows) ? rows : []).forEach((row) => {
      if (!Array.isArray(row)) return;
      const time   = Math.floor(Number(row[0]) / 1000);
      const values = row.slice(1, count + 1).map(Number);
      if (!(time > last) || values.length < count || !values.every(Number.isFinite)) return;
      last = time;
      points.push({ time: time, values: values });
    });
    return points;
  }

  /**
   * gapTimes Returns the times of empty points for gaps in the data
   *
   * The library puts all points side by side at the same distance. Without these
   * empty points an outage of two days would look like one normal step.
   *
   * @param {Array} points Result of cleanRows()
   *
   * @return {number[]} Times in seconds, ascending
   */
  function gapTimes(points) {
    const steps = points.slice(1).map((point, i) => point.time - points[i].time).sort((a, b) => a - b);
    const step  = steps[Math.floor(steps.length / 2)];   // usual distance (median)
    const times = [];
    if (!step) return times;
    for (let i = 1; i < points.length; i++) {
      for (let t = points[i - 1].time + step; t < points[i].time - step / 2; t += step) {
        if (times.length >= MAX_FILL_POINTS) return times;
        times.push(t);
      }
    }
    return times;
  }

  /**
   * create Creates a chart in an element
   *
   * Structure inside the element: legend, plot area (with the tooltip). The
   * plot area has the fixed height of the web kit (--fm-chart-height).
   *
   * @param {HTMLElement} root     Empty element for the chart
   * @param {Object}      settings See the head of this file
   *
   * @return {Object} {setData(labels, rows), remove()}
   */
  function create(root, settings) {
    const type     = TYPES[settings.type] || TYPES.line;
    const fmt      = Object.assign({}, DEFAULT_FORMAT, settings.format);
    const decimals = Math.max(0, Math.min(8, Number(settings.decimals) || 0));
    const unit     = settings.unit ? ' ' + settings.unit : '';
    const position = ['top', 'bottom', 'right'].includes(settings.legend) ? settings.legend : 'none';
    const palette  = (settings.colors && settings.colors.length > 0) ? settings.colors : ['--brand'];

    let names     = [];           // names of the series
    let series    = [];           // series of the library, same order as names
    let valuesAt  = new Map();    // time => real values (stacked series only know sums)
    let shortSpan = false;        // data cover less than two days

    root.textContent = '';
    root.classList.add('fmce-chart', 'fmce-chart--legend-' + position);
    const legend  = document.createElement('ul');
    const plot    = document.createElement('div');
    const tooltip = document.createElement('div');
    legend.className  = 'fmce-chart-legend';
    legend.hidden     = true;
    plot.className    = 'fm-chart__canvas fmce-chart-plot';
    tooltip.className = 'fmce-chart-tooltip';
    tooltip.hidden    = true;
    tooltip.setAttribute('aria-hidden', 'true');   // the page offers the values as a table
    root.append(legend, plot);

    /**
     * colorOf Returns the colour of a series in the active theme
     *
     * @param {number} index Number of the series
     *
     * @return {string}
     */
    const colorOf = (index) => resolveColor(palette[index % palette.length]);

    /**
     * tickLabel Returns the label of the time axis for one tick
     *
     * Over two days and more only dates are shown (one per day); '' hides the
     * ticks in between. Shorter ranges show the time, and the date at midnight.
     *
     * @param {number} time     Unix time in seconds
     * @param {number} tickType TickMarkType: 0 year, 1 month, 2 day, 3 and more time of day
     *
     * @return {string}
     */
    const tickLabel = (time, tickType) => {
      const isTime = tickType >= LWC.TickMarkType.Time;
      if (settings.axis === 'time') return formatDate(time, fmt.axis_time, fmt.language);
      if (shortSpan && settings.axis !== 'date' && isTime) return formatDate(time, fmt.axis_time, fmt.language);
      return isTime ? '' : formatDate(time, fmt.axis, fmt.language);
    };

    const chart = LWC.createChart(plot, {
      autoSize: true,
      layout: {
        background: { type: LWC.ColorType.Solid, color: 'transparent' },
        fontSize: 12,
        attributionLogo: true,   // licence: link to TradingView, never switch it off
      },
      grid: { vertLines: { visible: false } },
      rightPriceScale: {
        borderVisible: false,
        entireTextOnly: true,
        // Areas and columns stand on the zero line, so almost no room below it
        scaleMargins: { top: 0.1, bottom: type.fromZero ? 0.04 : 0.1 },
      },
      timeScale: {
        borderVisible: false,
        timeVisible: true,
        secondsVisible: false,
        minBarSpacing: 0.001,   // all points fit, also 30 days with a point every 5 minutes
        lockVisibleTimeRangeOnResize: true,
        tickMarkFormatter: tickLabel,
      },
      localization: { timeFormatter: (time) => formatDate(time, fmt.datetime, fmt.language) },
      crosshair: { horzLine: { visible: false, labelVisible: false }, vertLine: { labelVisible: false } },
      handleScroll: false,   // the page scrolls over the chart, the chart always shows all data
      handleScale: false,
    });
    plot.append(tooltip);

    /**
     * priceFormat Returns the number format of the value axis
     *
     * Decimals are left out when no tick of the axis needs them ("98.000" instead of "98.000,00").
     *
     * @return {Object} Price format of the library
     */
    const priceFormat = () => ({
      type: 'custom',
      minMove: Math.pow(10, -decimals),
      formatter: (value) => formatNumber(value, decimals, fmt),
      tickmarksFormatter: (values) => {
        const whole = values.every((value) => Math.abs(value - Math.round(value)) < 1e-9);
        return values.map((value) => formatNumber(value, whole ? 0 : decimals, fmt));
      },
    });

    /**
     * styleOf Returns the colour options of a series
     *
     * @param {number} index Number of the series
     *
     * @return {Object} Options for the series type of this chart
     */
    const styleOf = (index) => {
      const color = colorOf(index);
      if (type.series === LWC.LineSeries) return { color: color };
      if (type.series === LWC.HistogramSeries) return { color: color };
      const background = cssVar('--surface', '#10232f');
      const fill       = mixColor(color, background, type.stacked ? 0.45 : 0.25);
      return { lineColor: color, topColor: fill, bottomColor: type.stacked ? fill : background };
    };

    /**
     * applyTheme Sets all colours from the active theme
     *
     * @return {void}
     */
    const applyTheme = () => {
      const line = cssVar('--border-strong', '#35546b');
      chart.applyOptions({
        layout: { textColor: cssVar('--chart-text', '#9cb2c2'), fontFamily: cssVar('--font-sans', 'sans-serif') },
        grid: { horzLines: { color: cssVar('--chart-grid', '#213a4b') } },
        crosshair: { vertLine: { color: line } },
      });
      series.forEach((item, index) => item.applyOptions(styleOf(index)));
      legend.querySelectorAll('.fmce-chart-swatch').forEach((swatch, index) => {
        swatch.style.backgroundColor = colorOf(index);
      });
      tooltip.hidden = true;
    };

    /**
     * buildSeries Creates the series of the chart and the legend
     *
     * Stacked: the series with the largest sum is drawn first, the others on top of it.
     *
     * @return {void}
     */
    const buildSeries = () => {
      series.forEach((item) => chart.removeSeries(item));
      series = new Array(names.length);
      const order = names.map((name, index) => index);
      if (type.stacked) order.reverse();
      order.forEach((index) => {
        const options = Object.assign({
          lineWidth: 1,
          priceLineVisible: false,
          lastValueVisible: names.length === 1,
          priceFormat: priceFormat(),
        }, styleOf(index));
        if (type.series === LWC.HistogramSeries) delete options.lineWidth;
        if (type.fromZero) {
          options.autoscaleInfoProvider = (original) => {
            const info = original();
            if (info && info.priceRange) {
              info.priceRange.minValue = Math.min(0, info.priceRange.minValue);
              info.priceRange.maxValue = Math.max(0, info.priceRange.maxValue);
            }
            return info;
          };
        }
        series[index] = chart.addSeries(type.series, options);
      });
    };

    /**
     * buildLegend Writes the names of the series into the legend
     *
     * @param {number[]|undefined} newest Values of the newest point
     *
     * @return {void}
     */
    const buildLegend = (newest) => {
      legend.textContent = '';
      legend.hidden = position === 'none';
      names.forEach((name, index) => {
        const item   = document.createElement('li');
        const swatch = document.createElement('span');
        swatch.className = 'fmce-chart-swatch';
        swatch.style.backgroundColor = colorOf(index);
        const label = document.createElement('span');
        label.textContent = name;
        item.append(swatch, label);
        if (settings.legendValues && newest) {
          const value = document.createElement('strong');
          value.textContent = formatNumber(newest[index], decimals, fmt);
          item.append(value);
        }
        legend.append(item);
      });
    };

    /**
     * showTooltip Shows time and values of the point below the pointer
     *
     * @param {Object} param Event of the library (crosshair move or click)
     *
     * @return {void}
     */
    const showTooltip = (param) => {
      const values = (param.point && param.time !== undefined) ? valuesAt.get(param.time) : undefined;
      if (!values) {
        tooltip.hidden = true;
        return;
      }
      tooltip.textContent = '';
      const head = document.createElement('p');
      head.className = 'fmce-chart-tooltip-time';
      head.textContent = formatDate(param.time, fmt.datetime, fmt.language);
      tooltip.append(head);
      values.forEach((value, index) => {
        const row    = document.createElement('p');
        const swatch = document.createElement('span');
        const label  = document.createElement('span');
        const number = document.createElement('strong');
        swatch.className = 'fmce-chart-swatch';
        swatch.style.backgroundColor = colorOf(index);
        label.textContent  = names[index];
        number.textContent = formatNumber(value, decimals, fmt) + unit;
        row.append(swatch, label, number);
        tooltip.append(row);
      });
      tooltip.hidden = false;

      // Beside the pointer, on the side with more room, never outside the plot area
      const gap  = 12;
      const left = param.point.x > plot.clientWidth / 2
        ? param.point.x - tooltip.offsetWidth - gap
        : param.point.x + gap;
      const top  = param.point.y - tooltip.offsetHeight / 2;
      tooltip.style.left = Math.max(0, Math.min(left, plot.clientWidth - tooltip.offsetWidth)) + 'px';
      tooltip.style.top  = Math.max(0, Math.min(top, plot.clientHeight - tooltip.offsetHeight)) + 'px';
    };

    /**
     * setData Shows new data (the first time and after every refresh)
     *
     * @param {string[]} labels Names of the series
     * @param {Array}    rows   [[time in ms, value per series ...], ...]
     *
     * @return {boolean} false if there is no valid point
     */
    const setData = (labels, rows) => {
      const points = cleanRows(rows, labels.length);
      const same   = labels.length === names.length;
      names = labels.slice();
      if (!same) buildSeries();
      buildLegend(points.length > 0 ? points[points.length - 1].values : undefined);

      valuesAt  = new Map(points.map((point) => [point.time, point.values]));
      shortSpan = points.length > 1 && points[points.length - 1].time - points[0].time < 2 * DAY;
      const gaps = gapTimes(points).map((time) => ({ time: time }));

      series.forEach((item, index) => {
        const data = points.map((point) => ({
          time: point.time,
          value: type.stacked
            ? point.values.slice(0, index + 1).reduce((sum, value) => sum + value, 0)
            : point.values[index],
        }));
        // Empty points keep the distance of a gap; lines and areas run straight across it
        item.setData(gaps.length > 0 ? data.concat(gaps).sort((a, b) => a.time - b.time) : data);
      });
      chart.timeScale().fitContent();
      tooltip.hidden = true;
      return points.length > 0;
    };

    chart.subscribeCrosshairMove(showTooltip);
    chart.subscribeClick(showTooltip);   // touch screens: a tap shows the values
    document.addEventListener('themechange', applyTheme);
    applyTheme();
    // The canvas does not notice that the web font has arrived: set the font again
    if (document.fonts) document.fonts.ready.then(applyTheme);

    return {
      setData: setData,
      /**
       * remove Removes the chart and its event handlers
       *
       * @return {void}
       */
      remove: () => {
        document.removeEventListener('themechange', applyTheme);
        chart.remove();
        root.textContent = '';
      },
    };
  }

  window.FmceCharts = { create: create };
})();
