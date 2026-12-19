@framework-pages
Feature: The pages of the framework
  A new app made from the skeleton answers its home address with the welcome page and its ping address with JSON. An
  address it does not know answers the 404 error page, and an error answers the 500 error page, without any debug
  information while the app is out of development mode.

  Scenario: The home address shows the welcome page
    Given I am an anonymous user
    When I go to the homepage
    Then I should see the welcome page
    And the response status code should be 200

  Scenario: The ping address answers JSON
    Then the address "/api/ping" should answer JSON with the key "ack"

  @js-off
  Scenario: An unknown address shows the 404 error page
    Given I am an anonymous user
    When I go to "/no-such-page-of-the-app"
    Then I should see the 404 error page
    And I should see "This is awkward."
    And I should not see the welcome page

  @js-off
  Scenario: An error shows the 500 error page without debug information
    Given I am an anonymous user
    When I go to "/webship-test/error"
    Then I should see the 500 error page
    And the page should not show debug information
    And I should not see "fails on purpose"
