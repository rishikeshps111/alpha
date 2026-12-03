-- Run once on the production database if the Laravel migration is not being run.
-- Do not run this script after the Laravel migration; it creates the same schema.

CREATE TABLE registration_user_groups (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    sort_order TINYINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NULL DEFAULT NULL,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY registration_user_groups_name_unique (name),
    UNIQUE KEY registration_user_groups_sort_order_unique (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO registration_user_groups (name, sort_order, created_at, updated_at) VALUES
    ('User 1', 1, NOW(), NOW()),
    ('User 2', 2, NOW(), NOW()),
    ('User 3', 3, NOW(), NOW()),
    ('User 4', 4, NOW(), NOW()),
    ('User 5', 5, NOW(), NOW()),
    ('User 6', 6, NOW(), NOW());

ALTER TABLE registration_applications
    ADD COLUMN registration_user_group_id BIGINT UNSIGNED NULL AFTER language_id,
    ADD INDEX registration_applications_user_group_index (registration_user_group_id),
    ADD CONSTRAINT registration_applications_user_group_foreign
        FOREIGN KEY (registration_user_group_id)
        REFERENCES registration_user_groups (id)
        ON DELETE SET NULL;
