-- DEVELOPMENT ONLY. Load once, after schema.sql, into an empty database.
INSERT INTO Department VALUES (1,'CSC','Computer Science'),(2,'MAT','Mathematics');

INSERT INTO User (user_ID,first_Name,last_Name,user_Type) VALUES
 (1001,'Sam','Student','Student'),(1002,'Alex','Nguyen','Student'),
 (1003,'Jordan','Patel','Student'),(1004,'Taylor','Rivera','Student'),
 (2001,'Fran','Faculty','Faculty'),(3001,'Morgan','Admin','Admin'),
 (4001,'Taylor','Statistics','StatStaff');
INSERT INTO Student (user_ID,department_ID) VALUES (1001,1),(1002,1),(1003,1),(1004,1);
INSERT INTO Faculty VALUES (2001,1);
INSERT INTO Admin VALUES (3001,'Read-Only');
INSERT INTO Stat_Dept_Member VALUES (4001);
-- '!' is not a usable password. To sign in, generate a hash with
--   php -r "echo password_hash('choose-a-password', PASSWORD_DEFAULT);"
-- and put it in Login.user_Password for this account.
INSERT INTO Login (user_ID,user_Email,user_Password,user_Type)
 VALUES
 (1001,'sam@example.edu','!','Student'),
 (1002,'alex.nguyen@merivale.example','$2y$10$qaSb18ySCwpUkxMovjQTpO36JVk9ohSyZGq6862jQhbWN9U9mbFnC','Student'),
 (1003,'jordan.patel@merivale.example','$2y$10$qsVckVpfLqFBx3hEohFZe.qHbtu7pFiQ.kwsn0JwFQc38E6ozzxIS','Student'),
 (1004,'taylor.rivera@merivale.example','$2y$10$D6RmiFhnf6YR.MeRp.477.zGHd4LE/sX4h7GRLnpFdx7RhqIQUVQW','Student'),
 (2001,'dispatcher_one@merivale.example','$2y$10$u0yKeDFRIgTVPoZLKGlzz.3TLkUPpbxzX6c20BCaQ8Z8Wj7Jc1Oba','Faculty'),
 (3001,'admin_one@merivale.example','$2y$10$JNfKoUSLnQOj2QnIIkn9yeKvnjnJ9wHycjt1ebwFq7tgYWvS6QISK','Admin'),
 (4001,'statistics_one@merivale.example','$2y$10$KDKr.N2NUjqThrUeIuKwhOY7Tvzl/rZjmXHj4Ee6.C4glW7SICqK2','StatStaff');

INSERT INTO Term VALUES (1,'Fall 2026','2026-09-01','2026-12-18','2026-04-01','2026-09-08','2026-09-15'),
 (2,'Spring 2027','2027-01-25','2027-05-14','2026-11-01','2027-01-29 23:59','2027-02-05 23:59');

INSERT INTO Course (course_ID,department_ID,course_Number,title,credits) VALUES
 (1,1,'101','Intro to Programming',3),(2,1,'201','Data Structures',3),
 (3,2,'151','Calculus I',4),(4,1,'301','Databases',3);
INSERT INTO Course_Prerequisite VALUES (2,1,'C'),(4,2,'C');

INSERT INTO Room VALUES (1,'Science Hall','101',30),(2,'Science Hall','204',25);
INSERT INTO Section (section_ID,course_ID,term_ID,section_Number,faculty_ID,capacity) VALUES
 (1,1,1,'01',2001,30),(2,2,2,'01',2001,25),(3,3,2,'01',NULL,30),(4,4,2,'01',2001,25);
INSERT INTO Section_Meeting (section_ID,day_Of_Week,start_Time,end_Time,room_ID) VALUES
 (2,'Mon','10:00','11:15',2),(2,'Wed','10:00','11:15',2),
 (3,'Mon','11:00','12:15',1),(3,'Wed','11:00','12:15',1),
 (4,'Tue','13:00','14:15',2),(4,'Thu','13:00','14:15',2);

-- Sam passed CSC 101, so CSC 201 is allowed and CSC 301 is not.
INSERT INTO Enrollment (student_ID,section_ID,status,grade) VALUES (1001,1,'Completed','B');