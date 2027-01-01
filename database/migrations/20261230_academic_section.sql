CREATE TABLE IF NOT EXISTS NB_AcademicSection (
  CRN             INT UNSIGNED NOT NULL,
  official_CRN    INT UNSIGNED NULL,
  source_Section  VARCHAR(255) NOT NULL,
  source_Term     VARCHAR(6) NOT NULL,
  delivery_Group  VARCHAR(255) NULL,
  source_JSON     JSON NOT NULL,
  PRIMARY KEY (CRN),
  UNIQUE KEY uq_academic_section_official_crn (official_CRN),
  FOREIGN KEY (CRN) REFERENCES Course_Section (CRN)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
