@albums
Feature: A list in pages and its forms
  The album pages of the test app follow the tutorial of the framework: a list five albums to a page, a form to add or
  edit an album with the errors of its fields, a flash message after a save, and a deletion that asks first. What a
  scenario adds, it deletes; an album an earlier run left behind is deleted first.

  Background:
    Given I am a logged in user with the "administrator" user

  Scenario: The list is in pages
    When I go to "/album"
    Then I should see "My albums"
    And the list should have 3 pages
    And I should be on page 1 of the list
    And the list should show 5 rows
    When I go to the next page of the list
    Then I should be on page 2 of the list
    When I go to page 3 of the list
    Then the list should show 2 rows
    When I go to the previous page of the list
    Then I should be on page 2 of the list
    And the list should have a row with "Tide and Time"
    And the list should not have a row with "No such album of the list"

  @js-off
  Scenario: The form refuses empty fields with the errors of each field
    When I go to "/album/add"
    And I press "Add"
    Then the "Title" field should show the error "Value is required and can't be empty"
    And the "Artist" field should show the error "Value is required and can't be empty"
    And the response status code should be 422
    When I fill in "Title" with "Webship test album"
    And I press "Add"
    Then the "Title" field should not show an error
    And the "Artist" field should show the error "Value is required and can't be empty"

  Scenario: An album is added, edited and deleted after a confirmation
    Given the list at "/album" has no row with "Webship test album"
    When I go to "/album"
    And I click "Add new album"
    And I fill in "Title" with "Webship test album"
    And I fill in "Artist" with "Webship test artist"
    And I press "Add"
    Then I should see the success message "Album added: Webship test album"
    And the list should have a row with "Webship test album"
    When I click "Edit" for the "Webship test album" row of the list
    And I fill in "Title" with "Webship test album (edited)"
    And I press "Edit"
    Then I should see the success message "Album saved: Webship test album (edited)"
    And the list should have a row with "Webship test album (edited)"
    When I click "Delete" for the "Webship test album (edited)" row of the list
    Then I should be asked to confirm the deletion of "Webship test album (edited)"
    When I cancel the deletion
    Then the list should have a row with "Webship test album (edited)"
    When I click "Delete" for the "Webship test album (edited)" row of the list
    And I confirm the deletion
    Then I should see the success message "Album deleted: Webship test album (edited)"
    And the list should not have a row with "Webship test album"
