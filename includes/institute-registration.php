<?php
if (!function_exists('nnEnsureInstituteRegistrationTable')) {
    function nnEnsureInstituteRegistrationTable(mysqli $conn): void
    {
        $sql = "CREATE TABLE IF NOT EXISTS institute_registration_requests (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            request_code VARCHAR(40) NOT NULL,
            institute_name VARCHAR(200) NOT NULL,
            institute_type VARCHAR(80) NOT NULL DEFAULT 'Other',
            address TEXT NOT NULL,
            state VARCHAR(100) NOT NULL DEFAULT '',
            district VARCHAR(120) NOT NULL DEFAULT '',
            pincode VARCHAR(10) NOT NULL DEFAULT '',
            website VARCHAR(255) NOT NULL DEFAULT '',
            contact_person VARCHAR(150) NOT NULL,
            designation VARCHAR(120) NOT NULL DEFAULT '',
            mobile VARCHAR(20) NOT NULL,
            alternate_mobile VARCHAR(20) NOT NULL DEFAULT '',
            email VARCHAR(190) NOT NULL,
            whatsapp VARCHAR(20) NOT NULL DEFAULT '',
            student_count INT UNSIGNED NOT NULL DEFAULT 0,
            subjects TEXT NOT NULL,
            question_paper_details TEXT NOT NULL,
            preferred_language VARCHAR(30) NOT NULL DEFAULT 'Bilingual',
            expected_tests SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            expected_start_date DATE NULL,
            additional_requirements TEXT NULL,
            formalities_accepted TINYINT(1) NOT NULL DEFAULT 0,
            information_confirmed TINYINT(1) NOT NULL DEFAULT 0,
            authorised_confirmed TINYINT(1) NOT NULL DEFAULT 0,
            contact_consent TINYINT(1) NOT NULL DEFAULT 0,
            terms_accepted TINYINT(1) NOT NULL DEFAULT 0,
            status ENUM('pending','under_review','more_info','approved','rejected','account_created') NOT NULL DEFAULT 'pending',
            admin_notes TEXT NULL,
            approved_institute_id INT UNSIGNED NULL,
            reviewed_at DATETIME NULL,
            created_ip VARCHAR(45) NOT NULL DEFAULT '',
            user_agent VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_institute_registration_request_code (request_code),
            KEY idx_institute_registration_status_created (status, created_at),
            KEY idx_institute_registration_mobile (mobile),
            KEY idx_institute_registration_email (email),
            KEY idx_institute_registration_institute (approved_institute_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $conn->query($sql);
    }
}

if (!function_exists('nnInstituteRegistrationH')) {
    function nnInstituteRegistrationH($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('nnInstituteRegistrationStatusLabel')) {
    function nnInstituteRegistrationStatusLabel(string $status): string
    {
        return [
            'pending' => 'Pending Verification',
            'under_review' => 'Under Review',
            'more_info' => 'More Information Required',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'account_created' => 'Institute Account Created',
        ][$status] ?? ucfirst(str_replace('_', ' ', $status));
    }
}

if (!function_exists('nnInstituteRegistrationStatusClass')) {
    function nnInstituteRegistrationStatusClass(string $status): string
    {
        return [
            'pending' => 'warning text-dark',
            'under_review' => 'info text-dark',
            'more_info' => 'primary',
            'approved' => 'success',
            'rejected' => 'danger',
            'account_created' => 'dark',
        ][$status] ?? 'secondary';
    }
}

if (!function_exists('nnInstituteRegistrationCode')) {
    function nnInstituteRegistrationCode(int $id): string
    {
        return 'NN-INS-' . date('Ymd') . '-' . str_pad((string)$id, 5, '0', STR_PAD_LEFT);
    }
}
