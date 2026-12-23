Feature: Find a place
  In order to add a place without knowing its coordinates
  As the owner
  I want to look places up by their name

  Rules:
    - Text that can be no name finds nothing, and the source is not asked.

  Scenario: Found
    Given the source knows "Riverton" in "Westland"
    When the owner looks for "Riverton"
    Then "Riverton" in "Westland" is found

  Scenario: No name
    When the owner looks for " "
    Then nothing is found
    And the source was not asked

  Scenario: The source does not answer
    Given the source does not answer
    When the owner looks for "Riverton"
    Then the search failed
