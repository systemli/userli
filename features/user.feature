Feature: User

  Background:
    Given the database is clean
    And the following Domain exists:
      | name        | invitation_enabled | invitation_limit |
      | example.org | 1                  | 3                |
      | example.com |                    |                  |
    And the following User exists:
      | email               | password | roles           |
      | admin@example.org   | asdasd   | ROLE_ADMIN      |
      | user@example.org    | asdasd   | ROLE_USER       |
      | support@example.org | asdasd   | ROLE_MULTIPLIER |
      | spam@example.org    | asdasd   | ROLE_SPAM       |
    And the following Alias exists:
      | user_id | source                     | destination       | deleted | random |
      | 2       | alias1@example.org         | user@example.org  | 0       | 0      |
      | 2       | alias2@example.org         | user@example.org  | 1       | 0      |
      | 1       | alias3@example.org         | admin@example.org | 0       | 0      |
      | 2       | random_alias_4@example.org | user@example.org  | 0       | 1      |

  @password-change
  Scenario: Change password
    When I am authenticated as "user@example.org"
    And I am on "/account/password"
    And I fill in the following:
      | password_password           | asdasd       |
      | password_newPassword_first  | P4ssW0rd!!!1 |
      | password_newPassword_second | P4ssW0rd!!!1 |
    And I press "Submit"

    Then I should be on "/account/settings"
    And I should see text matching "Your new password is now active!"
    And the response status code should not be 403

  @password-change
  Scenario: Change password ends webmail sessions but keeps app passwords
    Given the following AppPassword exists:
      | email            | name             | password       | userPassword | expiresAt |
      | user@example.org | Thunderbird      | app-password-1 | asdasd       |           |
      | user@example.org | Webmail 1a2b3c4d | app-password-2 | asdasd       | +1 hour   |
    When I am authenticated as "user@example.org"
    And I am on "/account/password"
    And I fill in the following:
      | password_password           | asdasd       |
      | password_newPassword_first  | P4ssW0rd!!!1 |
      | password_newPassword_second | P4ssW0rd!!!1 |
    And I press "Submit"

    Then I should see text matching "Your new password is now active!"
    And the user "user@example.org" should have 1 app passwords

  @create-random-alias
  Scenario: Create random alias
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I press "Generate random alias"

    Then I should be on "/account/alias"
    And I should see text matching "Your new alias address was created."
    And the response status code should be 200

  @fail-to-create-random-alias-without-csrf-token
  Scenario: Fail to create random alias without CSRF token
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I have the request params for "create_alias":
      | note | no-token |
    And I request "POST /account/alias/create"

    Then I should be on "/account/alias"
    And I should not see "Your new alias address was created."
    And I should see "The CSRF token is invalid. Please try to resubmit the form."

  @fail-to-create-random-alias-with-long-note
  Scenario: Fail to create random alias with a note longer than 40 characters
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I set the placeholder "__token__" from field "create_alias__token"
    And I have the request params for "create_alias":
      | note   | 12345678901234567890123456789012345678901 |
      | _token | __token__                                 |
    And I request "POST /account/alias/create"

    Then I should be on "/account/alias"
    And I should not see "Your new alias address was created."
    And I should see "This value is too long. It should have 40 characters or less."

  @create-custom-alias
  Scenario: Create custom alias
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I fill in the following:
      | create_custom_alias_alias | test_alias |
    And I press "Add"

    Then I should be on "/account/alias"
    And I should see text matching "Your new alias address was created."
    And the response status code should be 200

  @fail-to-create-existing-custom-alias
  Scenario: Fail to create existing custom alias
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I fill in the following:
      | create_custom_alias_alias | alias1 |
    And I press "Add"

    Then I should be on "/account/alias"
    And I should see "The email address is already taken."
    And the response status code should be 200

  @fail-to-create-deleted-custom-alias
  Scenario: Fail to create deleted custom alias
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I fill in the following:
      | create_custom_alias_alias | alias2 |
    And I press "Add"

    Then I should be on "/account/alias"
    And I should see "The email address is already taken."
    And the response status code should be 200

  @fail-to-create-custom-alias-with-domain
  Scenario: Fail to create custom alias with a domain in the local part
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I fill in the following:
      | create_custom_alias_alias | user2@example.org |
    And I press "Add"

    Then I should be on "/account/alias"
    And I should see "The username contains unexpected characters."
    And the response status code should be 200

  @fail-to-create-custom-alias-with-foreign-domain
  Scenario: Fail to create custom alias with a client-supplied domain
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I set the placeholder "__token__" from field "create_custom_alias__token"
    And I have the request params for "create_custom_alias":
      | alias  | user2       |
      | domain | example.com |
      | _token | __token__   |
    And I request "POST /account/alias/create"

    Then I should be on "/account/alias"
    And I should see "This form should not contain extra fields."
    And I should not see "user2@example.org"

  @fail-to-create-empty-custom-alias
  Scenario: Fail to create empty custom alias
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    And I fill in the following:
      | create_custom_alias_alias | |
    And I press "Add"

    Then I should be on "/account/alias"
    And I should see "This value should not be blank."
    And the response status code should be 200

  @delete-alias
  Scenario: User tries to delete a custom alias via POST
    When I am authenticated as "user@example.org"
    And I request "POST /account/alias/delete/1"

    Then the response status code should be 403

  @javascript @delete-alias
  Scenario: Delete random alias via modal
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"

    Then I should see text matching "Delete"

    When I press the "Delete alias random_alias_4@example.org" button
    And I wait for the modal to appear
    And I click "Delete alias address" in the modal
    And I wait for text "Your alias address was deleted." to appear

    Then I should see text matching "Your alias address was deleted."

  @delete-alias
  Scenario: User tries to access a deleted alias via POST
    When I am authenticated as "user@example.org"
    And I request "POST /account/alias/delete/2"
    Then the response status code should be 404

  @delete-alias
  Scenario: User tries to access a alias that does not belong to them via POST
    When I am authenticated as "user@example.org"
    And I request "POST /account/alias/delete/3"
    Then the response status code should be 403

  @delete-alias
  Scenario: Nonexistent alias via POST
    When I am authenticated as "user@example.org"
    And I request "POST /account/alias/delete/200"
    Then the response status code should be 404

  @javascript @delete-user
  Scenario: Delete Account via modal
    When I am authenticated as "user@example.org"
    And I am on "/account/settings"

    When I press "delete-account-button"
    And I wait for the modal to appear
    And I fill in "password_confirmation[password]" with "asdasd" in the modal
    And I click "Delete account" in the modal
    And I wait for text "Sign in" to appear

    Then I should be on "/"

  @delete-user-cross-domain-aliases
  Scenario: Deleting a user also deletes their cross-domain aliases
    Given the following Alias exists:
      | user_id | source                  | destination      | deleted | random |
      | 2       | crossdomain@example.com | user@example.org | 0       | 0      |
    When the user "user@example.org" is deleted
    Then the alias "crossdomain@example.com" should be deleted

  @create-voucher
  Scenario: Create voucher as Admin
    When I am authenticated as "admin@example.org"
    And I am on "/account/voucher"
    And I press "Create invite code"

    Then I should be on "/account/voucher"
    And I should see text matching "New invite code created."
    And the response status code should be 200

  @create-voucher
  Scenario: Create voucher as Support
    When I am authenticated as "support@example.org"
    And I am on "/account/voucher"
    And I press "Create invite code"

    Then I should be on "/account/voucher"
    And I should see text matching "New invite code created."
    And the response status code should be 200

  Scenario: Voucher button as Support
    When I am authenticated as "support@example.org"
    And I am on "/account/voucher"

    Then I should see text matching "Create invite code"

  Scenario: Voucher button as User
    When I am authenticated as "user@example.org"
    And I am on "/account/voucher"

    Then I should not see text matching "Create invite code"

  @generate-recovery-token
  Scenario: Create a new recovery token
    When I am authenticated as "user@example.org"
    And I am on "/account/recovery-token"
    And I fill in the following:
      | password_confirmation_password | asdasd |
    And I press "Create new recovery token"

    Then I should be on "/account/recovery-token/confirm"
    And I should see text matching "Please copy and securely store this recovery token"
    And I should see a "button[data-action='download#save']" element
    And the last sent mail body should contain "A new recovery token was created for your account."
    And I check "recovery_token_confirm_confirm"
    And I press "Continue"

    Then I should be on "/account"

    When I am on "/account/recovery-token/confirm"

    Then I should be on "/account/recovery-token"
    And I should not see text matching "Please copy and securely store this recovery token"

  @twofactor-auth
  Scenario: Enable two-factor authentication #1 and enter wrong password
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor/totp"
    And I fill in the following:
      | password_confirmation_password | wrong-password |
    And I press "Set up"

    Then I should be on "/account/twofactor/totp"
    And I should see text matching "Wrong password"

  @twofactor-auth
  Scenario: Enable two-factor authentication
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor"
    And I should see "Two-factor authentication is not active"
    And I follow "Set up"
    Then I should be on "/account/twofactor/totp"
    And I fill in the following:
      | password_confirmation_password | asdasd |
    And I press "Set up"

    Then I should be on "/account/twofactor/confirm"
    And I should see text matching "Scan the image below with your two-factor app."

    And I fill in the following:
      | twofactor_confirm_code | invalid-secret |
    And I press "Verify"

    Then I should be on "/account/twofactor/confirm"
    And I should see text matching "The verification code is not valid."
    And I set the placeholder "totpCode" from html element "#totp-secret code"
    And I generate a TOTP code from "totpCode" and fill to field "twofactor_confirm_code"
    And I press "Verify"

    Then I should be on "/account/twofactor/backup-codes/new"
    And I should see text matching "Backup codes"
    And I check "twofactor_backup_confirm_confirm"
    And I press "Verify"

    Then I should be on "/account/twofactor"
    And I should see "Two-factor authentication is active"
    And I should see "6 codes left"

  @twofactor-auth
  Scenario: Enable two-factor authentication app with a security key keeps backup codes
    Given the User "user@example.org" has the security key "YubiKey"
    And the User "user@example.org" has TOTP backup codes "111111,222222"
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor/totp"
    And I fill in the following:
      | password_confirmation_password | asdasd |
    And I press "Set up"
    Then I should be on "/account/twofactor/confirm"
    And I set the placeholder "totpCode" from html element "#totp-secret code"
    And I generate a TOTP code from "totpCode" and fill to field "twofactor_confirm_code"
    And I press "Verify"
    Then I should be on "/account/twofactor"
    And I should see "2 codes left"
    And I should see "The authenticator app was set up."

  @twofactor-auth
  Scenario: Two-factor overview shows security keys
    Given the User "user@example.org" has the security key "YubiKey"
    And the User "user@example.org" has TOTP backup codes "111111,222222"
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor"
    Then I should see "Two-factor authentication is active"
    And I should see "One security key"
    And I should not see "YubiKey"
    And I should see "2 codes left"
    When I follow "Manage"
    Then I should be on "/account/webauthn"
    When I follow "Back to two-factor authentication"
    Then I should be on "/account/twofactor"

  @twofactor-auth
  Scenario: Backup codes are not shown again
    Given the User "user@example.org" has the security key "YubiKey"
    And the User "user@example.org" has TOTP backup codes "111111,222222"
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor/backup-codes/new"
    Then I should be on "/account/twofactor"
    And I should not see "111111"

  @twofactor-auth
  Scenario: Regenerate backup codes
    Given the User "user@example.org" has the security key "YubiKey"
    And the User "user@example.org" has TOTP backup codes "111111,222222"
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor"
    And I fill in "password_confirmation[password]" with "wrong-password"
    And I press "Generate"
    Then I should be on "/account/twofactor"
    And I should see "The password you entered is incorrect."
    And I should see "2 codes left"
    When I fill in "password_confirmation[password]" with "asdasd"
    And I press "Generate"
    Then I should be on "/account/twofactor/backup-codes/new"
    And I should not see "111111"
    When I check "twofactor_backup_confirm_confirm"
    And I press "Verify"
    Then I should be on "/account/twofactor"
    And I should see "6 codes left"

  @twofactor-auth
  Scenario: Backup codes cannot be regenerated without a second factor
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor"
    Then I should see "Created when you set up your first second factor."
    And I should not see "Regenerate"

  @twofactor-auth
  Scenario: Two-factor page links to app passwords when they are required
    Given the setting "twofactor_app_passwords_required" is "1"
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor"
    Then I should see text matching "only work with app passwords"
    When I follow "Create app passwords"
    Then I should be on "/account/app-passwords"

  @twofactor-auth
  Scenario: Two-factor page recommends app passwords when they are not required
    Given the setting "twofactor_app_passwords_required" is "0"
    When I am authenticated as "user@example.org"
    And I am on "/account/twofactor"
    Then I should not see text matching "only work with app passwords"
    And I should see text matching "Tip: Use app passwords in email programs."
    When I follow "Create app passwords"
    Then I should be on "/account/app-passwords"

  @password-compromised
  Scenario: User sees password compromised message
    Given the following UserNotification exists:
      | email            | type                 |
      | user@example.org | password_compromised |

    When I am authenticated as "user@example.org"
    And I am on "/account"

    Then I should see text matching "Your password has been found in a database of known compromised passwords."

  @password-compromised
  Scenario: User Notification is removed after password change
    Given the following UserNotification exists:
      | email            | type                 |
      | user@example.org | password_compromised |

    When I am authenticated as "user@example.org"
    And I am on "/account/password"
    And I fill in the following:
      | password_password           | asdasd       |
      | password_newPassword_first  | P4ssW0rd!!!1 |
      | password_newPassword_second | P4ssW0rd!!!1 |
    And I press "Submit"

    Then the user "user@example.org" should not have a "password_compromised" notification

  @account-access
  Scenario: Unauthenticated user is redirected to login
    When I am on "/account"
    Then I should be on "/login"

  @account-access
  Scenario: Authenticated user can access account page
    When I am authenticated as "user@example.org"
    And I am on "/account"
    Then the response status code should be 200
    And I should see "Manage your email account"

  @account-access
  Scenario: Spammer sees restricted message on account page
    When I am authenticated as "spam@example.org"
    And I am on "/account"
    Then the response status code should be 200
    And I should see "Account restricted"

  @account-access
  Scenario: Spammer sees the support address on account page
    Given the following Setting exists:
      | name            | value               |
      | support_address | support@example.org |
    When I am authenticated as "spam@example.org"
    And I am on "/account"
    Then the response status code should be 200
    And I should see "To do so, send an email to:"
    And I should see "support@example.org"

  @account-settings-access
  Scenario: Unauthenticated user is redirected to login from account settings
    When I am on "/account/settings"
    Then I should be on "/login"

  @account-settings-access
  Scenario: Authenticated user can access account settings page
    When I am authenticated as "user@example.org"
    And I am on "/account/settings"
    Then the response status code should be 200
    And I should see "Account settings"

  @alias-access
  Scenario: Unauthenticated user is redirected to login from alias page
    When I am on "/account/alias"
    Then I should be on "/login"

  @alias-access
  Scenario: Authenticated user can access alias page
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    Then the response status code should be 200
    And I should see "Custom aliases"

  @alias-access
  Scenario: Spammer does not see the alias link in the navigation
    When I am authenticated as "spam@example.org"
    And I am on "/account/settings"
    Then the response status code should be 200
    And I should not see "Aliases"
    And I should not see "OpenPGP"

  @alias-access
  Scenario: Spammer cannot access alias page
    When I am authenticated as "spam@example.org"
    And I am on "/account/alias"
    Then the response status code should be 403

  @alias-cross-domain
  Scenario: User can see cross-domain aliases on alias page
    Given the following Alias exists:
      | user_id | source                      | destination      | deleted | random |
      | 2       | crossdomain@example.com     | user@example.org | 0       | 0      |
    When I am authenticated as "user@example.org"
    And I am on "/account/alias"
    Then the response status code should be 200
    And I should see "crossdomain@example.com"

  @voucher-access
  Scenario: Unauthenticated user is redirected to login from voucher page
    When I am on "/account/voucher"
    Then I should be on "/login"

  @voucher-access
  Scenario: Authenticated user can access voucher page
    When I am authenticated as "user@example.org"
    And I am on "/account/voucher"
    Then the response status code should be 200

  @voucher-access
  Scenario: Spammer cannot access voucher page
    When I am authenticated as "spam@example.org"
    And I am on "/account/voucher"
    Then the response status code should be 403
