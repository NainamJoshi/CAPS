-- =========================================================
-- CAPS - Campus Automation and Portal System
-- Database: MySQL
-- =========================================================
DROP DATABASE IF EXISTS caps;

CREATE DATABASE caps CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE caps;

-- =========================================================
-- 1. USERS
-- Stores login credentials and role information
--
-- role:
-- 0 = Admin
-- 1 = Faculty
-- 2 = Student
-- =========================================================
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role TINYINT NOT NULL DEFAULT 2,
  status TINYINT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_user_role CHECK (role IN (0, 1, 2)),
  CONSTRAINT chk_user_status CHECK (status IN (0, 1))
);

-- =========================================================
-- 2. DEPARTMENTS
-- =========================================================
CREATE TABLE departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =========================================================
-- 3. COURSES
-- Example:
-- MCA, BCA, B.Tech, etc.
-- =========================================================
CREATE TABLE courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  department_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(20) NOT NULL UNIQUE,
  duration_years INT NOT NULL DEFAULT 2,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- =========================================================
-- 4. STUDENTS
-- Student-specific information
-- =========================================================
CREATE TABLE students (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  student_id VARCHAR(30) NOT NULL UNIQUE,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50),
  phone VARCHAR(20),
  gender VARCHAR(20),
  date_of_birth DATE,
  department_id INT NOT NULL,
  course_id INT NOT NULL,
  semester INT NOT NULL,
  admission_year YEAR NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- =========================================================
-- 5. FACULTY
-- Faculty-specific information
-- =========================================================
CREATE TABLE faculty (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL UNIQUE,
  faculty_id VARCHAR(30) NOT NULL UNIQUE,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50),
  phone VARCHAR(20),
  department_id INT NOT NULL,
  designation VARCHAR(100),
  profile_photo VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (department_id) REFERENCES departments (id) ON DELETE RESTRICT ON UPDATE CASCADE
);

-- =========================================================
-- 6. SUBJECTS
-- =========================================================
CREATE TABLE subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(30) NOT NULL UNIQUE,
  semester INT NOT NULL,
  credits INT DEFAULT 0,
  faculty_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES faculty (id) ON DELETE SET NULL ON UPDATE CASCADE
);

-- =========================================================
-- 7. STUDENT SUBJECTS
-- Stores which subjects a student is enrolled in
-- =========================================================
CREATE TABLE student_subjects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  academic_year VARCHAR(20) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (student_id, subject_id, academic_year),
  FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 8. ATTENDANCE
-- One record per student, subject and class date
-- =========================================================
CREATE TABLE attendance (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  attendance_date DATE NOT NULL,
  status ENUM('Present', 'Absent') NOT NULL,
  marked_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (student_id, subject_id, attendance_date),
  FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (marked_by) REFERENCES faculty (id) ON DELETE SET NULL ON UPDATE CASCADE
);

-- =========================================================
-- 9. ASSIGNMENTS
-- =========================================================
CREATE TABLE assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  faculty_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  due_date DATETIME NOT NULL,
  attachment VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES faculty (id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 10. ASSIGNMENT SUBMISSIONS
-- =========================================================
CREATE TABLE assignment_submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  assignment_id INT NOT NULL,
  student_id INT NOT NULL,
  file_path VARCHAR(255),
  submitted_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  marks TINYINT UNSIGNED NULL,
  feedback TEXT NULL,
  UNIQUE (assignment_id, student_id),
  FOREIGN KEY (assignment_id) REFERENCES assignments (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT chk_assignment_marks CHECK (
    marks IS NULL
    OR marks BETWEEN 0 AND 10
  )
);

-- =========================================================
-- 11. STUDY MATERIALS
-- =========================================================
CREATE TABLE study_materials (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  faculty_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  file_path VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (faculty_id) REFERENCES faculty (id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 12. TIMETABLE
-- =========================================================
CREATE TABLE timetable (
  id INT AUTO_INCREMENT PRIMARY KEY,
  subject_id INT NOT NULL,
  course_id INT NOT NULL,
  semester INT NOT NULL,
  day_of_week ENUM(
    'Monday',
    'Tuesday',
    'Wednesday',
    'Thursday',
    'Friday',
    'Saturday'
  ) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  room VARCHAR(50),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 13. NOTICES
--
-- target_role:
-- all = everyone
-- student = students
-- faculty = faculty
-- admin = administrators
-- =========================================================
CREATE TABLE notices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  content TEXT NOT NULL,
  target_role ENUM('all', 'student', 'faculty', 'admin') DEFAULT 'all',
  subject_id INT NULL,
  created_by INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL ON UPDATE CASCADE
);

-- =========================================================
-- 14. NOTICE READ STATUS
-- Keeps track of which notices a user has read
-- =========================================================
CREATE TABLE notice_reads (
  id INT AUTO_INCREMENT PRIMARY KEY,
  notice_id INT NOT NULL,
  user_id INT NOT NULL,
  read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (notice_id, user_id),
  FOREIGN KEY (notice_id) REFERENCES notices (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- 15. RESULTS
-- Stores subject-wise student marks
-- =========================================================
CREATE TABLE results (
  id INT AUTO_INCREMENT PRIMARY KEY,
  student_id INT NOT NULL,
  subject_id INT NOT NULL,
  academic_year VARCHAR(20) NOT NULL,
  semester INT NOT NULL,
  internal_marks DECIMAL(5, 2) DEFAULT 0,
  external_marks DECIMAL(5, 2) DEFAULT 0,
  total_marks DECIMAL(5, 2) DEFAULT 0,
  grade VARCHAR(5),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (student_id, subject_id, academic_year, semester),
  FOREIGN KEY (student_id) REFERENCES students (id) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (subject_id) REFERENCES subjects (id) ON DELETE CASCADE ON UPDATE CASCADE
);

-- =========================================================
-- =========================================================
-- DEMO DATA (5 rows per table where the schema permits)
-- Demo logins: admin/admin, faculty1/faculty, student1/student
-- Passwords are stored with PHP password_hash() compatible hashes.
-- There is exactly one administrator account.
-- =========================================================
INSERT INTO
  users (id, username, email, password, role, status)
VALUES
  (
    1,
    'admin',
    'admin@caps.local',
    '$2y$10$hY92EnwKW9Oldp1C4.uRA.9GL9t162cwVry09pZayh.DuSxmd3ow6',
    0,
    1
  ),
  (
    2,
    'faculty1',
    'faculty1@caps.local',
    '$2y$10$nbMM8ZEz9KxOXoxg5wrfd.hDP8rFViiwlD7yb/BERWXrFFDAP5o/C',
    1,
    1
  ),
  (
    3,
    'faculty2',
    'faculty2@caps.local',
    '$2y$10$nbMM8ZEz9KxOXoxg5wrfd.hDP8rFViiwlD7yb/BERWXrFFDAP5o/C',
    1,
    1
  ),
  (
    4,
    'faculty3',
    'faculty3@caps.local',
    '$2y$10$nbMM8ZEz9KxOXoxg5wrfd.hDP8rFViiwlD7yb/BERWXrFFDAP5o/C',
    1,
    1
  ),
  (
    5,
    'faculty4',
    'faculty4@caps.local',
    '$2y$10$nbMM8ZEz9KxOXoxg5wrfd.hDP8rFViiwlD7yb/BERWXrFFDAP5o/C',
    1,
    1
  ),
  (
    6,
    'faculty5',
    'faculty5@caps.local',
    '$2y$10$nbMM8ZEz9KxOXoxg5wrfd.hDP8rFViiwlD7yb/BERWXrFFDAP5o/C',
    1,
    1
  ),
  (
    7,
    'student1',
    'student1@caps.local',
    '$2y$10$otGPDfwyX6.46x6wZGviTeF8GYIOla3YWAEz1FPAvposKAgi85T.m',
    2,
    1
  ),
  (
    8,
    'student2',
    'student2@caps.local',
    '$2y$10$otGPDfwyX6.46x6wZGviTeF8GYIOla3YWAEz1FPAvposKAgi85T.m',
    2,
    1
  ),
  (
    9,
    'student3',
    'student3@caps.local',
    '$2y$10$otGPDfwyX6.46x6wZGviTeF8GYIOla3YWAEz1FPAvposKAgi85T.m',
    2,
    1
  ),
  (
    10,
    'student4',
    'student4@caps.local',
    '$2y$10$otGPDfwyX6.46x6wZGviTeF8GYIOla3YWAEz1FPAvposKAgi85T.m',
    2,
    1
  ),
  (
    11,
    'student5',
    'student5@caps.local',
    '$2y$10$otGPDfwyX6.46x6wZGviTeF8GYIOla3YWAEz1FPAvposKAgi85T.m',
    2,
    1
  );

INSERT INTO
  departments (id, name, code)
VALUES
  (1, 'Computer Science', 'CSE'),
  (2, 'Information Technology', 'IT'),
  (3, 'Business Administration', 'BBA'),
  (4, 'Mathematics', 'MATH'),
  (5, 'Electronics', 'ECE');

INSERT INTO
  courses (id, department_id, name, code, duration_years)
VALUES
  (
    1,
    1,
    'Bachelor of Computer Applications',
    'BCA',
    3
  ),
  (2, 2, 'MSc Information Technology', 'MSCIT', 2),
  (
    3,
    3,
    'Bachelor of Business Administration',
    'BBA',
    3
  ),
  (4, 4, 'BSc Mathematics', 'BSCM', 3),
  (5, 5, 'BTech Electronics', 'BTECE', 4);

INSERT INTO
  faculty (
    id,
    user_id,
    faculty_id,
    first_name,
    last_name,
    phone,
    department_id,
    designation
  )
VALUES
  (
    1,
    2,
    'FAC-001',
    'Aarav',
    'Sharma',
    '9000000001',
    1,
    'Assistant Professor'
  ),
  (
    2,
    3,
    'FAC-002',
    'Diya',
    'Patel',
    '9000000002',
    2,
    'Associate Professor'
  ),
  (
    3,
    4,
    'FAC-003',
    'Kabir',
    'Rao',
    '9000000003',
    3,
    'Assistant Professor'
  ),
  (
    4,
    5,
    'FAC-004',
    'Mira',
    'Nair',
    '9000000004',
    4,
    'Lecturer'
  ),
  (
    5,
    6,
    'FAC-005',
    'Ishaan',
    'Das',
    '9000000005',
    5,
    'Assistant Professor'
  );

INSERT INTO
  students (
    id,
    user_id,
    student_id,
    first_name,
    last_name,
    phone,
    gender,
    date_of_birth,
    department_id,
    course_id,
    semester,
    admission_year
  )
VALUES
  (
    1,
    7,
    'STU-001',
    'Anaya',
    'Verma',
    '9100000001',
    'Female',
    '2005-01-14',
    1,
    1,
    2,
    2024
  ),
  (
    2,
    8,
    'STU-002',
    'Reyansh',
    'Gupta',
    '9100000002',
    'Male',
    '2004-08-22',
    2,
    2,
    2,
    2025
  ),
  (
    3,
    9,
    'STU-003',
    'Saanvi',
    'Iyer',
    '9100000003',
    'Female',
    '2005-03-19',
    3,
    3,
    2,
    2024
  ),
  (
    4,
    10,
    'STU-004',
    'Vivaan',
    'Khan',
    '9100000004',
    'Male',
    '2004-11-07',
    4,
    4,
    4,
    2023
  ),
  (
    5,
    11,
    'STU-005',
    'Aadhya',
    'Joshi',
    '9100000005',
    'Female',
    '2005-06-30',
    5,
    5,
    2,
    2025
  );

INSERT INTO
  subjects (
    id,
    course_id,
    name,
    code,
    semester,
    credits,
    faculty_id
  )
VALUES
  (
    1,
    1,
    'Database Management Systems',
    'BCA201',
    2,
    4,
    1
  ),
  (
    2,
    2,
    'Web Application Development',
    'IT202',
    2,
    4,
    2
  ),
  (
    3,
    3,
    'Principles of Management',
    'BBA203',
    2,
    3,
    3
  ),
  (4, 4, 'Linear Algebra', 'MATH204', 4, 4, 4),
  (5, 5, 'Digital Electronics', 'ECE205', 2, 4, 5);

INSERT INTO
  student_subjects (student_id, subject_id, academic_year)
VALUES
  (1, 1, '2026-27'),
  (2, 2, '2026-27'),
  (3, 3, '2026-27'),
  (4, 4, '2026-27'),
  (5, 5, '2026-27');

INSERT INTO
  attendance (
    student_id,
    subject_id,
    attendance_date,
    status,
    marked_by
  )
VALUES
  (1, 1, '2026-09-21', 'Present', 1),
  (2, 2, '2026-09-21', 'Present', 2),
  (3, 3, '2026-09-21', 'Absent', 3),
  (4, 4, '2026-09-21', 'Present', 4),
  (5, 5, '2026-09-21', 'Present', 5);

INSERT INTO
  assignments (
    id,
    subject_id,
    faculty_id,
    title,
    description,
    due_date
  )
VALUES
  (
    1,
    1,
    1,
    'Relational Schema Exercise',
    'Design and normalize a library database.',
    '2026-10-15 23:59:00'
  ),
  (
    2,
    2,
    2,
    'Build a REST API',
    'Create a small CRUD API with validation.',
    '2026-10-17 23:59:00'
  ),
  (
    3,
    3,
    3,
    'Leadership Case Study',
    'Analyze the leadership approach in a selected organization.',
    '2026-10-20 23:59:00'
  ),
  (
    4,
    4,
    4,
    'Matrix Problem Set',
    'Solve the supplied eigenvalue and matrix problems.',
    '2026-10-22 23:59:00'
  ),
  (
    5,
    5,
    5,
    'Logic Circuit Design',
    'Design and explain a sequential logic circuit.',
    '2026-10-24 23:59:00'
  );

INSERT INTO
  assignment_submissions (
    assignment_id,
    student_id,
    file_path,
    submitted_at,
    marks,
    feedback
  )
VALUES
  (
    1,
    1,
    NULL,
    '2026-09-24 10:30:00',
    9,
    'Good normalization. Explain the chosen keys.'
  ),
  (2, 2, NULL, '2026-09-24 11:20:00', NULL, NULL),
  (
    3,
    3,
    NULL,
    '2026-09-25 09:10:00',
    9,
    'Clear analysis.'
  ),
  (4, 4, NULL, '2026-09-25 12:00:00', NULL, NULL),
  (
    5,
    5,
    NULL,
    '2026-09-26 08:45:00',
    8,
    'Review the timing diagram.'
  );

INSERT INTO
  study_materials (
    id,
    subject_id,
    faculty_id,
    title,
    description,
    file_path
  )
VALUES
  (
    1,
    1,
    1,
    'Database Design Notes',
    'ER models and normalization overview.',
    'faculty/demo-materials/dbms-notes.txt'
  ),
  (
    2,
    2,
    2,
    'HTTP and API Guide',
    'HTTP methods and REST resource design.',
    'faculty/demo-materials/api-guide.txt'
  ),
  (
    3,
    3,
    3,
    'Management Fundamentals',
    'Core management concepts.',
    'faculty/demo-materials/management.txt'
  ),
  (
    4,
    4,
    4,
    'Linear Algebra Review',
    'Vectors, matrices, and transformations.',
    'faculty/demo-materials/linear-algebra.txt'
  ),
  (
    5,
    5,
    5,
    'Digital Logic Notes',
    'Combinational and sequential logic.',
    'faculty/demo-materials/digital-logic.txt'
  );

INSERT INTO
  timetable (
    id,
    subject_id,
    course_id,
    semester,
    day_of_week,
    start_time,
    end_time,
    room
  )
VALUES
  (
    1,
    1,
    1,
    2,
    'Monday',
    '09:00:00',
    '10:00:00',
    'A-101'
  ),
  (
    2,
    2,
    2,
    2,
    'Tuesday',
    '10:00:00',
    '11:00:00',
    'B-204'
  ),
  (
    3,
    3,
    3,
    2,
    'Wednesday',
    '11:00:00',
    '12:00:00',
    'C-105'
  ),
  (
    4,
    4,
    4,
    4,
    'Thursday',
    '12:00:00',
    '13:00:00',
    'D-302'
  ),
  (
    5,
    5,
    5,
    2,
    'Friday',
    '14:00:00',
    '15:00:00',
    'E-201'
  );

INSERT INTO
  notices (id, title, content, target_role, created_by)
VALUES
  (
    1,
    'Welcome to the new term',
    'Please review the academic calendar and your class timetable.',
    'all',
    1
  ),
  (
    2,
    'Faculty meeting',
    'Faculty meeting in the conference room on Friday at 3 PM.',
    'faculty',
    1
  ),
  (
    3,
    'Assessment schedule',
    'Assessment dates are now available in the student portal.',
    'student',
    1
  ),
  (
    4,
    'Campus network maintenance',
    'The campus network will be unavailable Sunday from 1 AM to 3 AM.',
    'all',
    1
  ),
  (
    5,
    'Submit course plans',
    'Please submit updated course plans by the end of the month.',
    'faculty',
    1
  );

INSERT INTO
  notice_reads (notice_id, user_id)
VALUES
  (1, 2),
  (2, 3),
  (3, 7),
  (4, 4),
  (5, 5);

INSERT INTO
  results (
    student_id,
    subject_id,
    academic_year,
    semester,
    internal_marks,
    external_marks,
    total_marks,
    grade
  )
VALUES
  (1, 1, '2025-26', 1, 24, 61, 85, 'A'),
  (2, 2, '2025-26', 1, 22, 57, 79, 'B+'),
  (3, 3, '2025-26', 1, 26, 64, 90, 'A+'),
  (4, 4, '2025-26', 3, 20, 55, 75, 'B'),
  (5, 5, '2025-26', 1, 23, 59, 82, 'A');

-- =========================================================
-- DATABASE COMPLETE
-- =========================================================
