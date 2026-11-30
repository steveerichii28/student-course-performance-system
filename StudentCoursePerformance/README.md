# Student Course Performance System

A PHP 8 and MySQL 8 academic-records portal for a college DBMS mini-project. The app includes admin sign-in, student/course/enrollment/assessment management, mark entry, automatic results, and printable marksheets. It uses PDO prepared statements and plain HTML, CSS, and JavaScript.

## Requirements

- PHP 8.0+ with `pdo_mysql` enabled
- MySQL 8.0+
- A browser; MySQL Workbench is optional for importing and inspecting the schema

## Set up on Windows

1. Start MySQL. Create or choose a MySQL account with permission to create the project database.
2. In MySQL Workbench, open and execute [`database/student_course_performance.sql`](database/student_course_performance.sql). The script creates the `student_course_performance` database, tables, grade scale, and fictional demo records.
3. Configure the app's connection. Defaults are `127.0.0.1`, database `student_course_performance`, user `root`, and an empty password. For another account, set these in PowerShell before starting the server:

   ```powershell
   $env:DB_HOST = "127.0.0.1"
   $env:DB_NAME = "student_course_performance"
   $env:DB_USER = "your_mysql_user"
   $env:DB_PASSWORD = "your_mysql_password"
   ```

4. From this project folder, start PHP's built-in server:

   ```powershell
   php -S 127.0.0.1:8000
   ```

5. Visit <http://127.0.0.1:8000/>. Sign in with **admin / password** for the seeded demonstration account. Change it immediately using **Update admin password** on the dashboard.

The password is stored as a PHP `password_hash()` compatible bcrypt hash. Do not use the demonstration account or built-in server as a production deployment.

## Configurable pass mark

The default pass threshold is 40%. Override it for a demo or department policy before starting PHP:

```powershell
$env:PASSING_PERCENTAGE = "50"
php -S 127.0.0.1:8000
```

Valid values are numeric percentages from 0 to 100. The grade bands are stored in `grade_scale` and can be changed in MySQL Workbench.

## Project map

```text
config/db.php                  PDO connection
includes/auth.php              Authentication, CSRF, result helpers
includes/header.php            Shared page header and flash messages
includes/sidebar.php           Navigation
includes/footer.php            Shared footer and JavaScript
assets/css/style.css           Responsive navy/blue UI
assets/js/script.js            Mobile menu, delete confirmation, print
pages/dashboard.php            Statistics, grade chart, recent records
pages/students.php             Student CRUD and search
pages/courses.php              Course CRUD
pages/enrollments.php          Enrollment management
pages/assessments.php          Assessment CRUD
pages/marks.php                Validated mark entry and updates
pages/results.php              Complete/pending grade register
pages/reports.php              Course marksheets and print view
database/student_course_performance.sql
database/er-diagram.svg
docs/project-report.md
docs/presentation.html
docs/presentation.pptx
```

The class presentation is available as a [PowerPoint deck](docs/presentation.pptx) and an [HTML slide deck](docs/presentation.html).

## Result rules

Results are pending until every assessment configured for an enrollment's course has a mark. Completed results sum obtained marks and maximum marks, calculate the percentage, look up the highest matching minimum grade threshold, and compare the percentage to `PASSING_PERCENTAGE` (40% by default). A mark must be non-negative and cannot exceed its assessment's maximum. The application also checks that the chosen assessment belongs to the enrolled course.

The seeded example for Rahul Kumar in Database Management Systems is 18/20 + 24/30 + 42/50 = **84/100**, **84%**, grade **A+**, **PASS**.

## Demonstration checklist

1. Sign in, then change the demo password.
2. Add, search, update, and delete a fictional student.
3. Add a course and enroll a student. Try enrolling the same student/course twice.
4. Create an assignment/internal/final assessment for that course.
5. Enter marks; try a value above the maximum and verify that it is rejected.
6. Confirm incomplete marks show **RESULT PENDING**; enter the remaining marks and check grade/result.
7. Open a student marksheet and use **Print marksheet**.
8. Test the dashboard navigation at desktop and mobile widths.

## Notes

- Deleting a student, course, enrollment, or assessment removes related records using foreign-key cascades; the UI confirms destructive actions.
- The database enforces unique student email/ID, course code, student-course enrollment, course-assessment name, and enrollment-assessment mark pairs.
- Screenshots should be captured from the running local app and added to the report for the final class submission. This workspace has no PHP/MySQL runtime, so screenshots and live database acceptance tests cannot be generated here.
