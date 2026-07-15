<?php
if (!defined('SITE_URL')) {
    require_once dirname(__DIR__, 2) . '/includes/config.php';
}

$pageTitle = $pageTitle ?? 'Admin Panel';
$adminDisplayName = trim((string) (
    $_SESSION['admin_name']
    ?? $_SESSION['full_name']
    ?? 'Administrator'
));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - NaukriNotice Admin</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
        rel="stylesheet"
    >

    <style>
        :root {
            --admin-sidebar-width: 272px;
            --admin-brand: #7b1239;
            --admin-brand-dark: #5b0d2b;
            --admin-sidebar: #151824;
            --admin-sidebar-hover: #262b3c;
            --admin-page: #f4f6fa;
            --admin-card: #ffffff;
            --admin-border: #e1e6ef;
            --admin-text: #202534;
            --admin-muted: #6f7788;
            --admin-gold: #d4a72c;
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
            margin: 0;
        }

        body {
            overflow-x: hidden;
            color: var(--admin-text);
            background: var(--admin-page);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .admin-sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 1045;
            width: var(--admin-sidebar-width);
            overflow-y: auto;
            color: #fff;
            background: var(--admin-sidebar);
            box-shadow: 5px 0 22px rgba(15, 23, 42, .12);
        }

        .admin-brand {
            display: flex;
            align-items: center;
            min-height: 70px;
            padding: 15px 18px;
            border-bottom: 1px solid rgba(255,255,255,.09);
            font-size: 19px;
            font-weight: 800;
            letter-spacing: .1px;
        }

        .admin-brand-subtitle {
            display: block;
            margin-top: 2px;
            color: #9ca3b3;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: .45px;
            text-transform: uppercase;
        }

        .admin-sidebar nav {
            padding: 10px 0 28px;
        }

        .side-section-label {
            padding: 15px 18px 6px;
            color: #7f8799;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .75px;
            text-transform: uppercase;
        }

        .side-link,
        .side-toggle {
            display: flex;
            align-items: center;
            gap: 11px;
            width: 100%;
            min-height: 44px;
            margin: 0;
            padding: 10px 18px;
            border: 0;
            border-left: 4px solid transparent;
            border-radius: 0;
            color: #d7dbe5;
            background: transparent;
            font-size: 14px;
            line-height: 1.3;
            text-align: left;
            text-decoration: none;
            transition: background .18s ease, color .18s ease, border-color .18s ease;
        }

        .side-link i,
        .side-toggle i:first-child {
            flex: 0 0 20px;
            width: 20px;
            font-size: 16px;
            text-align: center;
        }

        .side-link:hover,
        .side-link.active,
        .side-toggle:hover,
        .side-toggle[aria-expanded="true"] {
            color: #fff;
            background: var(--admin-sidebar-hover);
            border-left-color: var(--admin-gold);
        }

        .side-sub {
            background: rgba(0,0,0,.14);
        }

        .side-sub .side-link {
            min-height: 38px;
            padding-top: 8px;
            padding-bottom: 8px;
            padding-left: 50px;
            border-left-width: 3px;
            font-size: 13px;
        }

        .side-toggle .bi-chevron-down {
            transition: transform .2s ease;
        }

        .side-toggle[aria-expanded="true"] .bi-chevron-down {
            transform: rotate(180deg);
        }

        .admin-main {
            width: calc(100% - var(--admin-sidebar-width));
            min-height: 100vh;
            margin-left: var(--admin-sidebar-width);
        }

        .admin-topbar {
            position: sticky;
            top: 0;
            z-index: 1035;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            min-height: 64px;
            padding: 10px 22px;
            background: rgba(255,255,255,.96);
            border-bottom: 1px solid var(--admin-border);
            box-shadow: 0 2px 8px rgba(15,23,42,.04);
            backdrop-filter: blur(8px);
        }

        .admin-page-title {
            min-width: 0;
            font-size: 17px;
            font-weight: 800;
        }

        .admin-user {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
            color: var(--admin-muted);
            font-size: 14px;
        }

        .admin-user span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .admin-content {
            width: 100%;
            padding: 24px;
        }

        .mobile-sidebar-btn {
            display: none;
        }

        .card,
        .form-section,
        .form-action-box {
            border-color: var(--admin-border) !important;
            border-radius: 12px !important;
            box-shadow: 0 5px 18px rgba(15,23,42,.055) !important;
        }

        .card-header {
            padding: 14px 17px;
            background: #fff;
            border-bottom-color: var(--admin-border);
            font-weight: 750;
        }

        .stat-card {
            height: 100%;
            overflow: hidden;
            border: 0 !important;
        }

        .stat-card .card-body {
            display: flex;
            align-items: center;
            gap: 14px;
            min-height: 116px;
            padding: 18px;
        }

        .stat-icon {
            display: inline-flex;
            flex: 0 0 50px;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border-radius: 14px;
            font-size: 22px;
        }

        .stat-number {
            margin: 0;
            font-size: 28px;
            font-weight: 850;
            line-height: 1;
        }

        .stat-label {
            margin-top: 5px;
            color: var(--admin-muted);
            font-size: 13px;
            font-weight: 650;
        }

        .quick-action {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 48px;
            padding: 11px 13px;
            color: var(--admin-text);
            background: #fff;
            border: 1px solid var(--admin-border);
            border-radius: 9px;
            font-weight: 650;
            text-decoration: none;
        }

        .quick-action:hover {
            color: var(--admin-brand);
            border-color: #c894a8;
            background: #fffafd;
        }

        .table-responsive {
            border-radius: 10px;
        }

        .table {
            margin-bottom: 0;
            vertical-align: middle;
        }

        .table > :not(caption) > * > * {
            padding: 12px 13px;
            border-color: var(--admin-border);
        }

        .table thead th {
            color: #596173;
            background: #f8fafc;
            font-size: 12px;
            letter-spacing: .2px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .form-section {
            margin-bottom: 20px !important;
            overflow: hidden !important;
            background: #fff !important;
        }

        .form-section-title {
            display: block !important;
            padding: 13px 18px !important;
            font-size: 18px !important;
            font-weight: 750 !important;
        }

        .form-section-body {
            padding: 20px !important;
        }

        .form-section-title.basic { color: #fff !important; background: #0d6efd !important; }
        .form-section-title.date { color: #fff !important; background: #198754 !important; }
        .form-section-title.vacancy { color: #fff !important; background: #6c757d !important; }
        .form-section-title.admit { color: #111 !important; background: #ffc107 !important; }
        .form-section-title.syllabus { color: #111 !important; background: #0dcaf0 !important; }
        .form-section-title.links { color: #fff !important; background: #dc3545 !important; }
        .form-section-title.content,
        .form-section-title.content-box { color: #fff !important; background: #6f42c1 !important; }
        .form-section-title.custom { color: #fff !important; background: #343a40 !important; }
        .form-section-title.answerkey { color: #fff !important; background: #fd7e14 !important; }
        .form-section-title.resultmodule { color: #fff !important; background: #20c997 !important; }

        .form-control,
        .form-select {
            border-color: #d9dee8;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #ad5576;
            box-shadow: 0 0 0 .2rem rgba(123,18,57,.12);
        }

        .btn-primary {
            background: var(--admin-brand);
            border-color: var(--admin-brand);
        }

        .btn-primary:hover,
        .btn-primary:focus {
            background: var(--admin-brand-dark);
            border-color: var(--admin-brand-dark);
        }

        .sidebar-backdrop {
            display: none;
        }

        @media (max-width: 991.98px) {
            .admin-sidebar {
                transform: translateX(-100%);
                transition: transform .22s ease;
            }

            .admin-sidebar.show {
                transform: translateX(0);
            }

            .admin-main {
                width: 100%;
                margin-left: 0;
            }

            .mobile-sidebar-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            .sidebar-backdrop.show {
                position: fixed;
                inset: 0;
                z-index: 1040;
                display: block;
                background: rgba(15,23,42,.48);
            }

            .admin-content {
                padding: 16px;
            }
        }

        @media (max-width: 575.98px) {
            .admin-topbar {
                min-height: 58px;
                padding: 9px 12px;
            }

            .admin-user {
                max-width: 42%;
                font-size: 12px;
            }

            .admin-page-title {
                font-size: 15px;
            }

            .admin-content {
                padding: 12px;
            }

            .stat-card .card-body {
                min-height: 96px;
                padding: 13px;
            }

            .stat-icon {
                flex-basis: 42px;
                width: 42px;
                height: 42px;
                font-size: 18px;
            }

            .stat-number {
                font-size: 22px;
            }
        }
    </style>
</head>
<body>
