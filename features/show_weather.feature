Feature: Show the weather
  In order to know what to wear and when to ride
  As the owner
  I want to see the weather now and what is ahead at my places

  Rules:
    - The places come in the owner's order, each with its last forecast.
    - Hours and days that are over at the place are left out. The hour it is stays.
    - A place can be asked for by its name, however it is capitalized.

  Scenario: What is over is left out
    Given it is "2026-12-16 08:00" in UTC
    And the source forecasts 24 hours from "2026-12-16 08:00" and 3 days from "2026-12-16"
    And the owner follows "Riverton"
    When 150 minutes pass
    And the owner looks at the weather
    Then "Riverton" has 22 hours ahead, the first at "2026-12-16 10:00"
    And "Riverton" has 3 days ahead, the first "2026-12-16"

  Scenario: A day ends when it ends at the place
    Given it is "2026-12-16 08:00" in UTC
    And the source forecasts 24 hours from "2026-12-16 08:00" and 3 days from "2026-12-16"
    And the owner follows "Eastport" in the time zone "Asia/Tokyo"
    When 480 minutes pass
    And the owner looks at the weather
    Then "Eastport" has 2 days ahead, the first "2026-12-17"

  Scenario: One place by its name
    Given the owner follows "Riverton"
    And the owner follows "Lakeside"
    When the owner looks at the weather in "lakeside"
    Then the places are "Lakeside"

  Scenario: A place that is not followed
    Given the owner follows "Riverton"
    When the owner looks at the weather in "Nowhere"
    Then there is no place
