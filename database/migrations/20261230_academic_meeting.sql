CREATE TABLE IF NOT EXISTS NB_AcademicMeeting (
  CRN           INT UNSIGNED NOT NULL,
  ordinal       INT UNSIGNED NOT NULL,
  day_Of_Week   VARCHAR(20) NOT NULL,
  start_Time    TIME NOT NULL,
  end_Time      TIME NOT NULL,
  start_Date    DATE NOT NULL,
  end_Date      DATE NOT NULL,
  PRIMARY KEY (CRN, ordinal),
  KEY ix_academic_meeting_dates (start_Date, end_Date),
  FOREIGN KEY (CRN) REFERENCES NB_AcademicSection (CRN)
    ON DELETE CASCADE,
  CHECK (end_Time > start_Time),
  CHECK (end_Date >= start_Date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
