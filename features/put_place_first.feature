Feature: Put a place first
  In order to see the place where I am without choosing it
  As the owner
  I want to say which place comes first

  Rules:
    - The others keep their order behind it.

  Scenario: The last one becomes the first
    Given the owner follows "Riverton"
    And the owner follows "Lakeside"
    And the owner follows "Eastport"
    When the owner puts "Eastport" first
    And the owner looks at the weather
    Then the places are "Eastport, Riverton, Lakeside"
