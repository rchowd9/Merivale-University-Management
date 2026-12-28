# Login test cases

Run these checks in a non-production environment using test accounts. Replace the
example addresses and password placeholders with values for your test setup; do
not use or record real users' passwords.

| ID | Scenario | Email input | Password input | Expected result |
| --- | --- | --- | --- | --- |
| LOGIN-01 | Valid credentials | A test account's university email | Its correct password | Sign-in succeeds and redirects to the home page for that account's role. |
| LOGIN-02 | Both fields empty | *(empty)* | *(empty)* | The browser prevents submission because both fields are required. |
| LOGIN-03 | Email empty | *(empty)* | Any test value | The browser prevents submission because the email is required. |
| LOGIN-04 | Password empty | A test account's university email | *(empty)* | The browser prevents submission because the password is required. |
| LOGIN-05 | Invalid email format | `not-an-email` | Any test value | The browser rejects the email format and prevents submission. |
| LOGIN-06 | Unknown email | `nobody@example.invalid` | Any test value | Sign-in fails and displays the generic “Invalid email or password.” message. |
| LOGIN-07 | Incorrect password | A test account's university email | An incorrect password | Sign-in fails and displays the same generic “Invalid email or password.” message. |
| LOGIN-08 | Email with surrounding spaces | A test account's email with spaces before and after it | Its correct password | Sign-in succeeds; surrounding email whitespace is trimmed. |
| LOGIN-09 | Password with extra whitespace | A test account's university email | Its correct password with an added space | Sign-in fails; password whitespace is not trimmed. |
| LOGIN-10 | Wrong selected portal | A test account's university email | Its correct password, with a different portal selected | Sign-in fails with the selected-portal error; the user is not signed in. |

For LOGIN-10, use a test account whose role differs from the selected portal.
For failure cases, confirm the user remains on the login page and no authenticated
session is created.
