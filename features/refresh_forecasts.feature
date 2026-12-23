Feature: Refresh the forecasts
  In order to trust what I see
  As the owner
  I want the forecasts to stay fresh by themselves

  Rules:
    - A place is asked for again an hour after its last forecast, and a quarter of an hour after a failure.
    - When the source gives nothing, the last forecast stays and is marked as an older one.

  Background:
    Given it is "2026-12-16 08:00" in UTC
    And the source forecasts 24 hours from "2026-12-16 08:00" and 7 days from "2026-12-16"
    And the owner follows "Riverton"

  Scenario: Not before an hour
    When 59 minutes pass
    And the hub refreshes the forecasts
    Then the source was not asked again

  Scenario: After an hour
    When 60 minutes pass
    And the hub refreshes the forecasts
    Then the source was asked again
    And the forecast of "Riverton" is from "2026-12-16 09:00"

  Scenario: The last forecast stays
    Given the source stops answering
    When 60 minutes pass
    And the hub refreshes the forecasts
    Then the forecast of "Riverton" is from "2026-12-16 08:00"
    And the forecast of "Riverton" is marked as an older one

  Scenario: Asked again sooner after a failure
    Given the source stops answering
    And 60 minutes pass
    And the hub refreshes the forecasts
    When the source answers again
    And 15 minutes pass
    And the hub refreshes the forecasts
    Then the forecast of "Riverton" is from "2026-12-16 09:15"
    And the forecast of "Riverton" is not marked as an older one
