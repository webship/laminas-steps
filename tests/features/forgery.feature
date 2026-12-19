@forgery
Feature: Forms protected from forged requests
  Every form of the app carries a security token of the session. A form whose token is out of date, or a form another
  site sends, is refused and does nothing.

  @js-off
  Scenario: A form with an out-of-date token is refused and adds nothing
    Given I am a logged in user with the "editor" user
    When I go to "/album/add"
    And I fill in "Title" with "Webship test forged album"
    And I fill in "Artist" with "Webship test artist"
    And the security token of the form expires
    And I press "Add"
    Then the form should be refused as a forged request
    And I should see the error message "The form submitted did not originate from the expected site"
    When I go to "/album"
    Then the list should not have a row with "Webship test forged album"

  @js-off
  Scenario: A login form sent by another site is refused
    When a page of another site sends the login form of "administrator" to "/login"
    Then the login form should be refused as a forged request
    And I should not be logged in
