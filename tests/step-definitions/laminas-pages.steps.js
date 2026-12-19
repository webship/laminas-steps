'use strict';

// The pages the framework itself answers with: the welcome page of a new app,
// the error pages by their status, the debug page of an error in development
// and the check that a live app shows no debug information, and an address
// that answers with JSON (the health or ping address of an API).
//
// The status a step reads is the one the browser received for the page on
// screen (webship-js records it for every navigation), so it follows the
// session and the forms the scenario sent; webship-js's own "the response
// status code should be ..." reads the same.

const { Then } = require('@cucumber/cucumber');
const { friendly } = require('webship-js/tests/step-definitions/webship');
const {
  budget,
  clean,
  siteUrl,
  currentPath,
  pageSummary,
} = require('./laminas-helpers');

// The reason phrases of the error statuses the framework's error page prints
// ("We encountered a 404 Not Found error.").
const REASONS = {
  400: 'Bad Request',
  401: 'Unauthorized',
  403: 'Forbidden',
  404: 'Not Found',
  405: 'Method Not Allowed',
  500: 'Internal Server Error',
  503: 'Service Unavailable',
};

/**
 * Assert that the browser shows the error page of a status: the page answered
 * with that status, and it says so: the code in its title or main heading, or
 * in its text with the reason ("We encountered a 404 Not Found error."). An
 * app with error pages of its own passes as long as they print the code.
 *
 * Example #1: Then I should see the 404 error page
 * Example #2: Then I should see the 500 error page
 * Example #3: And we should see the 404 error page
 * Example #4: Then I should not see the 500 error page
 * Example #5: But we should not see the 404 error page
 */
Then(/^(I |we )*should( not)* see the (\d{3}) error page$/, async function (pronounCase, notCase, code) {
  const wanted = Number(code);
  const reason = REASONS[wanted] || '';
  const says = (s) => s.title.includes(code) || s.heading.includes(code)
    || new RegExp(`\\b${code}\\b${reason ? `\\s*${reason}` : ''}`, 'i').test(s.text);
  const shows = (s) => s.status === wanted && says(s);
  const summary = await pageSummary(this);
  if (notCase ? !shows(summary) : shows(summary)) return;
  const what = `HTTP ${summary.status === null ? '(status unknown)' : summary.status}, "${summary.title}"${summary.heading ? `, heading "${summary.heading}"` : ''}`;
  if (notCase) {
    throw friendly({ message: `Expected not to see the ${code} error page, but the browser shows it (${what}) at ${currentPath(this)}.`, hint: 'The step reads the status the browser received for the page on screen.' });
  }
  throw friendly({
    message: `Expected the ${code} error page, but the browser shows ${what} at ${currentPath(this)}: "${summary.text.slice(0, 160)}".`,
    hint: summary.status === wanted
      ? `The status is right, but the page does not say ${code}${reason ? ` ${reason}` : ''}: the framework's error page says "We encountered a ${code}${reason ? ` ${reason}` : ''} error."`
      : 'The step reads the status the browser received for the page on screen (the one the last navigation, link or form brought).',
  });
});

/** The signs of a debug page the page shows: what a live app must never print. */
async function debugSigns(world) {
  return world.page.evaluate(() => {
    const text = (document.body ? document.body.innerText : '').replace(/\s+/g, ' ');
    const signs = [];
    const title = document.querySelector('.exc-title');
    if (title) signs.push(`the exception class "${title.textContent.replace(/\s+/g, ' ').trim()}"`);
    if (/\bStack frames \(\d+\)/.test(text) || document.querySelector('.frames-container, .frame-file')) signs.push('the stack frames');
    if (/\b(?:Exception|Stack) trace\b/i.test(text)) signs.push('an exception trace');
    const file = text.match(/[\w./…-]+\.php(?::| on line | at line )\d+/);
    if (file) signs.push(`a source file "${file[0]}"`);
    if (/\b[A-Z][A-Za-z]+\\[A-Z][A-Za-z]+\\[A-Z]/.test(text)) signs.push('class names of the app');
    if (/\bServer\/Request Data\b|\bEnvironment Variables\b/i.test(text)) signs.push('the request and environment data');
    return signs;
  }).catch(() => []);
}

/**
 * Assert that the page shows no debug information: no exception class, no
 * stack frames, no source file and line, no class names, no request or
 * environment data. A live app answers an error with its plain error page;
 * the debug page of development mode shows how the app is built to anybody.
 * "should show" asserts the other side: an app in development mode.
 *
 * Example #1: Then the page should not show debug information
 * Example #2: Then the page should show debug information
 * Example #3: And the page should not show debug information
 * Example #4: But the page should not show debug information
 * Example #5: And the page should show debug information
 */
Then(/^the page should( not)* show debug information$/, async function (notCase) {
  const signs = await debugSigns(this);
  if (notCase && signs.length) {
    throw friendly({
      message: `The page shows debug information: ${signs.join(', ')} (${currentPath(this)}).`,
      hint: 'A live app runs out of development mode (composer development-disable): an error then renders the plain error page.',
    });
  }
  if (!notCase && !signs.length) {
    const summary = await pageSummary(this);
    throw friendly({
      message: `Expected the page to show debug information, but it shows none (HTTP ${summary.status}, "${summary.title}").`,
      hint: 'Only an app in development mode (composer development-enable) shows its debug page for an error.',
    });
  }
});

/**
 * Assert the exception the debug page of an error names: its class
 * ("RuntimeException") or its message, as the page's title of the error
 * shows them. Only an app in development mode shows a debug page.
 *
 * Example #1: Then the debug page should name the exception "RuntimeException"
 * Example #2: Then the debug page should name the exception "A page of the test app that fails on purpose."
 * Example #3: And the debug page should name the exception "RuntimeException"
 * Example #4: Then the debug page should name the exception "InvalidArgumentException"
 * Example #5: And the debug page should name the exception "fails on purpose"
 */
Then(/^the debug page should name the exception "([^"]*)"$/, async function (wanted) {
  const seen = await this.page.evaluate(() => {
    const text = (el) => (el ? el.textContent.replace(/\s+/g, ' ').trim() : '');
    return { name: text(document.querySelector('.exc-title')), message: text(document.querySelector('.exc-message')).replace(/\s*COPY\s*HIDE\s*$/i, '') };
  }).catch(() => ({ name: '', message: '' }));
  if (!seen.name && !seen.message) {
    const summary = await pageSummary(this);
    throw friendly({
      message: `The page is not a debug page (HTTP ${summary.status}, "${summary.title}" at ${currentPath(this)}): it names no exception.`,
      hint: 'Only an app in development mode (composer development-enable) shows its debug page for an error.',
    });
  }
  const hit = seen.name === wanted || seen.name.endsWith(`\\${wanted}`) || seen.message.includes(wanted);
  if (!hit) {
    throw friendly({
      message: `Expected the debug page to name the exception "${wanted}", but it names ${seen.name}: "${seen.message}".`,
      hint: 'Name the class of the exception (its short name will do) or a part of its message.',
    });
  }
});

/**
 * Assert that the browser shows, or does not show, the welcome page of a new
 * app made from the official skeleton: a main heading that starts with
 * "Welcome to", and the links of the skeleton's navigation to the
 * documentation and to the ping address of the API. A real app replaces it.
 *
 * Example #1: Then I should see the welcome page
 * Example #2: Then I should not see the welcome page
 * Example #3: And we should see the welcome page
 * Example #4: But I should not see the welcome page
 * Example #5: Then we should see the welcome page
 */
Then(/^(I |we )*should( not)* see the welcome page$/, async function (pronounCase, notCase) {
  const read = () => this.page.evaluate(() => {
    const heading = document.querySelector('main h1, h1');
    const links = [...document.querySelectorAll('a')].map((a) => ({ text: a.textContent.replace(/\s+/g, ' ').trim(), href: a.getAttribute('href') || '' }));
    return {
      heading: heading ? heading.textContent.replace(/\s+/g, ' ').trim() : '',
      docs: links.some((l) => /^docs$/i.test(l.text)),
      ping: links.some((l) => /\/api\/ping$/.test(l.href)),
    };
  }).catch(() => ({ heading: '', docs: false, ping: false }));
  const seen = await read();
  const welcome = /^Welcome to\b/i.test(seen.heading) && seen.docs && seen.ping;
  if (notCase && welcome) {
    throw friendly({ message: `Expected not to see the welcome page, but ${currentPath(this)} shows it ("${seen.heading}").`, hint: 'A new app shows the welcome page at its home address until the app replaces it.' });
  }
  if (!notCase && !welcome) {
    const missing = [];
    if (!/^Welcome to\b/i.test(seen.heading)) missing.push(`a main heading that starts with "Welcome to" (it is "${seen.heading}")`);
    if (!seen.docs) missing.push('the "Docs" link');
    if (!seen.ping) missing.push('the link to the ping address (/api/ping)');
    throw friendly({ message: `Expected the welcome page at ${currentPath(this)}, but it has no ${missing.join(', no ')}.`, hint: 'The welcome page is the home page of a new app made from the skeleton: open "/".' });
  }
});

/**
 * Ask an address of the app for JSON, as a client of its API does (with the
 * cookies of the browser), and assert that it answers HTTP 200 with a JSON
 * object that has a key: the ping address of the skeleton answers
 * {"ack": <the time>}.
 *
 * Example #1: Then the address "/api/ping" should answer JSON with the key "ack"
 * Example #2: Then the address "/api/health" should answer JSON with the key "status"
 * Example #3: And the address "/api/ping" should answer JSON with the key "ack"
 * Example #4: Then the address "/api/version" should answer JSON with the key "version"
 * Example #5: But the address "/api/ping" should answer JSON with the key "ack"
 */
Then(/^the address "([^"]*)" should answer JSON with the key "([^"]*)"$/, async function (path, key) {
  const url = siteUrl(this, path);
  const response = await this.page.context().request.get(url, { failOnStatusCode: false, ignoreHTTPSErrors: true, timeout: budget(this) });
  const type = response.headers()['content-type'] || '';
  const body = await response.text().catch(() => '');
  let data;
  try {
    data = JSON.parse(body);
  } catch {
    throw friendly({ message: `${path} answered HTTP ${response.status()} with ${type || 'no content type'}, not JSON: "${clean(body).slice(0, 120)}".`, hint: 'Check the address: a JSON handler of the app answers application/json.' });
  }
  if (response.status() !== 200) {
    throw friendly({ message: `${path} answered HTTP ${response.status()}: ${clean(body).slice(0, 120)}`, hint: 'The address should answer HTTP 200 when the app is up.' });
  }
  if (!data || typeof data !== 'object' || !(key in data)) {
    throw friendly({ message: `${path} answered JSON without the key "${key}": ${clean(body).slice(0, 160)}`, hint: `The keys it has: ${data && typeof data === 'object' ? Object.keys(data).join(', ') || '(none)' : '(not an object)'}.` });
  }
});
