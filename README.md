<p align="center"><img src="https://raw.githubusercontent.com/webship/laminas-steps/2.0.x/assets/logo.svg" alt="Mezzio by Laminas logo" width="320"></p>

# laminas-steps

[![Test](https://github.com/webship/laminas-steps/actions/workflows/test.yml/badge.svg)](https://github.com/webship/laminas-steps/actions/workflows/test.yml)

<!-- links:start -->
**Links:** [npm](https://www.npmjs.com/package/@webship-js/laminas-steps) · [GitHub](https://github.com/webship/laminas-steps) · [Issues](https://github.com/webship/laminas-steps/issues) · [Changelog](https://github.com/webship/laminas-steps/blob/2.0.x/CHANGELOG.md) · [Webship-js](https://webship.co/docs/webship-js/2.0.x)
<!-- links:end -->

Cucumber step definitions for testing apps built on Mezzio, the PSR-15 middleware framework of the Laminas project,
and its components, with [webship-js](https://webship.co/docs/webship-js/2.0.x), a BDD browser automation harness built
on Playwright and Cucumber-js. A framework ships no fixed screens, so the pack covers what the framework and its
official components give every app:

- **the session**: the login form of the session authentication, its refusal, who is signed in, logging out, a session
  that ends;
- **roles and permissions**: a page an account may open and a page the authorization middleware refuses (HTTP 403), as
  a single check or as a table of accounts;
- **the pages of the framework**: the welcome page of a new app, the 404 and 500 error pages, the debug page of an
  error in development mode and the check that a live app shows no debug information, an address that answers JSON
  (the skeleton's ping address);
- **forms**: the errors the form component prints under a field, the messages a page shows (the flash messages after
  a redirect among them), a form whose security token is out of date, and a login form another site sends;
- **lists in pages**: the rows of a table, the pagination control under it (its pages, its current page, "Next" and
  "Previous"), a row found on whichever page holds it, a link of that row, and a deletion that asks for a confirmation.

Each step waits for the page the app answers with (a form sent and a link followed are waited for until the new page
has loaded) and for what it looks for. No step waits on the clock.

No step phrase names the framework: a scenario reads `Then the "Title" field should show the error "Value is required
and can't be empty"` and `When I click "Delete" for the "Born To Die" row of the list`.

Laminas and Mezzio are under the BSD-3-Clause licence. The pack's test app (in [`site/`](site)) is made from the
official skeleton (`mezzio/mezzio-skeleton`) and its own laminas-view templates, and adds the album pages of the
framework's getting-started tutorial (a list, add, edit, delete with a confirmation) with the session authentication,
role-based authorization, flash messages and security tokens of the framework's own packages.

CI builds that app with [DDEV](https://ddev.com) on the runner, runs the whole suite against it twice on every push and
pull request (Node.js 24 and 26), checks after each run that the app holds what it held before, then runs the
assertions that must fail and the development lane. See [The test app](#the-test-app) and
[`.github/workflows/test.yml`](.github/workflows/test.yml).

## Logging in first

Most scenarios start by logging in, so these are the steps to know first:

| Step | What it does |
| --- | --- |
| `Given I am a logged in user with the "editor" user` | Logs in as an account of the users registry, by its handle. The first time in a run through the login form, then its session is put back |
| `When I log in as "viewer" with the login form` | A new session through the login form; fails when the app refuses it |
| `When I log in with the username "viewer" and the password "…"` | Sends the login form as typed and asserts nothing: for scenarios about the login itself |
| `Given I am an anonymous user` | webship-js's own: the browser forgets its session |
| `Then I should be logged in as "editor"` / `Then I should be logged in` / `should not be logged in` | The account page names the account; the login page sends a signed-in account away |
| `When I log out` | The "Log out" link of the page, else the logout address |
| `Then I should see the login form` / `should not see` | A form with a user name and a password field, at the login address |

```gherkin
Scenario: An editor logs in and out
  When I log in as "editor" with the login form
  Then I should be logged in as "editor"
  When I log out
  Then I should see the success message "You have been logged out."
  And I should not be logged in
```

## From nothing to a green run

What the machine needs: Docker, [DDEV](https://ddev.com), git, python3, and Node.js 24 or later with npm. The app runs
in one DDEV project (a web and a database container, about 300 MB of memory together).

**1. The app.** Either way makes the same app: the skeleton 3.19.0 with the test app, the accounts `administrator`,
`editor` and `viewer` (each `@example.com`), and twelve albums (see [The test app](#the-test-app)).

The pack's own build script (the one CI runs) makes it in a DDEV project; its accounts have the password
`dD.123123ddd`:

```bash
git clone https://github.com/webship/laminas-steps.git
SITE_DIR="$PWD/laminas-app" laminas-steps/.github/scripts/build-ddev-site.sh
```

The app answers at `https://laminassteps.ddev.site`.

In the [Webship Workspace](https://github.com/webship/workspace) (container-based, DDEV by default), its plugin for this
framework builds the same app in a sites folder and wires this pack into the testing setup of the site. Its accounts
are the same three, with the workspace's shared password. A new workspace has the `dev/` sites folder:

```bash
bash core/scripts/plugins.sh --require @webship.co/workspace-laminas --with-needs
bash core/scripts/plugins.sh --activate laminas --with-needs
bash core/scripts/plugins.sh --install laminas
bash dev/cmd-laminas-project.sh laminassite --install --add-users
bash dev/cmd-tools-testing.sh laminassite --run
```

That app answers at `https://laminassite.ddev.site`.

**2. A test project.**

```bash
mkdir app-tests && cd app-tests
npm init -y
npm install --save-dev webship-js @webship-js/laminas-steps
npx init-webship-js
```

**3. `cucumber.js`.** Add the pack's step definitions after webship-js's own, and give the world its parameters:

```javascript
requireModule: ['tsx/cjs'],
require: [
  'node_modules/webship-js/tests/step-definitions/**/*.js',
  'node_modules/@webship-js/laminas-steps/tests/step-definitions/**/*.js',
],
tags: process.env.CUCUMBER_TAGS || 'not @wip and not @must-fail and not @development',
worldParameters: {
  // The browser logs "Failed to load resource ... status of N" for every page that answers with an error status (a
  // refused login, a refused form, a refusal, an error page): the scenarios that open them expect it.
  javascript: { mode: 'warn', levels: ['error'], ignore: 'status of (400|401|403|404|405|422|500)' },
  launchUrl: process.env.LAUNCH_URL || 'https://laminassteps.ddev.site',
  users: {
    administrator: { username: 'administrator', email: 'administrator@example.com', password: process.env.CMS_ADMINISTRATOR_PASSWORD || 'dD.123123ddd' },
    editor: { username: 'editor', email: 'editor@example.com', password: process.env.CMS_EDITOR_PASSWORD || 'dD.123123ddd' },
    viewer: { username: 'viewer', email: 'viewer@example.com', password: process.env.CMS_VIEWER_PASSWORD || 'dD.123123ddd' },
  },
  // The pages of the app the steps open (these are the defaults).
  loginPath: '/login',
  logoutPath: '/logout',
  accountPath: '/account',
  // … webship-js's own parameters (minWaitTime, screenshot …)
},
```

This repository's own [`cucumber.js`](cucumber.js) is a whole example.

**4. A feature.** Copy one of the pack's features (they ship in
`node_modules/@webship-js/laminas-steps/tests/features/`) into your `tests/features/`, or write one:

```gherkin
Feature: The albums
  Scenario: A viewer reads the list but may not add to it
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    Then the list should have 3 pages
    And the list should have a row with "Tide and Time"
    But I should not have access to "/album/add"
```

**5. Run.** Set `LAUNCH_URL` to the app's address (the default is the build script's), and run:

```bash
LAUNCH_URL=https://laminassteps.ddev.site npx cucumber-js
LAUNCH_URL=https://laminassite.ddev.site npx cucumber-js        # the Workspace's app
npx cucumber-js tests/features/albums.feature                   # one feature
CUCUMBER_TAGS=@session npx cucumber-js                          # one tag
```

## Install

```bash
npm install --save-dev webship-js @webship-js/laminas-steps
```

Then add its steps to `cucumber.js`, after those of webship-js, as in [From nothing to a green run](#from-nothing-to-a-green-run).

In the [Webship Workspace](https://webship.co/docs/webship-workspace/1.0.x) (container-based, DDEV by default), the
[`@webship.co/workspace-laminas`](https://github.com/webship/workspace-laminas) plugin builds an app and wires this
pack into its tests: see [its Install section](https://github.com/webship/workspace-laminas#install).

## Steps

Each step's JSDoc in [`tests/step-definitions/`](tests/step-definitions) gives five ways to write it and what it says
when it fails.

### Roles and permissions

| Step | What it does |
| --- | --- |
| `Then I should have access to "/album/add"` / `should not have access` | Opens the page: allowed is the page itself; not allowed is the login form, a redirect away, or HTTP 401 or 403 |
| `Then the access to "/album/add" should be:` with a table `\| account \| access \|` | Each account of the table (or `visitor`) and what the app does: `allowed`, `denied` or `login` |

### The pages of the framework

| Step | What it does |
| --- | --- |
| `Then I should see the welcome page` / `should not see` | The home page of a new app: "Welcome to …", the "Docs" link and the link to the ping address |
| `Then I should see the 404 error page` / `the 500 error page` / `should not see` | The status of the page and the error page that says it ("We encountered a 404 Not Found error.") |
| `Then the page should not show debug information` / `should show` | No exception class, stack frames, source files, class names or request data |
| `Then the debug page should name the exception "RuntimeException"` | The class or the message of the exception, on the debug page of development mode |
| `Then the address "/api/ping" should answer JSON with the key "ack"` | HTTP 200 with a JSON object that has the key |

### Forms and messages

| Step | What it does |
| --- | --- |
| `When I fill in "Password" with the password of "viewer"` (`username`, `email`) | A value of an account of the users registry, so no feature writes a password |
| `Then the "Username" field should hold the username of "viewer"` | A refused form gives back what was typed |
| `Then the "Title" field should show the error "Value is required and can't be empty"` | The list of errors the form component prints next to the field |
| `Then the "Title" field should not show an error` | The field shows none |
| `Then I should see the success message "Album added: …"` (`error`, `warning`, `info`) / `should not see` | A line of a message box of the page (`role="alert"`, `role="status"`, `.alert-*`) |
| `Then I should not see any error messages` | No message of that kind |
| `Then the "Title" field should block submission as required` | The browser refuses to send the form for an empty required field |
| `When the security token of the form expires` | The hidden token of the forms on the page gets a value the app never issued |
| `Then the form should be refused as a forged request` (`the login form`) | HTTP 400, 403 or 419, with an error about the form's origin or token |
| `When a page of another site sends the login form of "administrator" to "/login"` | A forged login form from another page |

### Lists in pages

| Step | What it does |
| --- | --- |
| `Then the list should show 5 rows` | The rows (with cells) of the table on screen |
| `Then the list should have 3 pages` / `Then I should be on page 2 of the list` | The pagination control under the table |
| `When I go to the next page of the list` (`previous`) / `When I go to page 3 of the list` | Its links |
| `Then the list should have a row with "Tide and Time"` / `should not have` | The list's pages read from the first one; the browser stays on the row's page |
| `When I click "Edit" for the "Born To Die" row of the list` | A link or button of the row, on whichever page holds it |
| `Then I should be asked to confirm the deletion of "Born To Die"` | "Are you sure …" naming the item, with a "Yes" and a "No" button |
| `When I confirm the deletion` / `When I cancel the deletion` | "Yes" (or "Delete") / "No" (or "Cancel") |
| `Given the list at "/album" has no row with "Webship test album"` | Deletes any such row through its "Delete" link and the confirmation: for the start of a scenario that adds one |

The text, the clicks and the plain filling of fields are webship-js's own steps (`I go to`, `I fill in`, `I click the "…"
button`, `I should see`, `the response status code should be`).

## Rules of a suite

- **Accounts are configuration.** The build makes them; a scenario never creates or deletes one.
- **What a scenario adds, it deletes**, and an item an earlier run left behind is deleted first (`the list at "…" has no
  row with "…"`): name what a scenario adds "Webship test …".
- **The test data is read, never changed**: a scenario that edits or deletes an album adds one of its own first.
- **The app runs out of development mode**, as a live app does; the development lane (`@development`) runs with the app
  in development mode, apart from the default run.

## What the app does that a suite meets

- webship-js's `I press "Log in"` takes the first link or button with that text, and the layout of the test app has a
  "Log in" link in its navigation: press the form's button with `I click the "Log in" button`.
- A refused login answers HTTP 401, a refused form 422, a forged form 400, a refusal of the authorization middleware 403
  with an empty page, and an error 500: the browser logs "Failed to load resource" for each, which `cucumber.js` leaves
  out. The scenarios that open such pages carry `@js-off`.
- A page that needs a session sends a visitor to `/login` (HTTP 302). After a login the app goes to the account page.
- The tokens of the forms are single-use: a form sent again needs the new token of the page the app answered with.
- The 500 error page keeps the title of the page that failed before "500 Internal Server Error".
- The list holds five albums to a page, ordered by artist: an album a scenario adds may land on any page.

## Users and roles

The accounts this suite signs in as, each with a role of the app's role-based authorization (the build makes them in
the users table the login form reads).

| User | Role | What they can do |
| --- | --- | --- |
| `administrator` | `administrator` | Read the list, add, edit and delete albums |
| `editor` | `editor` | Read the list, add and edit albums |
| `viewer` | `viewer` | Read the list and the account page |

## The test app

The build script [`.github/scripts/build-ddev-site.sh`](.github/scripts/build-ddev-site.sh) makes the app in a DDEV
project of type `php` (the framework has no DDEV type of its own), PHP 8.4, MariaDB, each container capped at 1 GB:

1. `composer create-project mezzio/mezzio-skeleton:3.19.0` (the installer's defaults: the service manager and the
   FastRoute router), with the laminas-view templates its installer offers (layout, home page, error pages);
2. the framework's own packages: the laminas-view renderer, the PHP session, flash messages, CSRF guard, session
   authentication with the PDO user repository, role-based authorization, and the form, i18n, database and paginator
   components;
3. the test app of [`site/`](site): the routes, the login, logout and account pages, the album pages, one fixture page
   that fails (`/webship-test/error`, for the 500 and debug pages), the users and album tables;
4. the accounts, through `bin/webship-test-users.php` (the password goes in a file only its owner reads);
5. production mode (`composer development-disable`, the merged config cached).

The test app ships in the npm package too (`site/`): the Webship Workspace's builder takes it from there.

Settings: `PROJECT_NAME`, `SITE_DIR`, `PHP_VERSION`, `SKELETON_VERSION`, `ACCOUNT_PASSWORD`, `ENVIRONMENT`
(`development` for the debug page), `MEMORY_LIMIT`; `ACCOUNTS_ONLY=1` makes the accounts again, `COUNTS_ONLY=1` prints
what the app holds.

## Test users

| Handle | Role | Used for |
| --- | --- | --- |
| `administrator` | `administrator` | the albums: add, edit, delete, and the access tables |
| `editor` | `editor` | the login form, the refused forged form, an account that may not delete |
| `viewer` | `viewer` | the session, the list's pages, an account that may not add |

## Not covered

- The MVC application (`laminas-mvc`, now in security-only maintenance) and its skeleton: only the middleware framework.
- The other template engines (Plates, Twig) and routers (laminas-router): the steps read the rendered pages, so they
  should hold, but CI proves the laminas-view and FastRoute app only.
- HTTP basic and OAuth2 authentication, the API problem details and the HAL responses of an API app.

## Licence

MIT, see [LICENSE](LICENSE).

---

Logo: "Mezzio by Laminas", from [getlaminas.org](https://github.com/laminas/getlaminas.org) (`public/images/mezzio-logo.svg`, BSD-3-Clause, © Laminas Project a Series of LF Projects, LLC).
