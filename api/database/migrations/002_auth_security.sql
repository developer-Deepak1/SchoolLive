CREATE TABLE IF NOT EXISTS Tx_AuthSessions (
    SessionID CHAR(64) PRIMARY KEY,
    UserID BIGINT NOT NULL,
    RefreshHash CHAR(64) NOT NULL,
    ExpiresAt BIGINT NOT NULL,
    RevokedAt BIGINT NULL,
    CreatedAt BIGINT NOT NULL,
    INDEX ix_auth_session_user (UserID),
    FOREIGN KEY (UserID) REFERENCES Tx_Users(UserID) ON DELETE CASCADE
);
CREATE TABLE IF NOT EXISTS Tx_LoginAttempts (
    Bucket CHAR(64) NOT NULL,
    WindowStart BIGINT NOT NULL,
    Attempts INT NOT NULL,
    PRIMARY KEY (Bucket, WindowStart),
    INDEX ix_login_window (WindowStart)
);
CREATE TABLE IF NOT EXISTS Tx_TemporaryCredentials (
    UserID BIGINT PRIMARY KEY,
    ExpiresAt BIGINT NOT NULL,
    FOREIGN KEY (UserID) REFERENCES Tx_Users(UserID) ON DELETE CASCADE
);
