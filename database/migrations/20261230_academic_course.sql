CREATE TABLE IF NOT EXISTS NB_AcademicCourse (
  course_ID       INT UNSIGNED NOT NULL,
  version_Key     VARCHAR(255) NOT NULL,
  definition_JSON JSON NOT NULL,
  rule_JSON       JSON NULL,
  properties_JSON JSON NULL,
  PRIMARY KEY (course_ID),
  UNIQUE KEY uq_academic_course_version (version_Key),
  FOREIGN KEY (course_ID) REFERENCES Course (course_ID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
