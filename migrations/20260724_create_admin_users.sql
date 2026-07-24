-- Separate managed administrator accounts from the legacy admins table.
-- Existing administrators are copied once so the current login continues to work.

CREATE TABLE IF NOT EXISTS admin_users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin', 'editor') NOT NULL DEFAULT 'admin',
    status TINYINT(1) NOT NULL DEFAULT 1,
    last_login_at DATETIME NULL,
    created_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_admin_users_username (username),
    KEY idx_admin_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admin_users (
    full_name,
    username,
    password_hash,
    role,
    status,
    last_login_at,
    created_at,
    updated_at
)
SELECT
    COALESCE(NULLIF(full_name, ''), username),
    username,
    password,
    CASE
        WHEN role IN ('super_admin', 'admin', 'editor') THEN role
        ELSE 'super_admin'
    END,
    CASE WHEN status = 1 THEN 1 ELSE 0 END,
    last_login,
    NOW(),
    NOW()
FROM admins
WHERE username IS NOT NULL
  AND username <> ''
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name),
    password_hash = VALUES(password_hash),
    role = VALUES(role),
    status = VALUES(status),
    last_login_at = COALESCE(VALUES(last_login_at), last_login_at);

-- Bootstrap safety: if no Super Admin exists after migration, promote the
-- oldest active managed administrator. This keeps existing installations
-- accessible without changing or deleting the legacy admins table.
UPDATE admin_users
SET role = 'super_admin'
WHERE id = (
    SELECT selected_id
    FROM (
        SELECT MIN(id) AS selected_id
        FROM admin_users
        WHERE status = 1
          AND NOT EXISTS (
              SELECT 1
              FROM admin_users
              WHERE role = 'super_admin'
                AND status = 1
          )
    ) AS bootstrap_admin
)
AND status = 1;