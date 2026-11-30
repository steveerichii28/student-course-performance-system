CREATE DATABASE IF NOT EXISTS student_course_performance
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_course_performance;

CREATE TABLE IF NOT EXISTS students (
    student_id VARCHAR(20) PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    department VARCHAR(100) NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_students_semester CHECK (semester BETWEEN 1 AND 12)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS courses (
    course_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_name VARCHAR(150) NOT NULL,
    credits TINYINT UNSIGNED NOT NULL,
    CONSTRAINT chk_courses_credits CHECK (credits BETWEEN 1 AND 12)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS enrollments (
    enrollment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(20) NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    enrolled_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_enrollment_student_course UNIQUE (student_id, course_id),
    CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id)
        REFERENCES students(student_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_enrollments_course FOREIGN KEY (course_id)
        REFERENCES courses(course_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS assessments (
    assessment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    assessment_name VARCHAR(120) NOT NULL,
    assessment_type ENUM('Assignment', 'Internal Exam', 'Final Exam') NOT NULL,
    max_marks DECIMAL(7,2) UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_assessments_max_marks CHECK (max_marks > 0),
    CONSTRAINT uq_assessment_name_per_course UNIQUE (course_id, assessment_name),
    CONSTRAINT fk_assessments_course FOREIGN KEY (course_id)
        REFERENCES courses(course_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS marks (
    mark_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT UNSIGNED NOT NULL,
    assessment_id INT UNSIGNED NOT NULL,
    obtained_marks DECIMAL(7,2) UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_mark_enrollment_assessment UNIQUE (enrollment_id, assessment_id),
    CONSTRAINT chk_marks_nonnegative CHECK (obtained_marks >= 0),
    CONSTRAINT fk_marks_enrollment FOREIGN KEY (enrollment_id)
        REFERENCES enrollments(enrollment_id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_marks_assessment FOREIGN KEY (assessment_id)
        REFERENCES assessments(assessment_id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS grade_scale (
    grade_id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    min_percentage DECIMAL(5,2) UNSIGNED NOT NULL,
    max_percentage DECIMAL(5,2) UNSIGNED NOT NULL,
    grade VARCHAR(3) NOT NULL UNIQUE,
    CONSTRAINT chk_grade_range CHECK (
        min_percentage <= max_percentage AND max_percentage <= 100
    )
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin') NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO grade_scale (min_percentage, max_percentage, grade) VALUES
    (90, 100, 'O'), (80, 89.99, 'A+'), (70, 79.99, 'A'),
    (60, 69.99, 'B+'), (50, 59.99, 'B'), (40, 49.99, 'C'),
    (0, 39.99, 'F')
ON DUPLICATE KEY UPDATE min_percentage = VALUES(min_percentage),
    max_percentage = VALUES(max_percentage);

-- Demo account: admin / password. Change this password after the first login.
INSERT INTO users (username, password_hash, role) VALUES
    ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'admin')
ON DUPLICATE KEY UPDATE username = VALUES(username);

INSERT INTO students (student_id, name, email, department, semester) VALUES
    ('STU001', 'Rahul Kumar', 'rahul.kumar@example.edu', 'Computer Science', 4),
    ('STU002', 'Aisha Patel', 'aisha.patel@example.edu', 'Information Technology', 4),
    ('STU003', 'Daniel Joseph', 'daniel.joseph@example.edu', 'Computer Science', 4)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO courses (course_code, course_name, credits) VALUES
    ('CS204', 'Database Management Systems', 4),
    ('CS205', 'Web Development', 3),
    ('MA202', 'Discrete Mathematics', 3)
ON DUPLICATE KEY UPDATE course_name = VALUES(course_name);

INSERT IGNORE INTO enrollments (student_id, course_id)
SELECT 'STU001', course_id FROM courses WHERE course_code = 'CS204';
INSERT IGNORE INTO enrollments (student_id, course_id)
SELECT 'STU002', course_id FROM courses WHERE course_code = 'CS204';
INSERT IGNORE INTO enrollments (student_id, course_id)
SELECT 'STU003', course_id FROM courses WHERE course_code = 'CS205';

INSERT INTO assessments (course_id, assessment_name, assessment_type, max_marks)
SELECT course_id, 'Assignment', 'Assignment', 20 FROM courses WHERE course_code = 'CS204'
ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks);
INSERT INTO assessments (course_id, assessment_name, assessment_type, max_marks)
SELECT course_id, 'Internal Exam', 'Internal Exam', 30 FROM courses WHERE course_code = 'CS204'
ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks);
INSERT INTO assessments (course_id, assessment_name, assessment_type, max_marks)
SELECT course_id, 'Final Exam', 'Final Exam', 50 FROM courses WHERE course_code = 'CS204'
ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks);
INSERT INTO assessments (course_id, assessment_name, assessment_type, max_marks)
SELECT course_id, 'Assignment', 'Assignment', 20 FROM courses WHERE course_code = 'CS205'
ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks);
INSERT INTO assessments (course_id, assessment_name, assessment_type, max_marks)
SELECT course_id, 'Internal Exam', 'Internal Exam', 30 FROM courses WHERE course_code = 'CS205'
ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks);
INSERT INTO assessments (course_id, assessment_name, assessment_type, max_marks)
SELECT course_id, 'Final Exam', 'Final Exam', 50 FROM courses WHERE course_code = 'CS205'
ON DUPLICATE KEY UPDATE max_marks = VALUES(max_marks);

INSERT INTO marks (enrollment_id, assessment_id, obtained_marks)
SELECT e.enrollment_id, a.assessment_id,
       CASE a.assessment_name
           WHEN 'Assignment' THEN 18
           WHEN 'Internal Exam' THEN 24
           WHEN 'Final Exam' THEN 42
       END
FROM enrollments e
JOIN students s ON s.student_id = e.student_id AND s.student_id = 'STU001'
JOIN courses c ON c.course_id = e.course_id AND c.course_code = 'CS204'
JOIN assessments a ON a.course_id = c.course_id
ON DUPLICATE KEY UPDATE obtained_marks = VALUES(obtained_marks);
