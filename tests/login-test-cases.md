# Login test cases

Run these checks in a non-production environment. The sample accounts below
are development-only; never use them in production or with real user data.

## Sample development accounts

These development-only accounts are inserted by `sampleData.sql`. Import it
after `schema.sql` into a fresh development database. The email domain is
reserved for examples and is not a real mail domain. Never use these accounts
in production.

| Role | Username | Email | Password |
| --- | --- | --- | --- |
| Student | `alex.nguyen` | `alex.nguyen@merivale.example` | `SampleStudent!2026A` |
| Student | `jordan.patel` | `jordan.patel@merivale.example` | `SampleStudent!2026B` |
| Student | `taylor.rivera` | `taylor.rivera@merivale.example` | `SampleStudent!2026C` |
| Faculty | `dispatcher_one` | `dispatcher_one@merivale.example` | `SampleFaculty!2026` |
| Admin (read-only) | `admin_one` | `admin_one@merivale.example` | `SampleAdmin!2026` |
| Statistics Staff | `statistics_one` | `statistics_one@merivale.example` | `SampleStats!2026` |

Use Alex Nguyen's account for the valid-credentials case. Use the other accounts
for failed-login cases so repeated incorrect-password attempts do not lock the
account used for the successful-login check. The login flow locks an account
after three unsuccessful password attempts.

| ID | Scenario | Email or username input | Password input | Expected result |
| --- | --- | --- | --- | --- |
| LOGIN-01 | Valid credentials | `alex.nguyen@merivale.example` | `SampleStudent!2026A` | Sign-in succeeds and redirects to the student home page. |
| LOGIN-11 | Valid unique username | `alex.nguyen` | `SampleStudent!2026A` | Sign-in succeeds using the unique email local-part. |
| LOGIN-02 | Both fields empty | *(empty)* | *(empty)* | The browser prevents submission because both fields are required. |
| LOGIN-03 | Identifier empty | *(empty)* | Any test value | The browser prevents submission because the email or username is required. |
| LOGIN-04 | Password empty | A test account's university email | *(empty)* | The browser prevents submission because the password is required. |
| LOGIN-05 | Unknown username | `nobody` | Any test value | Sign-in fails and displays the generic invalid-credentials message. |
| LOGIN-06 | Unknown email | `nobody@example.invalid` | Any test value | Sign-in fails and displays the generic invalid-credentials message. |
| LOGIN-07 | Incorrect password | A test account's university email | An incorrect password | Sign-in fails and displays the same generic invalid-credentials message. |
| LOGIN-08 | Email with surrounding spaces | A test account's email with spaces before and after it | Its correct password | Sign-in succeeds; surrounding email whitespace is trimmed. |
| LOGIN-09 | Password with extra whitespace | A test account's university email | Its correct password with an added space | Sign-in fails; password whitespace is not trimmed. |
| LOGIN-10 | Wrong selected portal | A test account's university email | Its correct password, with a different portal selected | Sign-in fails with the selected-portal error; the user is not signed in. |
| LOGIN-12 | Ambiguous username | A local-part shared by multiple test accounts | Any test value | Sign-in fails generically without incrementing either account's failure counter. |
| LOGIN-13 | Faculty login | `dispatcher_one` | `SampleFaculty!2026` | Sign-in succeeds and redirects to the faculty home page. |
| LOGIN-14 | Admin login | `admin_one` | `SampleAdmin!2026` | Sign-in succeeds with read-only Admin privileges. |
| LOGIN-15 | Statistics Staff login | `statistics_one` | `SampleStats!2026` | Sign-in succeeds and redirects to the statistics staff home page. |

For LOGIN-10, use a test account whose role differs from the selected portal.
For failure cases, confirm the user remains on the login page and no authenticated
session is created.
