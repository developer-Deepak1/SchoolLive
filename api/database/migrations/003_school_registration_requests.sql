CREATE TABLE IF NOT EXISTS Tx_SchoolRegistrationRequests (
    RequestID BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    SchoolName VARCHAR(150) NOT NULL,
    ContactName VARCHAR(100) NOT NULL,
    Email VARCHAR(254) NOT NULL,
    Phone VARCHAR(25) NOT NULL,
    City VARCHAR(100) NOT NULL DEFAULT '',
    CreatedAt BIGINT NOT NULL,
    ReviewedAt BIGINT NULL,
    INDEX ix_registration_pending (ReviewedAt, RequestID)
);
