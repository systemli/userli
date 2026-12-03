Feature: Admin (Security Keys)

  Background:
    Given the database is clean
    And the following Domain exists:
      | name        |
      | example.org |
    And the following User exists:
      | email             | password | roles      |
      | louis@example.org | asdasd   | ROLE_ADMIN |
      | user@example.org  | asdasd   | ROLE_USER  |

  @security-keys
  Scenario: Normal user cannot access security keys page
    Given I am authenticated as "user@example.org"
    When I am on "/admin/security-keys/"

    Then I should see "Access Denied"
    And the response status code should be 403

  @security-keys
  Scenario: Admin sees empty state without security keys
    Given I am authenticated as "louis@example.org"
    When I am on "/admin/security-keys/"

    Then the response status code should be 200
    And I should see "No security keys"

  @security-keys
  Scenario: Admin can list security keys
    Given the User "louis@example.org" has the security key "YubiKey"
    And the User "user@example.org" has the security key "Nitrokey"
    And I am authenticated as "louis@example.org"
    When I am on "/admin/security-keys/"

    Then the response status code should be 200
    And I should see "YubiKey"
    And I should see "Nitrokey"
    And I should see "Last Used"
    And I should see "Never"

  @security-keys
  Scenario: Admin can search security keys
    Given the User "louis@example.org" has the security key "YubiKey"
    And the User "user@example.org" has the security key "Nitrokey"
    And I am authenticated as "louis@example.org"
    When I am on "/admin/security-keys/?search=user@"

    Then the response status code should be 200
    And I should see "Nitrokey"
    And I should not see "YubiKey"

  @security-keys
  Scenario: Admin user page links to the user's security keys
    Given the User "user@example.org" has the security key "Nitrokey"
    And I am authenticated as "louis@example.org"
    And I set the placeholder "__user_id__" with property "id" for "user@example.org"
    When I am on "/admin/users/__user_id__"
    And I follow "Security Keys"

    Then the response status code should be 200
    And I should see "Nitrokey"

  @security-keys
  Scenario: Domain admin can access security keys page scoped to their domain
    Given the following Domain exists:
      | name        |
      | example.com |
    And the following User exists:
      | email              | password | roles             |
      | domain@example.com | asdasd   | ROLE_DOMAIN_ADMIN |
    And the User "user@example.org" has the security key "Nitrokey"
    And the User "domain@example.com" has the security key "YubiKey"
    And I am authenticated as "domain@example.com"
    When I am on "/admin/security-keys/"

    Then the response status code should be 200
    And I should see "YubiKey"
    And I should not see "Nitrokey"
