-- Merivale registration schema (MariaDB 10.4+ / MySQL 8.0.16+)
-- Run against a NEW, EMPTY database. All times are local campus times
-- unless noted.

-- ---------- People and sign-in (names match existing PHP) ----------
CREATE TABLE User (
  user_ID      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  first_Name   VARCHAR(80) NOT NULL,
  middle_Name  VARCHAR(80),
  last_Name    VARCHAR(80) NOT NULL,
  user_Type    ENUM('Student','Faculty','Admin','StatStaff') NOT NULL,
  UNIQUE KEY uq_user_type (user_ID, user_Type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Login (
  user_ID       INT UNSIGNED PRIMARY KEY,
  user_Email    VARCHAR(255) NOT NULL UNIQUE,
  user_Password VARCHAR(255) NOT NULL,          -- password_hash() output only
  user_Type     ENUM('Student','Faculty','Admin','StatStaff') NOT NULL,
  lock_var      TINYINT NOT NULL DEFAULT 0,
  no_Of_Tries   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (user_ID, user_Type) REFERENCES User (user_ID, user_Type)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE NB_AccountAccess (
  user_ID                 INT UNSIGNED PRIMARY KEY,
  access_Status           VARCHAR(32) NOT NULL DEFAULT 'Inherited',
  access_Reason           VARCHAR(500),
  approval_Reference      VARCHAR(255),
  approval_Hash           CHAR(64),
  reviewed_By             INT UNSIGNED,
  reviewed_At             DATETIME,
  security_Cause          ENUM('None','Failed-Attempts') NOT NULL DEFAULT 'None',
  security_CredentialHash CHAR(64),
  revision                BIGINT UNSIGNED NOT NULL DEFAULT 0,
  updated_At              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_ID) REFERENCES User (user_ID),
  FOREIGN KEY (reviewed_By) REFERENCES User (user_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE User_Update_Log (
  log_ID     BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_ID    INT UNSIGNED NOT NULL,
  admin_ID   INT UNSIGNED NOT NULL,
  updated_At TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_ID)  REFERENCES User (user_ID),
  FOREIGN KEY (admin_ID) REFERENCES User (user_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Academic structure ----------
CREATE TABLE Department (
  department_ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code          VARCHAR(8) NOT NULL UNIQUE,
  name          VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Student (
  user_ID       INT UNSIGNED PRIMARY KEY,
  department_ID INT UNSIGNED,                   -- major department
  max_Credits   DECIMAL(4,1) NOT NULL DEFAULT 18.0,
  FOREIGN KEY (user_ID) REFERENCES User (user_ID),
  FOREIGN KEY (department_ID) REFERENCES Department (department_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Student_Minor (
  student_ID    INT UNSIGNED PRIMARY KEY,
  department_ID INT UNSIGNED NOT NULL,
  FOREIGN KEY (student_ID) REFERENCES Student (user_ID),
  FOREIGN KEY (department_ID) REFERENCES Department (department_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Faculty (
  user_ID       INT UNSIGNED PRIMARY KEY,
  department_ID INT UNSIGNED NOT NULL,
  FOREIGN KEY (user_ID) REFERENCES User (user_ID),
  FOREIGN KEY (department_ID) REFERENCES Department (department_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Admin (
  admin_ID      INT UNSIGNED PRIMARY KEY,
  security_Level ENUM('Write','Read-Only') NOT NULL,
  FOREIGN KEY (admin_ID) REFERENCES User (user_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Stat_Dept_Member (
  stat_Member_ID INT UNSIGNED PRIMARY KEY,
  FOREIGN KEY (stat_Member_ID) REFERENCES User (user_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Term (
  term_ID             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name                VARCHAR(40) NOT NULL UNIQUE,   -- e.g. Spring 2027
  start_Date          DATE NOT NULL,
  end_Date            DATE NOT NULL,
  registration_Opens  DATETIME NOT NULL,
  registration_Closes DATETIME NOT NULL,
  drop_Deadline       DATETIME NOT NULL,
  CHECK (end_Date > start_Date),
  CHECK (registration_Closes > registration_Opens)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Course (
  course_ID     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_ID INT UNSIGNED NOT NULL,
  course_Number VARCHAR(10) NOT NULL,
  title         VARCHAR(150) NOT NULL,
  description   TEXT,
  credits       DECIMAL(3,1) NOT NULL,
  UNIQUE KEY uq_course (department_ID, course_Number),
  FOREIGN KEY (department_ID) REFERENCES Department (department_ID),
  CHECK (credits >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Course_Prerequisite (
  course_ID       INT UNSIGNED NOT NULL,
  prerequisite_ID INT UNSIGNED NOT NULL,
  min_Grade       ENUM('A','B','C','D') NOT NULL DEFAULT 'D',
  PRIMARY KEY (course_ID, prerequisite_ID),
  FOREIGN KEY (course_ID) REFERENCES Course (course_ID),
  FOREIGN KEY (prerequisite_ID) REFERENCES Course (course_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Course_Corequisite (
  course_ID       INT UNSIGNED NOT NULL,
  corequisite_ID  INT UNSIGNED NOT NULL,
  PRIMARY KEY (course_ID, corequisite_ID),
  FOREIGN KEY (course_ID) REFERENCES Course (course_ID),
  FOREIGN KEY (corequisite_ID) REFERENCES Course (course_ID),
  CHECK (course_ID <> corequisite_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Room (
  room_ID     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  building    VARCHAR(80) NOT NULL,
  room_Number VARCHAR(12) NOT NULL,
  capacity    SMALLINT UNSIGNED NOT NULL,
  UNIQUE KEY uq_room (building, room_Number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Section (
  section_ID     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_ID      INT UNSIGNED NOT NULL,
  term_ID        INT UNSIGNED NOT NULL,
  section_Number VARCHAR(6) NOT NULL,
  faculty_ID     INT UNSIGNED,
  capacity       SMALLINT UNSIGNED NOT NULL,
  status         ENUM('Open','Closed','Cancelled') NOT NULL DEFAULT 'Open',
  UNIQUE KEY uq_section (course_ID, term_ID, section_Number),
  FOREIGN KEY (course_ID) REFERENCES Course (course_ID),
  FOREIGN KEY (term_ID) REFERENCES Term (term_ID),
  FOREIGN KEY (faculty_ID) REFERENCES Faculty (user_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Section_Meeting (
  meeting_ID  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  section_ID  INT UNSIGNED NOT NULL,
  day_Of_Week ENUM('Mon','Tue','Wed','Thu','Fri','Sat','Sun') NOT NULL,
  start_Time  TIME NOT NULL,
  end_Time    TIME NOT NULL,
  room_ID     INT UNSIGNED,                     -- NULL = online/TBA
  UNIQUE KEY uq_meeting (section_ID, day_Of_Week, start_Time),
  FOREIGN KEY (section_ID) REFERENCES Section (section_ID),
  FOREIGN KEY (room_ID) REFERENCES Room (room_ID),
  CHECK (end_Time > start_Time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Registration ----------
CREATE TABLE Enrollment (
  enrollment_ID INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_ID    INT UNSIGNED NOT NULL,
  section_ID    INT UNSIGNED NOT NULL,
  status        ENUM('Enrolled','Waitlisted','Dropped','Completed') NOT NULL,
  grade         ENUM('A','B','C','D','F'),
  status_At     TIMESTAMP(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6)
                ON UPDATE CURRENT_TIMESTAMP(6), -- also orders the waitlist
  UNIQUE KEY uq_enrollment (student_ID, section_ID),
  KEY ix_section_status (section_ID, status, status_At),
  FOREIGN KEY (student_ID) REFERENCES Student (user_ID),
  FOREIGN KEY (section_ID) REFERENCES Section (section_ID),
  CHECK (grade IS NULL OR status = 'Completed')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Attendance (
  attendance_ID  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_ID     INT UNSIGNED NOT NULL,
  section_ID     INT UNSIGNED NOT NULL,
  attendance_Date DATE NOT NULL,
  status         ENUM('Present','Absent','Excused') NOT NULL,
  marked_by      INT UNSIGNED NOT NULL,
  marked_At      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_attendance_student_section_date (student_ID, section_ID, attendance_Date),
  KEY ix_attendance_section_date (section_ID, attendance_Date),
  FOREIGN KEY (student_ID, section_ID) REFERENCES Enrollment (student_ID, section_ID),
  FOREIGN KEY (marked_by) REFERENCES Faculty (user_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE Hold (
  hold_ID     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_ID  INT UNSIGNED NOT NULL,
  reason      VARCHAR(255) NOT NULL,
  placed_At   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  released_At TIMESTAMP NULL DEFAULT NULL,      -- NULL = still active
  KEY ix_hold_active (student_ID, released_At),
  FOREIGN KEY (student_ID) REFERENCES Student (user_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;