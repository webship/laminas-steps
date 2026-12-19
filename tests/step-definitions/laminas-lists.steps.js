'use strict';

// Lists in pages, as a person reads them: the table of a list page with its
// rows, the pagination control under it (the current page, the number of
// pages, the "Next" and "Previous" links), a row found on whichever page holds
// it, a link or button of that row, and the page that asks to confirm a
// deletion with its "Yes" and "No" buttons.
//
// The table is the first visible table of the page's main content; a row is a
// table row with cells (the header row is not one). The pagination control is
// the navigation named "Pagination", else the list with the class
// "pagination", and its current page is the item marked aria-current="page"
// (or "active"). Every page change is a link followed: the steps wait for the
// new page.

const { Given, When, Then } = require('@cucumber/cucumber');
const { friendly } = require('webship-js/tests/step-definitions/webship');
const {
  budget,
  clean,
  listed,
  siteUrl,
  currentPath,
  afterNavigation,
  open,
  eventually,
} = require('./laminas-helpers');

/** The table of the list: the first visible table of the main content, else of the page. */
function listTable(world) {
  return world.page.locator('main table, [role="main"] table, table').filter({ visible: true }).first();
}

/** The rows of the list on the page on screen, as the texts of their cells. */
async function listRows(world) {
  const table = listTable(world);
  if (!(await table.count())) return null;
  return table.evaluate((t) => [...t.querySelectorAll('tr')]
    .filter((tr) => tr.querySelector('td'))
    .map((tr) => [...tr.querySelectorAll('td')].map((td) => td.textContent.replace(/\s+/g, ' ').trim())));
}

/** The pagination control of the page: its current page, its pages and whether it has a next and a previous page. */
async function pagination(world) {
  return world.page.evaluate(() => {
    const nav = document.querySelector('nav[aria-label="Pagination" i], nav[aria-label*="pagination" i]') || (document.querySelector('ul.pagination') || {}).parentElement || null;
    if (!nav) return null;
    const items = [...nav.querySelectorAll('li, a, span')];
    const numbers = items.map((el) => Number(el.textContent.trim())).filter((n) => Number.isInteger(n) && n > 0);
    const currentEl = nav.querySelector('[aria-current="page"]') || nav.querySelector('.active');
    const linkTo = (re) => [...nav.querySelectorAll('a[href]')].some((a) => re.test(a.textContent.trim()) || re.test(a.getAttribute('rel') || ''));
    return {
      current: currentEl ? Number(currentEl.textContent.trim()) || null : null,
      pages: numbers.length ? Math.max(...numbers) : 1,
      next: linkTo(/^(next|›|»|>|>>)$/i),
      previous: linkTo(/^(previous|prev|‹|«|<|<<)$/i),
    };
  }).catch(() => null);
}

const NO_LIST_HINT = 'A list page shows its rows in a table in the main content; open the list first (for example I go to "/album").';

/** Follow a link of the pagination control, by its text ("Next", "Previous", or a page number). */
async function followPageLink(world, text) {
  const nav = world.page.locator('nav[aria-label="Pagination" i], nav[aria-label*="pagination" i], ul.pagination').first();
  if (!(await nav.count())) {
    throw friendly({ message: `The list at ${currentPath(world)} has no pagination control: it fits on one page.`, hint: 'The pagination control is a navigation named "Pagination" (or a list with the class "pagination") under the table.' });
  }
  const re = {
    next: /^\s*(next|›|»|>|>>)\s*$/i,
    previous: /^\s*(previous|prev|‹|«|<|<<)\s*$/i,
  }[text] || new RegExp(`^\\s*${text}\\s*$`);
  const link = nav.locator('a[href]').filter({ hasText: re }).first();
  if (!(await link.count())) {
    const state = await pagination(world);
    throw friendly({
      message: `The list has no link to the ${/^\d+$/.test(text) ? `page ${text}` : `${text} page`}: it is on page ${state && state.current} of ${state && state.pages}.`,
      hint: 'On the first page there is no previous page, and on the last page no next one.',
    });
  }
  await afterNavigation(world, () => link.click());
}

/** Whether a row holds a text: one of its cells is the text, or holds it. */
function rowHolds(cells, text) {
  const wanted = clean(text);
  return cells.some((cell) => cell === wanted) || cells.join(' ').includes(wanted);
}

/**
 * Find the row of the list that holds a text, on whichever page holds it: the
 * search starts at the first page and follows "Next" to the last. The browser
 * ends on the page of the row (or on the last page when no row holds it).
 *
 * @returns {Promise<boolean>}
 */
async function findRowAcrossPages(world, text) {
  if ((await listRows(world)) === null) {
    throw friendly({ message: `There is no list on ${currentPath(world)}.`, hint: NO_LIST_HINT });
  }
  let state = await pagination(world);
  if (state && state.current && state.current !== 1) await followPageLink(world, '1');
  for (let guard = 0; guard < 500; guard += 1) {
    const rows = (await listRows(world)) || [];
    if (rows.some((cells) => rowHolds(cells, text))) return true;
    state = await pagination(world);
    if (!state || !state.next) return false;
    await followPageLink(world, 'next');
  }
  return false;
}

/** The row of the page on screen that holds a text. */
function rowLocator(world, text) {
  return listTable(world).locator('tr').filter({ has: world.page.locator('td') }).filter({ hasText: clean(text) }).first();
}

/**
 * Assert how many rows the list shows on the page on screen (the rows with
 * cells: the header row does not count).
 *
 * Example #1: Then the list should show 5 rows
 * Example #2: And the list should show 2 rows
 * Example #3: Then the list should show 1 row
 * Example #4: And the list should show 0 rows
 * Example #5: Then the list should show 10 rows
 */
Then(/^the list should show (\d+) rows?$/, async function (count) {
  const wanted = Number(count);
  let rows = null;
  await eventually(this, async () => (rows = await listRows(this)), (r) => r !== null && r.length === wanted, () => ({
    message: rows === null ? `There is no list on ${currentPath(this)}.` : `Expected the list to show ${wanted} rows, but it shows ${rows.length} (${currentPath(this)}).`,
    hint: rows === null ? NO_LIST_HINT : 'A row is a table row with cells; the header row does not count. A list in pages shows a page of rows at a time.',
  }));
});

/**
 * Assert the page of the list the browser shows: the current page of the
 * pagination control under the table. A list that fits on one page is on page
 * 1.
 *
 * Example #1: Then I should be on page 2 of the list
 * Example #2: And I should be on page 1 of the list
 * Example #3: Then we should be on page 3 of the list
 * Example #4: And we should be on page 1 of the list
 * Example #5: Then I should be on page 3 of the list
 */
Then(/^(I |we )*should be on page (\d+) of the list$/, async function (pronounCase, number) {
  const state = await pagination(this);
  const current = state ? state.current : 1;
  if (current !== Number(number)) {
    throw friendly({ message: `Expected page ${number} of the list, but the browser shows page ${current} of ${state ? state.pages : 1} (${this.page.url()}).`, hint: 'The current page is the item of the pagination control marked aria-current="page" (or "active").' });
  }
});

/**
 * Assert how many pages the list has: the highest page number of its
 * pagination control (1 for a list without one).
 *
 * Example #1: Then the list should have 3 pages
 * Example #2: And the list should have 1 page
 * Example #3: Then the list should have 2 pages
 * Example #4: And the list should have 3 pages
 * Example #5: Then the list should have 4 pages
 */
Then(/^the list should have (\d+) pages?$/, async function (count) {
  if ((await listRows(this)) === null) throw friendly({ message: `There is no list on ${currentPath(this)}.`, hint: NO_LIST_HINT });
  const state = await pagination(this);
  const pages = state ? state.pages : 1;
  if (pages !== Number(count)) {
    throw friendly({ message: `Expected the list to have ${count} pages, but it has ${pages} (${this.page.url()}).`, hint: 'The number of pages is the highest page number of the pagination control under the table.' });
  }
});

/**
 * Go to the next or the previous page of the list, through the "Next" or
 * "Previous" link of its pagination control.
 *
 * Example #1: When I go to the next page of the list
 * Example #2: And I go to the previous page of the list
 * Example #3: When we go to the next page of the list
 * Example #4: Then I go to the next page of the list
 * Example #5: When we go to the previous page of the list
 */
When(/^(I |we )*go to the (next|previous) page of the list$/, async function (pronounCase, which) {
  await followPageLink(this, which);
});

/**
 * Go to a page of the list by its number, through the link of its pagination
 * control.
 *
 * Example #1: When I go to page 3 of the list
 * Example #2: And I go to page 1 of the list
 * Example #3: When we go to page 2 of the list
 * Example #4: Then I go to page 2 of the list
 * Example #5: When we go to page 3 of the list
 */
When(/^(I |we )*go to page (\d+) of the list$/, async function (pronounCase, number) {
  const state = await pagination(this);
  if (state && state.current === Number(number)) return;
  await followPageLink(this, String(number));
});

/**
 * Assert that a row of the list holds, or that none holds, a text, on
 * whichever page: the step reads the pages from the first one on, and the
 * browser stays on the page of the row.
 *
 * Example #1: Then the list should have a row with "Webship test album"
 * Example #2: Then the list should not have a row with "Webship test album"
 * Example #3: And the list should have a row with "Adele"
 * Example #4: But the list should not have a row with "Webship test album (edited)"
 * Example #5: Then the list should have a row with "Tide and Time"
 */
Then(/^the list should( not)* have a row with "([^"]*)"$/, { timeout: 120000 }, async function (notCase, text) {
  const found = await findRowAcrossPages(this, text);
  if (notCase && found) {
    throw friendly({ message: `Expected no row of the list to hold "${text}", but a row on ${this.page.url()} holds it.`, hint: 'A row holds a text when one of its cells holds it.' });
  }
  if (!notCase && !found) {
    const state = await pagination(this);
    throw friendly({ message: `No row of the list holds "${text}" (${state ? state.pages : 1} page(s) read, from ${currentPath(this)}).`, hint: 'A row holds a text when one of its cells holds it, as the page shows it (escaped, trimmed).' });
  }
});

/**
 * Click a link or a button of the row of the list that holds a text, on
 * whichever page holds it ("Edit", "Delete", or the text of a cell's link).
 * webship-js's own "I click "..." in the "..." row" reads the page on screen
 * only; this one finds the row in the list's pages first.
 *
 * Example #1: When I click "Edit" for the "Webship test album" row of the list
 * Example #2: And I click "Delete" for the "Webship test album" row of the list
 * Example #3: When we click "Edit" for the "Born To Die" row of the list
 * Example #4: When I click "Delete" for the "Webship test album (edited)" row of the list
 * Example #5: And we click "Edit" for the "Tide and Time" row of the list
 */
When(/^(I |we )*click "([^"]*)" for the "([^"]*)" row of the list$/, { timeout: 120000 }, async function (pronounCase, control, text) {
  if (!(await findRowAcrossPages(this, text))) {
    throw friendly({ message: `No row of the list holds "${text}", so there is no "${control}" to click.`, hint: 'Check the text: a row holds it when one of its cells does.' });
  }
  const row = rowLocator(this, text);
  const name = new RegExp(`^\\s*${clean(control).replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}\\s*$`, 'i');
  const target = row.getByRole('link', { name }).or(row.getByRole('button', { name })).first();
  if (!(await target.count())) {
    const controls = await row.locator('a, button, input[type="submit"]').evaluateAll((els) => els.map((e) => (e.textContent || e.value || '').trim()));
    throw friendly({ message: `The "${text}" row of the list has no "${control}" link or button. It has: ${listed(controls)}.`, hint: 'Name the link or button of the row as the page writes it.' });
  }
  await afterNavigation(this, () => target.click());
});

const YES = /^\s*(yes|delete|confirm|ok)\s*$/i;
const NO = /^\s*(no|cancel|keep)\s*$/i;

/** The submit control of the confirmation whose label (its text or value) matches. */
async function confirmationControl(world, re) {
  const controls = world.page.locator('form button, form input[type="submit"]').filter({ visible: true });
  const count = await controls.count();
  for (let i = 0; i < count; i += 1) {
    const c = controls.nth(i);
    const label = await c.evaluate((el) => (el.tagName === 'INPUT' ? el.value : el.textContent) || '');
    if (re.test(label)) return c;
  }
  return null;
}

/**
 * Assert that the page asks to confirm the deletion of an item: it asks "Are
 * you sure …" (or to confirm) about the text, and offers a button that deletes
 * ("Yes", "Delete") and one that keeps the item ("No", "Cancel").
 *
 * Example #1: Then I should be asked to confirm the deletion of "Webship test album"
 * Example #2: And I should be asked to confirm the deletion of "Born To Die"
 * Example #3: Then we should be asked to confirm the deletion of "Webship test album (edited)"
 * Example #4: Then I should be asked to confirm the deletion of "Webship test artist"
 * Example #5: And we should be asked to confirm the deletion of "Tide and Time"
 */
Then(/^(I |we )*should be asked to confirm the deletion of "([^"]*)"$/, async function (pronounCase, text) {
  const body = clean(await this.page.locator('main').first().innerText({ timeout: budget(this) }).catch(() => this.page.locator('body').innerText()));
  const asks = /are you sure|confirm/i.test(body) && body.includes(clean(text));
  const yes = await confirmationControl(this, YES);
  const no = await confirmationControl(this, NO);
  if (!asks || !yes || !no) {
    const missing = [];
    if (!/are you sure|confirm/i.test(body)) missing.push('no question ("Are you sure ...")');
    else if (!body.includes(clean(text))) missing.push(`a question that does not name "${text}"`);
    if (!yes) missing.push('no button that deletes ("Yes", "Delete")');
    if (!no) missing.push('no button that keeps it ("No", "Cancel")');
    throw friendly({ message: `Expected the page to ask to confirm the deletion of "${text}", but it has ${missing.join(', ')} (${currentPath(this)}): "${body.slice(0, 160)}".`, hint: 'Open the delete link of the row first (I click "Delete" for the "..." row of the list).' });
  }
});

/**
 * Answer the confirmation of a deletion: "confirm" presses the button that
 * deletes ("Yes", "Delete"), "cancel" the one that keeps the item ("No",
 * "Cancel"). The step waits for the page the app goes to next.
 *
 * Example #1: When I confirm the deletion
 * Example #2: When I cancel the deletion
 * Example #3: And we confirm the deletion
 * Example #4: And I cancel the deletion
 * Example #5: Then we confirm the deletion
 */
When(/^(I |we )*(confirm|cancel) the deletion$/, async function (pronounCase, answer) {
  const control = await confirmationControl(this, answer === 'confirm' ? YES : NO);
  if (!control) {
    throw friendly({ message: `The page has no button to ${answer} the deletion (${currentPath(this)}).`, hint: 'The confirmation page offers "Yes" and "No" (or "Delete" and "Cancel") buttons in a form.' });
  }
  await afterNavigation(this, () => control.click());
});

/**
 * Make sure the list at an address has no row that holds a text: each such
 * row (on any page) is deleted through its "Delete" link and the confirmation,
 * as a person would, by the account in the browser. For the start of a
 * scenario that adds the item, so a run that stopped half way leaves nothing
 * in the way.
 *
 * Example #1: Given the list at "/album" has no row with "Webship test album"
 * Example #2: And the list at "/album" has no row with "Webship test album (edited)"
 * Example #3: Given the list at "/albums" has no row with "Webship test"
 * Example #4: And the list at "/album" has no row with "Webship test artist"
 * Example #5: Given the list at "/album" has no row with "Webship test album"
 */
Given(/^the list at "([^"]*)" has no row with "([^"]*)"$/, { timeout: 300000 }, async function (path, text) {
  for (let guard = 0; guard < 20; guard += 1) {
    await open(this, siteUrl(this, path));
    if ((await listRows(this)) === null) {
      throw friendly({ message: `There is no list at ${path} (${this.page.url()}).`, hint: 'Log in first as an account that may delete the list\'s items.' });
    }
    if (!(await findRowAcrossPages(this, text))) return;
    const del = rowLocator(this, text).getByRole('link', { name: /^\s*delete\s*$/i }).or(rowLocator(this, text).getByRole('button', { name: /^\s*delete\s*$/i })).first();
    if (!(await del.count())) {
      throw friendly({ message: `The "${text}" row of the list at ${path} has no "Delete" link.`, hint: 'The account in the browser may not delete it, or the list deletes another way.' });
    }
    await afterNavigation(this, () => del.click());
    const yes = await confirmationControl(this, YES);
    if (yes) await afterNavigation(this, () => yes.click());
  }
  throw friendly({ message: `Rows that hold "${text}" are still in the list at ${path} after 20 deletions.`, hint: 'Check that the account in the browser may delete them.' });
});
