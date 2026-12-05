CREATE DATABASE IF NOT EXISTS otp_portal
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE otp_portal;

CREATE TABLE IF NOT EXISTS verified_numbers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  mobile CHAR(10) NOT NULL,
  verified_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_verified_numbers_mobile (mobile),
  KEY idx_verified_numbers_verified_at (verified_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS otp_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  mobile CHAR(10) NOT NULL,
  status VARCHAR(16) NOT NULL,
  provider_response_code VARCHAR(64) NOT NULL,
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_otp_logs_mobile_created (mobile, created_at),
  KEY idx_otp_logs_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS otp_rate_limits (
  scope VARCHAR(8) NOT NULL,
  subject_hash CHAR(64) NOT NULL,
  window_started_at BIGINT UNSIGNED NOT NULL,
  request_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (scope, subject_hash),
  KEY idx_otp_rate_limits_window (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
