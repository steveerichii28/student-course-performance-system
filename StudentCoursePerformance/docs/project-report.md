# Student Course Performance System

## 1. Introduction

The Student Course Performance System is a database-driven academic portal for recording student profiles, course registrations, assessments, marks, and course results. It replaces scattered paper and spreadsheet records with a consistent MySQL database and a browser-based PHP administration interface.

## 2. Problem Statement

Manual student-result workflows make it difficult to keep marks consistent, detect missing assessments, prevent duplicate course registrations, calculate percentages, and prepare individual marksheets. Repeated calculations also introduce avoidable errors. A reliable system is needed to store linked academic records, validate scores, and report results consistently.

## 3. Objectives

- Maintain student, course, enrollment, assessment, and mark records.
- Enforce uniqueness and referential integrity in the relational database.
- Validate mark entries against the assessment maximum.
- Calculate totals, percentages, grades, and pass status automatically.
- Keep incomplete results pending instead of publishing partial totals.
- Provide searchable management screens and print-friendly marksheets.
- Protect administrative operations with hashed-password login, sessions, and CSRF tokens.

## 4. Existing and Proposed Systems

| Existing/manual approach | Proposed application |
|---|---|
| Separate paper sheets or spreadsheets | Related records stored in a normalized MySQL database |
| Re-entered totals and percentage formulas | Results calculated from assessment and mark rows |
| Duplicate enrollment or inconsistent course codes | Unique keys, validation, and foreign keys |
| Missing marks can be overlooked | Incomplete course results are explicitly marked pending |
| Reports assembled manually | Course marksheets can be filtered and printed |

## 5. Requirements

### Hardware

- Development/demo computer with a modern browser.
- MySQL host with enough space for student, assessment, and mark records.
- Network access only if PHP and MySQL are on separate machines.

### Software

- Windows, macOS, or Linux.
- PHP 8.x with PDO MySQL (`pdo_mysql`) enabled.
- MySQL 8.x and optionally MySQL Workbench.
- Visual Studio Code or another PHP-capable editor.
- Browser with JavaScript enabled.

The app has no JavaScript framework or third-party PHP library dependency. Fonts and icons use local/system resources.

## 6. System Architecture

```text
Browser (HTML, CSS, JavaScript)
         |
         | HTTP requests / HTML responses
         v
PHP 8 application
  - session authentication and CSRF validation
  - input validation and prepared statements
  - result and grade calculation
         |
         | PDO / MySQL protocol
         v
MySQL 8: student_course_performance (InnoDB)
```

`config/db.php` creates a shared PDO connection. Protected pages include `includes/auth.php`, which provides the session guard, escaping, CSRF, validation, and result helpers. Management pages issue parameterized SQL and render the returned records.

## 7. ER Diagram and Relationships

![Student Course Performance System ER diagram](../database/er-diagram.svg)

- One student may have many enrollments; each enrollment belongs to one student.
- One course may have many enrollments; each enrollment belongs to one course.
- A unique `(student_id, course_id)` pair prevents a duplicate enrollment.
- One course has many assessments.
- An enrollment can have marks for multiple assessments; one assessment can have marks for multiple enrollments.
- A unique `(enrollment_id, assessment_id)` pair prevents duplicate mark rows.
- `grade_scale` holds the percentage band and grade mapping.
- `users` holds admin login credentials. Passwords are stored as hashes.

Foreign-key cascades keep dependent records consistent when a student, course, enrollment, or assessment is removed. Application validation additionally ensures an assessment and enrollment refer to the same course before accepting marks.

## 8. Database Design

Database: `student_course_performance`. Every table uses InnoDB and `utf8mb4`.

| Table | Primary key | Important columns and constraints |
|---|---|---|
| `students` | `student_id` | name, unique email, department, semester (1–12), created time |
| `courses` | `course_id` | unique course code, name, credits (1–12) |
| `enrollments` | `enrollment_id` | student and course foreign keys; unique student/course pair |
| `assessments` | `assessment_id` | course foreign key, unique name per course, type, positive maximum |
| `marks` | `mark_id` | enrollment and assessment foreign keys, non-negative score, unique pair |
| `grade_scale` | `grade_id` | minimum and maximum percentage, unique grade |
| `users` | `user_id` | unique username, password hash, admin role |

### Grade scale

| Minimum percentage | Grade |
|---:|:---|
| 90 | O |
| 80 | A+ |
| 70 | A |
| 60 | B+ |
| 50 | B |
| 40 | C |
| 0 | F |

The implementation selects the grade with the greatest configured minimum that does not exceed the calculated percentage. This avoids gaps at percentage boundaries.

## 9. SQL Implementation

The complete repeatable database setup and fictional seed data are in [`database/student_course_performance.sql`](../database/student_course_performance.sql). It creates the database and seven tables, adds primary/foreign/unique/check constraints, inserts the grade bands, seeds an admin account, and adds demo students, courses, enrollments, assessments, and marks.

### Demo calculation

For Rahul Kumar (`STU001`) in `CS204`:

```text
Assignment:       18 / 20
Internal Exam:    24 / 30
Final Exam:       42 / 50
Total:            84 / 100
Percentage:       84.00%
Grade:            A+
Status:           PASS (default threshold 40%)
```

The passing threshold is `PASSING_PERCENTAGE`, default `40`. It can be configured from 0 to 100 in the environment. The grade bands are stored in the `grade_scale` table.

## 10. Website Module Implementation

1. **Login** — `login.php` verifies a PHP password hash and regenerates the session ID. `logout.php` clears the session.
2. **Dashboard** — counts students, courses, and assessments; shows the average of completed course results, grade distribution, recent students, and result snapshot. Admins can update their password.
3. **Students** — create, list, search, update, and delete student records.
4. **Courses** — create, list, update, and delete courses with enrollment and assessment totals.
5. **Enrollments** — create and remove student/course registrations; database uniqueness prevents duplicates.
6. **Assessments** — configure assessment name, type, course, and maximum marks.
7. **Marks** — create or update one score per student-course enrollment and assessment. The server verifies course matching and score bounds.
8. **Results** — show totals, percentage, grade, and pass/fail for complete records; incomplete records show `RESULT PENDING`.
9. **Reports** — filter a student or course enrollment, view itemized scores and computed summary, and print a marksheet.

The interface uses a navy/white/light-blue palette, responsive sidebar, summary cards, grade chart, tables, accessible labels, and narrow-screen layouts. Printing hides the navigation and page controls.

## 11. Result Calculation

For each student-course enrollment:

```text
Complete = assessment count > 0 AND mark count = assessment count
Total obtained = sum of obtained marks
Total maximum = sum of assessment maximum marks
Percentage = (total obtained / total maximum) * 100
Grade = highest grade-scale minimum <= percentage
Status = PASS when percentage >= configured pass threshold; otherwise FAIL
```

If any assessment mark is absent (or the course has no assessments), the result is pending; totals, percentage, and grade are not published. Scores are validated as non-negative and no greater than the assessment maximum.

## 12. Testing and Results

The following is the project acceptance checklist for execution after PHP and MySQL are installed. **Live database and browser tests were not run in the authoring environment because PHP and MySQL executables were unavailable.** Run each case against the local server and record the actual outcome before submission.

| Test | Expected outcome |
|---|---|
| Sign in with seeded account; sign out | Dashboard access succeeds; logout returns to sign-in |
| Open a protected page while logged out | Redirect to sign-in |
| Add, edit, search, and delete a student | Changes appear in the directory and related data cascades on delete |
| Create a course and duplicate its code | First insert succeeds; duplicate is rejected with a clear message |
| Enroll a student; repeat same enrollment | First insert succeeds; duplicate is rejected |
| Create assessment and enter score within maximum | Assessment and mark persist in MySQL |
| Enter a negative score or score above maximum | Validation rejects the score |
| Save another score for same enrollment/assessment | Existing mark is updated, not duplicated |
| Leave any assessment without a mark | Result displays `RESULT PENDING` |
| Enter all demo marks (18/20, 24/30, 42/50) | 84/100, 84%, A+, PASS |
| Print an individual report | Printable course marksheet is shown without navigation chrome |
| Change admin password | New hash is saved; new password works on next login |

For the final report, attach screenshots of login, dashboard, student/course screens, marks entry, results, and the print preview after running the system.

## 13. Advantages

- Single relational source of truth with constrained relationships.
- Automatic calculations reduce arithmetic errors.
- Incomplete results cannot be mistaken for final marks.
- Prepared statements, HTML escaping, password hashing, and CSRF tokens improve security.
- Searchable records and printable results support demonstrations.
- Built with the requested PHP/MySQL/HTML/CSS/JavaScript stack.

## 14. Future Enhancements

- Per-course and per-assessment reports, exports, and bulk mark upload.
- Role-based faculty accounts, student self-service, and audit history.
- Institution-configurable grading policies and assessment schedules.
- Pagination and optimized aggregate queries for larger datasets.
- Automated database backups, deployment hardening, and automated integration tests.

## 15. Conclusion

The application demonstrates a normalized academic-record database and a functional PHP interface for maintaining student course performance. It links students, courses, enrollments, assessments, and marks, and generates a clear result only when the assessment record is complete. The included SQL seed makes the 84% / A+ / PASS example available for a local project demonstration.

## 16. References

- PHP Manual: PDO, sessions, password hashing, and `htmlspecialchars` — <https://www.php.net/manual/>
- MySQL 8.0 Reference Manual: InnoDB, constraints, and data types — <https://dev.mysql.com/doc/refman/8.0/en/>
- WHATWG HTML Living Standard — <https://html.spec.whatwg.org/>
- MDN Web Docs: CSS, JavaScript, and print styles — <https://developer.mozilla.org/>

## Suggested six-member work split

1. Database schema, normalization, seed script, and ER diagram.
2. Authentication, PDO setup, and security review.
3. Student and course management.
4. Enrollment and assessment management.
5. Mark entry, validation, and result calculation.
6. Dashboard, reports, responsive styling, testing, and presentation.
