Feature: registration

  Background:
    Given the database is clean
    And the following Domain exists:
      | name        | invitation_enabled | invitation_limit |
      | example.org | 1                  | 3                |
    And the following User exists:
      | email                  | password | roles           |
      | louis@example.org      | asdasd   | ROLE_ADMIN      |
      | suspicious@example.org | asdasd   | ROLE_SUSPICIOUS |
    And the following Voucher exists:
      | code   | user                   |
      | TEST00 | louis@example.org      |
      | ABCD00 | suspicious@example.org |
    And the following Alias exists:
      | source            | destination      |
      | alias@example.org | goto@example.org |
    And the following ReservedName exists:
      | name      |
      | webmaster |

  @registration
  Scenario: Register as new user
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | user1        |
      | registration[password][first]  | P4ssW0rt!!!1 |
      | registration[password][second] | P4ssW0rt!!!1 |
    And I press "Submit"

    Then I should be on "/register/recovery_token"
    And I should see text matching "Please copy and securely store this recovery token"

    When I reload the page
    Then I should be on "/register/recovery_token"
    And I should see text matching "Please copy and securely store this recovery token"

    When I am on "/logout"
    Then I should be on "/"

    When I am on "/login"
    And I fill in the following:
      | _username | user1@example.org |
      | _password | P4ssW0rt!!!1      |
    And I press "Sign in"

    Then I should be on "/account"
    And I should see text matching "Log out"

  @registration
  Scenario: Register with voucher from suspicious user
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "ABCD00"
    And I press "voucher_check[submit]"

    Then I should be on "/"
    And I should see "The invite code is invalid."

  @registration
  Scenario: Register with empty password
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | user1 |
      | registration[password][first]  |       |
      | registration[password][second] |       |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "This value should not be blank."

  @registration
  Scenario: Register with invalid voucher
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "INVALID"
    And I press "voucher_check[submit]"

    Then I should be on "/"
    And I should see "The invite code is invalid."

  @registration
  Scenario: Register with invalid e-mail domain
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | user@nonexistant.org |
      | registration[password][first]  | P4ssW0rt!!!1         |
      | registration[password][second] | P4ssW0rt!!!1         |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The e-mail is invalid."

  @registration
  Scenario: Register with invalid password
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | user1    |
      | registration[password][first]  | password |
      | registration[password][second] | password |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The password comply not with our security policy."

  @registration
  Scenario: Register with different passwords
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | user1        |
      | registration[password][first]  | P4ssW0rt!!!1 |
      | registration[password][second] | P4ssW0rt!!!2 |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "Password and confirmation does not match"

  @registration
  Scenario: Register with taken address
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | louis        |
      | registration[password][first]  | P4ssW0rt!!!1 |
      | registration[password][second] | P4ssW0rt!!!1 |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The e-mail address is already taken."

  @registration
  Scenario: Register with taken alias address
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | alias        |
      | registration[password][first]  | P4ssW0rt!!!1 |
      | registration[password][second] | P4ssW0rt!!!1 |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The e-mail address is already taken."

  @registration
  Scenario: Register with reserved address
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | webmaster    |
      | registration[password][first]  | P4ssW0rt!!!1 |
      | registration[password][second] | P4ssW0rt!!!1 |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The e-mail address is already taken."

  @registration
  Scenario: Register with reserved address (case insensitive)
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | Webmaster    |
      | registration[password][first]  | P4ssW0rt!!!1 |
      | registration[password][second] | P4ssW0rt!!!1 |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The e-mail address is already taken."

  @registration
  Scenario: Register with too short username
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | ab           |
      | registration[password][first]  | P4ssW0rt!!!1 |
      | registration[password][second] | P4ssW0rt!!!1 |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The username must contain at least 3 characters."

  @registration
  Scenario: Register with too long username
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | abcdefghijklmnopqrstuvwxyz0123456789 |
      | registration[password][first]  | P4ssW0rt!!!1                         |
      | registration[password][second] | P4ssW0rt!!!1                         |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The username must contain at most 32 characters."

  @registration
  Scenario: Register with a plus sign
    When I am on "/"
    And I fill in "voucher_check[voucher]" with "TEST00"
    And I press "voucher_check[submit]"
    Then I should be on "/register/TEST00"

    When I fill in the following:
      | registration[email]                 | user+test    |
      | registration[password][first]  | P4ssW0rt!!!1 |
      | registration[password][second] | P4ssW0rt!!!1 |
    And I press "Submit"

    Then I should be on "/register"
    And I should see "The username contains unexpected characters. Only valid: Letters and numbers, as well as -, _ and ."

  @registration
  Scenario: Welcome page is accessible
    When I am authenticated as "louis@example.org"
    And I am on "/register/welcome"

    Then I should see "Welcome to example.org!"
    And I should see "You have set up an account with us successfully. What are the next steps?"
    And I should see "Set up your email account"
    And I should see "Secure your account"
    And I should see "Publish your OpenPGP key"

  @registration
  Scenario: Welcome page redirects unauthenticated users to start page
    When I am on "/register/welcome"
    Then I should be on "/"

  @registration
  Scenario: GET /register redirects to start page
    When I am on "/register"
    Then I should be on "/"

  @registration
  Scenario: Invalid voucher in URL redirects to start page
    When I am on "/register/XXXXXX"
    Then I should be on "/"
