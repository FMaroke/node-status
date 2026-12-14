/**
 * FMCE Node Status - page behaviour: peer table toggle, dark/light switch,
 * back-to-top button and cookie notice.
 *
 * Copyright 2026 FMCE Concept UG - SPDX-License-Identifier: Apache-2.0
 * CoAuthor: Claude / Claude Code - Opus 5.5
 */
(() => {
  'use strict';

  /* ---------- Show / hide the peer table ---------- */
  const peersLink = document.getElementById('peerslink');
  const peersPanel = document.getElementById('peerstable');
  if (peersLink && peersPanel) {
    peersLink.hidden = false;
    peersLink.addEventListener('click', () => {
      const hide = !peersPanel.hidden;
      peersPanel.hidden = hide;
      peersLink.textContent = hide ? peersLink.dataset.labelShow : peersLink.dataset.labelHide;
      peersLink.setAttribute('aria-expanded', String(!hide));
    });
  }

  /**
   * setCookie Stores a technical cookie for one year
   *
   * @param {string} name  Cookie name
   * @param {string} value Simple value (letters only)
   *
   * @return {void}
   */
  const setCookie = (name, value) => {
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = name + '=' + value + '; Max-Age=31536000; Path=/; SameSite=Lax' + secure;
  };

  /* ---------- Dark/Light switch ----------
     All colours and images follow <html data-theme>, so no reload is needed. The
     cookie tells PHP the theme of the next page view. The event "themechange"
     lets other scripts follow (js/charts.js draws the charts again). */
  const root = document.documentElement;
  const themeBtn = document.querySelector('[data-theme-toggle]');
  if (themeBtn) {
    /**
     * currentTheme Returns the active theme
     *
     * @return {string} 'dark' or 'light'
     */
    const currentTheme = () => (root.dataset.theme === 'light' ? 'light' : 'dark');
    /**
     * updateLabel Makes label and tooltip of the button name the theme it switches to
     *
     * @return {void}
     */
    const updateLabel = () => {
      const label = currentTheme() === 'dark' ? themeBtn.dataset.labelToLight : themeBtn.dataset.labelToDark;
      themeBtn.setAttribute('aria-label', label);
      themeBtn.title = label;
    };
    themeBtn.addEventListener('click', () => {
      const next = currentTheme() === 'dark' ? 'light' : 'dark';
      root.dataset.theme = next;
      setCookie('theme', next);
      const meta = document.querySelector('meta[name="theme-color"]');
      if (meta) meta.content = getComputedStyle(root).getPropertyValue('--bg').trim();
      updateLabel();
      document.dispatchEvent(new CustomEvent('themechange', { detail: { theme: next } }));
    });
    updateLabel();
    themeBtn.hidden = false;
  }

  /* ---------- Links to other sites of the operator ----------
     PHP adds fm_lang and fm_theme to them ('link_params_hosts' in config.php):
     fm_theme follows the theme button. */
  document.addEventListener('themechange', (event) => {
    document.querySelectorAll('a[href*="fm_theme="]').forEach((link) => {
      const url = new URL(link.href);
      url.searchParams.set('fm_theme', event.detail.theme);
      link.href = url.href;
    });
  });

  /* ---------- Back-to-top and cookie notice ----------
     The Top button appears after one screen height. The notice is shown until
     "OK" is clicked (technical cookie "cookie_notice", then PHP leaves it out).
     While it is visible, the Top button sits above it and the footer gets extra
     room: the web kit reads the height from --fm-to-top-offset. */
  const topBtn = document.querySelector('[data-to-top]');
  const notice = document.querySelector('[data-cookie-notice]');
  const noticeOk = document.querySelector('[data-cookie-notice-ok]');

  if (topBtn) {
    /**
     * toggle Shows the Top button only when the page is scrolled down
     *
     * @return {void}
     */
    const toggle = () => { topBtn.hidden = window.scrollY < window.innerHeight; };
    window.addEventListener('scroll', toggle, { passive: true });
    topBtn.addEventListener('click', (event) => {
      window.scrollTo({ top: 0 });
      // Keyboard (detail 0): go on at the top instead of on the button that is hidden now
      const main = document.getElementById('container');
      if (event.detail === 0 && main) main.focus({ preventScroll: true });
    });
    toggle();
  }

  if (notice && noticeOk) {
    /**
     * placeAboveNotice Writes the height of the cookie notice to --fm-to-top-offset
     *
     * @return {void}
     */
    const placeAboveNotice = () => {
      if (notice.isConnected) {
        root.style.setProperty('--fm-to-top-offset', (notice.offsetHeight + 12) + 'px');
      } else {
        root.style.removeProperty('--fm-to-top-offset');
      }
    };
    notice.hidden = false;
    placeAboveNotice();
    window.addEventListener('resize', placeAboveNotice);
    noticeOk.addEventListener('click', () => {
      setCookie('cookie_notice', 'ok');
      notice.remove();
      placeAboveNotice();
    });
  }
})();
