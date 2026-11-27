# Source review — Group 17 revision

## Reviewed inputs

The newly supplied `student club management system(1).zip` contains 13 PHP files and two JSON files, and no SQL export. All 13 original PHP files pass PHP syntax lint, but functional and database problems remain. The 28-page original report describes a separate central login, lead and general-member logins, and seven main operational screens. The earlier consolidated ClubHub code was used as the baseline and revised against these files.

| Original file(s) | Replacement / fix |
| --- | --- |
| `Index.php`, `clubleads.php`, `general.php` | One database-backed account, hashed passwords, per-club authorization; no hardcoded credentials |
| `dashboard.php`, `menu.php` | Dynamic clubs and permission-based workspace |
| `db_connect.php` | Configurable PDO connection and complete schema; automatic CLI setup |
| `executive.php` | Club-scoped officers, validated dates, prepared statements; removed debug output |
| `clubregistration.php` | Persistent applicant status rather than hardcoded session records; keyed by applicant ID |
| `recruitment.php` | ID-based phone records; transactions; derived age; normalized names and optional middle name |
| `club_membership.php`, `member_record.php` | Composite membership keys and shared activity status; fees derived from plan |
| `club_events.php` | Club-scoped events, participation with uniqueness and cancellation |
| `task_options.php` | Private club/user tasks; stable IDs and controlled status |
| `executives.json`, `members.json` | Removed sample personal data and unused records |

All mutations require POST and a CSRF token. The app uses prepared statements, output escaping, session regeneration, session cookies, and server-side authorization for both views and mutations. The database adds primary/foreign keys, uniqueness constraints, and explicit enumerated states. No external CSS dependency remains. MySQL is the main backend; SQLite is an optional local demonstration backend.

## Design decisions

- Kept PHP and relational SQL. Consolidated separate login pages into one front controller, rather than preserving weak role-specific passwords.
- Membership is many-to-many via `memberships`. Lead assignment is a separate many-to-many association; an admin grants it. Selection and enrollment remain separate operations. Event participation is many-to-many between users and events; club is determined by the event.
- Recruitment contains applicant status, with separate phone rows; name is composite and age derived. Member activity resides in the membership row, so it cannot become detached from membership. Membership fee is derived from plan. Executive officers are named records, not necessarily authenticated lead accounts.
- Only three original club names are seeded. Old sample events, personal records, and shared passwords are omitted. The original academic report is revised separately and should not be pushed publicly with IDs.
- No legacy database migration is possible from the supplied archive alone. This is a new install.

## Verification

- All 13 original PHP files passed syntax lint; all 8 final PHP files passed PHP 8.4 lint.
- All 19 PHP helper/unit checks passed.
- The complete HTTP integration suite passed on a temporary verification copy, using an internal adapter to Python's actual SQLite engine because this sandbox has neither PDO MySQL nor PDO SQLite. The adapter is not part of the delivered application. The test covered authentication, permissions, executives, recruitment, application status, drafts, enrollment, fee updates, activity, private tasks, events, duplicate registration, cross-club tampering, CSRF, lead revocation and logout. This validates the application logic and portable SQL against SQLite, not native PHP database connectivity.
- Native PHP MySQL/MariaDB and SQLite end-to-end runs, the Windows launcher and GitHub Actions are not verified in this sandbox. Network access prevents installing the drivers. Both CI jobs are supplied for verification after pushing. No claim of zero defects is made.
