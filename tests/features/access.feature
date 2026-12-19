@access
Feature: Roles and permissions
  The album pages need a session; a viewer may read the list, an editor may also add and edit albums, an administrator
  may also delete them. The app refuses the rest with HTTP 403.

  @js-off
  Scenario: Who may open the list and its forms
    Then the access to "/album" should be:
      | account       | access  |
      | visitor       | login   |
      | viewer        | allowed |
      | editor        | allowed |
      | administrator | allowed |
    And the access to "/album/add" should be:
      | account       | access  |
      | visitor       | login   |
      | viewer        | denied  |
      | editor        | allowed |
      | administrator | allowed |
    And the access to "/album/delete/1" should be:
      | account       | access  |
      | visitor       | login   |
      | viewer        | denied  |
      | editor        | denied  |
      | administrator | allowed |

  @js-off
  Scenario: A viewer may read the list but not add to it
    Given I am a logged in user with the "viewer" user
    Then I should have access to "/album"
    And I should have access to "/account"
    But I should not have access to "/album/add"
    And the response status code should be 403
