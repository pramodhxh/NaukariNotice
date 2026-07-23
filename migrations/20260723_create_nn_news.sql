-- NN News: articles, categories, likes, moderated comments and subscribers.
-- Safe to import once through phpMyAdmin after deploying the PHP files.

CREATE TABLE IF NOT EXISTS nn_news_categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    icon VARCHAR(80) NOT NULL DEFAULT 'bi-newspaper',
    color VARCHAR(20) NOT NULL DEFAULT '#0b3b70',
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nn_news_category_slug (slug),
    KEY idx_nn_news_category_active_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nn_news_posts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL,
    excerpt TEXT NULL,
    content LONGTEXT NOT NULL,
    featured_image VARCHAR(255) NULL,
    featured_image_alt VARCHAR(255) NULL,
    gallery_images LONGTEXT NULL,
    video_type ENUM('none','upload','youtube') NOT NULL DEFAULT 'none',
    video_url VARCHAR(500) NULL,
    author_name VARCHAR(120) NOT NULL DEFAULT 'NaukariNotice Editorial Team',
    seo_title VARCHAR(255) NULL,
    seo_description VARCHAR(320) NULL,
    publication_status ENUM('draft','published') NOT NULL DEFAULT 'draft',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    allow_comments TINYINT(1) NOT NULL DEFAULT 1,
    view_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nn_news_post_slug (slug),
    KEY idx_nn_news_post_public (publication_status, published_at),
    KEY idx_nn_news_post_featured (is_featured, publication_status, published_at),
    KEY idx_nn_news_post_category (category_id, publication_status, published_at),
    CONSTRAINT fk_nn_news_post_category
        FOREIGN KEY (category_id) REFERENCES nn_news_categories(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nn_news_likes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    post_id BIGINT UNSIGNED NOT NULL,
    visitor_hash CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nn_news_like_visitor (post_id, visitor_hash),
    KEY idx_nn_news_like_post (post_id),
    CONSTRAINT fk_nn_news_like_post
        FOREIGN KEY (post_id) REFERENCES nn_news_posts(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nn_news_comments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    post_id BIGINT UNSIGNED NOT NULL,
    parent_id BIGINT UNSIGNED NULL,
    commenter_name VARCHAR(120) NOT NULL,
    commenter_email VARCHAR(190) NOT NULL,
    comment_text TEXT NOT NULL,
    visitor_hash CHAR(64) NOT NULL,
    status ENUM('pending','approved','spam') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_nn_news_comment_public (post_id, status, created_at),
    KEY idx_nn_news_comment_moderation (status, created_at),
    CONSTRAINT fk_nn_news_comment_post
        FOREIGN KEY (post_id) REFERENCES nn_news_posts(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_nn_news_comment_parent
        FOREIGN KEY (parent_id) REFERENCES nn_news_comments(id)
        ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS nn_news_subscribers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    email VARCHAR(190) NOT NULL,
    status ENUM('active','unsubscribed') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_nn_news_subscriber_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO nn_news_categories (name, slug, icon, color, sort_order)
VALUES
    ('Career News', 'career-news', 'bi-briefcase-fill', '#0b3b70', 10),
    ('Hot Topics', 'hot-topics', 'bi-fire', '#dc2626', 20),
    ('Emerging Technology', 'emerging-technology', 'bi-cpu-fill', '#2563eb', 30),
    ('Education', 'education', 'bi-mortarboard-fill', '#0f8b8d', 40),
    ('Government Updates', 'government-updates', 'bi-bank2', '#173b67', 50)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    icon = VALUES(icon),
    color = VALUES(color),
    sort_order = VALUES(sort_order),
    is_active = 1;
