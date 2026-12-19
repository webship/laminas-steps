@must-fail
Feature: Assertions that must fail
  Each scenario asserts what the test app is not, at its last step. tests/check-must-fail.js runs them and checks that
  each one fails with the message of its description and a hint, so that a step that would pass anywhere is caught.
  They only read the app.

  Scenario: An account is not another
    Fails with: Expected "editor" (editor@example.com, editor) to be logged in, but /account names "viewer@example.com".
    Given I am a logged in user with the "viewer" user
    Then I should be logged in as "editor"

  Scenario: A signed-in account is logged in
    Fails with: Expected nobody to be logged in
    Given I am a logged in user with the "viewer" user
    Then I should not be logged in

  Scenario: A visitor is not logged in
    Fails with: Expected to be logged in, but /login shows the login form
    Given I am an anonymous user
    Then I should be logged in

  @js-off
  Scenario: A wrong password is not refused with another message
    Fails with: Expected the error message "Your account is locked"
    When I log in with the username "viewer" and the password "wrong-password"
    Then I should see the error message "Your account is locked"

  Scenario: The home page is not an error page
    Fails with: Expected the 404 error page, but the browser shows HTTP 200
    Given I am an anonymous user
    When I go to the homepage
    Then I should see the 404 error page

  @js-off
  Scenario: The error page is not the welcome page
    Fails with: Expected the welcome page at /no-such-page-of-the-app
    Given I am an anonymous user
    When I go to "/no-such-page-of-the-app"
    Then I should see the welcome page

  @js-off
  Scenario: The error page of a live app shows no debug information
    Fails with: Expected the page to show debug information, but it shows none
    Given I am an anonymous user
    When I go to "/webship-test/error"
    Then the page should show debug information

  @js-off
  Scenario: A live app shows no debug page
    Fails with: The page is not a debug page
    Given I am an anonymous user
    When I go to "/webship-test/error"
    Then the debug page should name the exception "RuntimeException"

  Scenario: The ping address has no such key
    Fails with: answered JSON without the key "status"
    Then the address "/api/ping" should answer JSON with the key "status"

  @js-off
  Scenario: A viewer may not add albums
    Fails with: Expected access to /album/add
    Given I am a logged in user with the "viewer" user
    Then I should have access to "/album/add"

  Scenario: An administrator may delete albums
    Fails with: Expected no access to /album/delete/1
    Given I am a logged in user with the "administrator" user
    Then I should not have access to "/album/delete/1"

  @js-off
  Scenario: The access table names the wrong access
    Fails with: The access to /album/add differs for 1 of 2 rows
    Then the access to "/album/add" should be:
      | account | access  |
      | viewer  | allowed |
      | editor  | allowed |

  Scenario: The list has its own number of pages
    Fails with: Expected the list to have 4 pages, but it has 3
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    Then the list should have 4 pages

  Scenario: The first page shows five rows
    Fails with: Expected the list to show 4 rows, but it shows 5
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    Then the list should show 4 rows

  Scenario: The list opens on its first page
    Fails with: Expected page 2 of the list, but the browser shows page 1 of 3
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    Then I should be on page 2 of the list

  Scenario: The first page has no previous page
    Fails with: The list has no link to the previous page
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    And I go to the previous page of the list

  Scenario: The list has no such row
    Fails with: No row of the list holds "No such album of the list"
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    Then the list should have a row with "No such album of the list"

  Scenario: The list has the row
    Fails with: Expected no row of the list to hold "Tide and Time"
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    Then the list should not have a row with "Tide and Time"

  Scenario: A row has no such control
    Fails with: The "Tide and Time" row of the list has no "Archive" link or button
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    And I click "Archive" for the "Tide and Time" row of the list

  Scenario: The list is not a confirmation
    Fails with: Expected the page to ask to confirm the deletion of "Tide and Time"
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    Then I should be asked to confirm the deletion of "Tide and Time"

  Scenario: An empty field is not refused with another error
    Fails with: Expected the "Title" field to show the error "The input is more than 100 characters long", but it shows "Value is required and can't be empty"
    Given I am a logged in user with the "editor" user
    When I go to "/album/add"
    And I press "Add"
    Then the "Title" field should show the error "The input is more than 100 characters long"

  Scenario: A refused field shows its error
    Fails with: Expected the "Artist" field to show no error, but it shows "Value is required and can't be empty"
    Given I am a logged in user with the "editor" user
    When I go to "/album/add"
    And I press "Add"
    Then the "Artist" field should not show an error

  Scenario: A form with a valid token is not refused as forged
    Fails with: Expected the form to be refused as a forged request, but the app answered HTTP 422
    Given I am a logged in user with the "editor" user
    When I go to "/album/add"
    And I press "Add"
    Then the form should be refused as a forged request

  Scenario: A page without a form has no token to expire
    Fails with: No form of the page carries a security token
    Given I am an anonymous user
    When I go to the homepage
    And the security token of the form expires

  Scenario: The list page shows no success message
    Fails with: Expected the success message "Album added: No such album"
    Given I am a logged in user with the "viewer" user
    When I go to "/album"
    Then I should see the success message "Album added: No such album"

  Scenario: An unknown account is not in the users registry
    Fails with: The user "nobody" is not in the users registry. Known users: administrator, editor, viewer.
    Given I am a logged in user with the "nobody" user
