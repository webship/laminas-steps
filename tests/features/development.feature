@development
Feature: The debug page of development mode
  An app in development mode answers an error with the debug page: the exception, its message and the stack frames.
  This lane runs only with the app in development mode (composer development-enable); the default run leaves it out.

  @js-off
  Scenario: An error shows the debug page in development mode
    Given I am an anonymous user
    When I go to "/webship-test/error"
    Then the response status code should be 500
    And the page should show debug information
    And the debug page should name the exception "RuntimeException"
    And the debug page should name the exception "fails on purpose"
