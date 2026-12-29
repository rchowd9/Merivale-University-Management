CREATE TABLE IF NOT EXISTS NB_AccountAccess (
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
