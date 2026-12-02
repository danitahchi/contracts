-- Contracts manager schema (MySQL 5.7+ / MariaDB 10.3+)
CREATE DATABASE IF NOT EXISTS contracts CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE contracts;

CREATE TABLE IF NOT EXISTS contracts (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title               VARCHAR(255)  NOT NULL,
    counterparty        VARCHAR(255)  NOT NULL,
    contract_type       VARCHAR(100)  NOT NULL DEFAULT '',
    owner               VARCHAR(255)  NOT NULL DEFAULT '',
    value               DECIMAL(15,2) NULL,
    currency            CHAR(3)       NOT NULL DEFAULT 'USD',
    start_date          DATE          NULL,
    end_date            DATE          NULL,
    notice_days         SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    auto_renew          TINYINT(1)    NOT NULL DEFAULT 0,
    status              ENUM('draft','active','expired','terminated') NOT NULL DEFAULT 'draft',
    notes               TEXT          NULL,
    created_at          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_end_date (end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
