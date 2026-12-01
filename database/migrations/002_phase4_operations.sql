CREATE TABLE IF NOT EXISTS adviser_students (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    adviser_user_id BIGINT UNSIGNED NOT NULL,
    student_profile_id BIGINT UNSIGNED NOT NULL,
    assigned_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_adviser_students_student (student_profile_id),
    KEY idx_adviser_students_adviser (adviser_user_id),
    KEY idx_adviser_students_assigned_by (assigned_by),
    CONSTRAINT fk_adviser_students_adviser FOREIGN KEY (adviser_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_adviser_students_student FOREIGN KEY (student_profile_id) REFERENCES student_profiles(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_adviser_students_assigned_by FOREIGN KEY (assigned_by) REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
