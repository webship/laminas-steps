@session
Feature: The session
  As a person with an account, I log in with my user name and my password, the app knows who I am on every page, and I
  log out again. A wrong password is refused, and a page that needs a session sends a visitor to the login form.

  Scenario: A visitor is not logged in and sees the login form
    Given I am an anonymous user
    When I go to "/login"
    Then I should see the login form
    And I should not be logged in

  Scenario: A page that needs a session sends a visitor to the login form
    Given I am an anonymous user
    When I go to "/album"
    Then I should see the login form

  @js-off
  Scenario: A wrong password is refused and the user name is kept
    When I log in with the username "viewer" and the password "wrong-password"
    Then I should see the error message "Invalid credentials; please try again"
    And the "Username" field should hold the username of "viewer"
    And the response status code should be 401
    And I should not be logged in

  @js-off
  Scenario: An unknown account is refused the same way
    When I log in with the username "no-such-account" and the password "Nothing-at-all-1!"
    Then I should see the error message "Invalid credentials; please try again"
    And I should not be logged in

  Scenario: An account logs in with the login form and the app knows who it is
    When I log in as "editor" with the login form
    Then I should be logged in
    And I should be logged in as "editor"
    And I should see "editor@example.com"

  Scenario: Logging in with the fields filled from the users registry
    Given I am an anonymous user
    When I go to "/login"
    And I fill in "Username" with the username of "viewer"
    And I fill in "Password" with the password of "viewer"
    And I click the "Log in" button
    Then I should be logged in as "viewer"

  Scenario: Logging out ends the session
    Given I am a logged in user with the "viewer" user
    When I log out
    Then I should see the success message "You have been logged out."
    And I should not be logged in

  Scenario: A session that ends asks for a login again
    Given I am a logged in user with the "viewer" user
    When my session expires
    And I go to "/album"
    Then I should see the login form
