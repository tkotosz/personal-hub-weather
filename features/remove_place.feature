Feature: Remove a place
  In order to see only the places that matter to me
  As the owner
  I want to stop following a place

  Rules:
    - A removed place is gone with its forecast, and can be added again.

  Scenario: It is gone
    Given the owner follows "Riverton"
    And the owner follows "Lakeside"
    When the owner removes "Riverton"
    Then the owner follows only "Lakeside"

  Scenario: Removed twice
    Given the owner follows "Riverton"
    And the owner removes "Riverton"
    When the owner removes the same place again
    Then there is no such place
