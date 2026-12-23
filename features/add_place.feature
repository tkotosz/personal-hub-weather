Feature: Add a place
  In order to have the weather of the places that matter to me
  As the owner
  I want to follow the weather of one more place

  Rules:
    - A new place comes after the others and has its forecast at once.
    - When the source does not answer the place is followed all the same, and is asked for again later.
    - Only about where a place is gets kept: its coordinates are rounded to two decimals.
    - One place is followed once, and at most ten are.

  Scenario: It has its forecast at once
    Given the source forecasts 24 hours from "2026-12-16 08:00" and 7 days from "2026-12-16"
    When the owner adds "Riverton" at 10.12345, 20.98765
    Then "Riverton" is followed at 10.12, 20.99
    And "Riverton" has a forecast

  Scenario: The source does not answer
    Given the source does not answer
    When the owner adds "Riverton" at 10.1, 20.9
    Then "Riverton" is followed at 10.1, 20.9
    And "Riverton" has no forecast

  Scenario: Followed already
    Given the owner adds "Riverton" at 10.121, 20.991
    When the owner adds "Riverton again" at 10.119, 20.989
    Then it is refused as followed already
    And the owner follows only "Riverton"

  Scenario: Too many
    Given the owner follows 10 places
    When the owner adds "Riverton" at 10.1, 20.9
    Then it is refused as one too many

  Scenario Outline: Not a place
    When the owner adds "<name>" at <latitude>, <longitude>
    Then it is refused for its <what>

    Examples:
      | name     | latitude | longitude | what        |
      |          | 10.0     | 20.0      | name        |
      | Riverton | 90.1     | 20.0      | coordinates |
      | Riverton | 10.0     | -180.1    | coordinates |
