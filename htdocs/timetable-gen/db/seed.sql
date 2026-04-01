USE timetable_gen;

-- Departments
INSERT INTO departments (name, code) VALUES
('Computer Science', 'CS'),
('Information Technology', 'IT'),
('Electronics', 'EC');

-- Courses — Computer Science (dept 1)
INSERT INTO courses (department_id, code, name, credits, sessions_per_week) VALUES
(1, 'CS101', 'Data Structures', 4, 4),
(1, 'CS102', 'Algorithms', 3, 3),
(1, 'CS103', 'Operating Systems', 3, 3),
(1, 'CS104', 'Database Management', 3, 3),
(1, 'CS105', 'Computer Networks', 3, 3),
(1, 'CS106', 'Software Engineering', 3, 3),
(1, 'CS107', 'Compiler Design', 3, 3),
(1, 'CS108', 'Artificial Intelligence', 4, 4);

-- Courses — Information Technology (dept 2)
INSERT INTO courses (department_id, code, name, credits, sessions_per_week) VALUES
(2, 'IT101', 'Web Technologies', 3, 3),
(2, 'IT102', 'Cloud Computing', 3, 3),
(2, 'IT103', 'Cybersecurity', 3, 3),
(2, 'IT104', 'Mobile App Development', 3, 3),
(2, 'IT105', 'Big Data Analytics', 4, 4),
(2, 'IT106', 'DevOps Engineering', 3, 3),
(2, 'IT107', 'Machine Learning', 4, 4),
(2, 'IT108', 'Network Administration', 3, 3);

-- Courses — Electronics (dept 3)
INSERT INTO courses (department_id, code, name, credits, sessions_per_week) VALUES
(3, 'EC101', 'Digital Electronics', 4, 4),
(3, 'EC102', 'Analog Circuits', 3, 3),
(3, 'EC103', 'Microprocessors', 3, 3),
(3, 'EC104', 'Signal Processing', 3, 3),
(3, 'EC105', 'VLSI Design', 3, 3),
(3, 'EC106', 'Embedded Systems', 4, 4),
(3, 'EC107', 'Control Systems', 3, 3),
(3, 'EC108', 'Communication Systems', 3, 3);

-- Instructors
INSERT INTO instructors (name, email, department_id, max_hours_per_week) VALUES
('Dr. Arjun Sharma', 'arjun.sharma@university.edu', 1, 20),
('Prof. Priya Verma', 'priya.verma@university.edu', 1, 18),
('Dr. Rohan Mehta', 'rohan.mehta@university.edu', 2, 20),
('Prof. Sneha Kapoor', 'sneha.kapoor@university.edu', 2, 18),
('Dr. Vikram Singh', 'vikram.singh@university.edu', 3, 20),
('Prof. Ananya Rao', 'ananya.rao@university.edu', 3, 18);

-- Rooms: 6 lecture halls (cap 60), 2 labs (cap 30), 2 seminars (cap 20)
INSERT INTO rooms (name, capacity, type) VALUES
('LH-101', 60, 'lecture'),
('LH-102', 60, 'lecture'),
('LH-103', 60, 'lecture'),
('LH-201', 60, 'lecture'),
('LH-202', 60, 'lecture'),
('LH-301', 60, 'lecture'),
('LAB-A',  30, 'lab'),
('LAB-B',  30, 'lab'),
('SEM-I',  20, 'seminar'),
('SEM-II', 20, 'seminar');

-- Timeslots: Monday–Saturday, 8 periods
-- Period 1: 09:00–10:00, P2: 10:00–11:00, P3: 11:00–12:00, P4: 12:00–13:00
-- Period 5: 13:00–14:00 (lunch), P6: 14:00–15:00, P7: 15:00–16:00, P8: 16:00–17:00
INSERT INTO timeslots (day, period, start_time, end_time) VALUES
('Monday',    1, '09:00:00', '10:00:00'),
('Monday',    2, '10:00:00', '11:00:00'),
('Monday',    3, '11:00:00', '12:00:00'),
('Monday',    4, '12:00:00', '13:00:00'),
('Monday',    5, '13:00:00', '14:00:00'),
('Monday',    6, '14:00:00', '15:00:00'),
('Monday',    7, '15:00:00', '16:00:00'),
('Monday',    8, '16:00:00', '17:00:00'),
('Tuesday',   1, '09:00:00', '10:00:00'),
('Tuesday',   2, '10:00:00', '11:00:00'),
('Tuesday',   3, '11:00:00', '12:00:00'),
('Tuesday',   4, '12:00:00', '13:00:00'),
('Tuesday',   5, '13:00:00', '14:00:00'),
('Tuesday',   6, '14:00:00', '15:00:00'),
('Tuesday',   7, '15:00:00', '16:00:00'),
('Tuesday',   8, '16:00:00', '17:00:00'),
('Wednesday', 1, '09:00:00', '10:00:00'),
('Wednesday', 2, '10:00:00', '11:00:00'),
('Wednesday', 3, '11:00:00', '12:00:00'),
('Wednesday', 4, '12:00:00', '13:00:00'),
('Wednesday', 5, '13:00:00', '14:00:00'),
('Wednesday', 6, '14:00:00', '15:00:00'),
('Wednesday', 7, '15:00:00', '16:00:00'),
('Wednesday', 8, '16:00:00', '17:00:00'),
('Thursday',  1, '09:00:00', '10:00:00'),
('Thursday',  2, '10:00:00', '11:00:00'),
('Thursday',  3, '11:00:00', '12:00:00'),
('Thursday',  4, '12:00:00', '13:00:00'),
('Thursday',  5, '13:00:00', '14:00:00'),
('Thursday',  6, '14:00:00', '15:00:00'),
('Thursday',  7, '15:00:00', '16:00:00'),
('Thursday',  8, '16:00:00', '17:00:00'),
('Friday',    1, '09:00:00', '10:00:00'),
('Friday',    2, '10:00:00', '11:00:00'),
('Friday',    3, '11:00:00', '12:00:00'),
('Friday',    4, '12:00:00', '13:00:00'),
('Friday',    5, '13:00:00', '14:00:00'),
('Friday',    6, '14:00:00', '15:00:00'),
('Friday',    7, '15:00:00', '16:00:00'),
('Friday',    8, '16:00:00', '17:00:00'),
('Saturday',  1, '09:00:00', '10:00:00'),
('Saturday',  2, '10:00:00', '11:00:00'),
('Saturday',  3, '11:00:00', '12:00:00'),
('Saturday',  4, '12:00:00', '13:00:00'),
('Saturday',  5, '13:00:00', '14:00:00'),
('Saturday',  6, '14:00:00', '15:00:00'),
('Saturday',  7, '15:00:00', '16:00:00'),
('Saturday',  8, '16:00:00', '17:00:00');

-- Sections: one per department, semester=4, year=2025
INSERT INTO sections (name, department_id, semester, year, student_count) VALUES
('CS-A', 1, 4, 2025, 55),
('IT-A', 2, 4, 2025, 50),
('EC-A', 3, 4, 2025, 45);

-- Course Offerings (10 offerings linking courses → sections → instructors)
-- CS section (section_id=1) with CS instructors (1,2)
INSERT INTO course_offerings (course_id, section_id, instructor_id, semester, year) VALUES
(1, 1, 1, 4, 2025),  -- CS101 Data Structures → Dr. Arjun
(2, 1, 1, 4, 2025),  -- CS102 Algorithms → Dr. Arjun
(3, 1, 2, 4, 2025),  -- CS103 OS → Prof. Priya
(4, 1, 2, 4, 2025),  -- CS104 DBMS → Prof. Priya
-- IT section (section_id=2) with IT instructors (3,4)
(9,  2, 3, 4, 2025), -- IT101 Web Tech → Dr. Rohan
(10, 2, 3, 4, 2025), -- IT102 Cloud → Dr. Rohan
(11, 2, 4, 4, 2025), -- IT103 Cybersecurity → Prof. Sneha
-- EC section (section_id=3) with EC instructors (5,6)
(17, 3, 5, 4, 2025), -- EC101 Digital Electronics → Dr. Vikram
(18, 3, 5, 4, 2025), -- EC102 Analog Circuits → Dr. Vikram
(19, 3, 6, 4, 2025); -- EC103 Microprocessors → Prof. Ananya

-- Instructor availability: all available EXCEPT Saturdays (day=Saturday) and Period 5 (lunch)
-- We insert is_available=0 for those slots. For all others default is 1 (no row needed).
-- Saturday slots: ids 41-48, Period 5 slots: ids 5,13,21,29,37 (Mon-Fri period 5)
-- Insert blocked slots for all 6 instructors
INSERT INTO instructor_availability (instructor_id, timeslot_id, is_available)
SELECT i.instructor_id, ts.id, 0
FROM (SELECT 1 AS instructor_id UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6) i
JOIN timeslots ts ON (ts.day = 'Saturday' OR ts.period = 5);

-- Admin user: password = admin123 (bcrypt hash)
INSERT INTO admin_users (username, password_hash) VALUES
('admin', '$2y$10$.9mZ7W.C4Q4XG2pG/R6Uuf98bA.Yg8A/6S/R86j3G0P/w08q8.Kq');
