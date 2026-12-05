CREATE DATABASE IF NOT EXISTS otp_app CHARACTER SET utf8mb4;
USE otp_app;

-- MEMORY engine: the table lives in RAM and empties when MySQL restarts.
CREATE TABLE IF NOT EXISTS otp_cache (
    mobile     CHAR(10)     NOT NULL PRIMARY KEY,
    otp_hash   VARCHAR(255) NOT NULL,
    ip         VARCHAR(45)  NOT NULL,
    sent_at    INT UNSIGNED NOT NULL,
    expires_at INT UNSIGNED NOT NULL,
    attempts   TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=MEMORY;
