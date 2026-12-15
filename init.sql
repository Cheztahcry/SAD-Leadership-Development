-- ============================================================================
-- LEADERSHIP DEVELOPMENT & CHURCH MANAGEMENT DATABASE SCHEMA
-- ============================================================================
-- Sections:
--   1. Tables (Dependency Order: 1.1 – 1.14)
--   2. Indexes (Read & Foreign-Key Optimization: 2.1 – 2.11)
--   3. Stored Functions (Write & Workflow Routines: 3.1 – 3.13)
--   4. Database Triggers (Audit Logging & Auto-Graduation: 4.1 – 4.2)
--   5. Role-Based Access Control (CREATE ROLE, GRANT, REVOKE: 5.1 – 5.4)
--   6. Bulk Data Generation via generate_series() (1,000,000+ Rows: 6.1)
-- ============================================================================


-- ============================================================================
-- 1. TABLES (Dependency Order)
-- ============================================================================

-- [1.1] Admin
CREATE TABLE IF NOT EXISTS admin (
    admin_id      SERIAL PRIMARY KEY,
    first_name    VARCHAR(50)  NOT NULL,
    last_name     VARCHAR(50)  NOT NULL,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- [1.2] Network Leaders
CREATE TABLE IF NOT EXISTS network_leaders (
    leader_id  SERIAL PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name  VARCHAR(50) NOT NULL
);

-- [1.3] Members
CREATE TABLE IF NOT EXISTS members (
    member_id     SERIAL PRIMARY KEY,
    leader_id     INT,
    first_name    VARCHAR(50)  NOT NULL,
    middle_name   VARCHAR(50),
    last_name     VARCHAR(50)  NOT NULL,
    gender        VARCHAR(20)  NOT NULL,
    birthday      DATE         NOT NULL,
    cell_leader   VARCHAR(100),
    community     VARCHAR(100),
    phone         VARCHAR(30),
    messenger     VARCHAR(255),
    email         VARCHAR(150),
    registered_at DATE         NOT NULL DEFAULT CURRENT_DATE,
    status        VARCHAR(20)  NOT NULL DEFAULT 'Pending',
    reviewed_at   TIMESTAMP,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_member_network_leader
        FOREIGN KEY (leader_id)
        REFERENCES network_leaders(leader_id)
        ON UPDATE CASCADE
        ON DELETE SET NULL,

    CONSTRAINT chk_member_gender
        CHECK (gender IN ('Male', 'Female', 'M', 'F')),

    CONSTRAINT chk_member_status
        CHECK (status IN ('Pending', 'Approved', 'Rejected'))
);

-- [1.4] Events
CREATE TABLE IF NOT EXISTS events (
    event_id   SERIAL PRIMARY KEY,
    title      VARCHAR(150) NOT NULL,
    date       DATE         NOT NULL,
    time       TIME         NOT NULL,
    place      VARCHAR(150) NOT NULL,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- [1.5] Teachers
CREATE TABLE IF NOT EXISTS teachers (
    teacher_id SERIAL PRIMARY KEY,
    first_name VARCHAR(50) NOT NULL,
    last_name  VARCHAR(50) NOT NULL
);

-- [1.6] Lessons
CREATE TABLE IF NOT EXISTS lessons (
    lesson_id    SERIAL PRIMARY KEY,
    lesson_no    INT          NOT NULL UNIQUE,
    lesson_title VARCHAR(100) NOT NULL
);

-- [1.7] Batches
CREATE TABLE IF NOT EXISTS batches (
    batch_id           SERIAL PRIMARY KEY,
    batch_name         VARCHAR(100) NOT NULL,
    ld_level_no        INT          NOT NULL,
    is_enrollment_open BOOLEAN      DEFAULT FALSE
);

-- [1.8] Students
CREATE TABLE IF NOT EXISTS students (
    student_id  SERIAL PRIMARY KEY,
    leader_id   INT         NOT NULL,
    first_name  VARCHAR(50) NOT NULL,
    last_name   VARCHAR(50) NOT NULL,
    gender      VARCHAR(20) NOT NULL,
    enrolled_at TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_student_leader
        FOREIGN KEY (leader_id)
        REFERENCES network_leaders(leader_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
);

-- [1.9] Enrollments
CREATE TABLE IF NOT EXISTS enrollments (
    enrollment_id   SERIAL PRIMARY KEY,
    student_id      INT         NOT NULL,
    batch_id        INT         NOT NULL,
    status          VARCHAR(20) NOT NULL DEFAULT 'Active',
    graduation_date DATE,

    CONSTRAINT fk_enrollment_student
        FOREIGN KEY (student_id)
        REFERENCES students(student_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_enrollment_batch
        FOREIGN KEY (batch_id)
        REFERENCES batches(batch_id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_enrollment_status
        CHECK (status IN ('Active', 'Incomplete', 'Dropped', 'Graduated')),

    CONSTRAINT uq_student_batch
        UNIQUE (student_id, batch_id)
);

-- [1.10] Class Sessions
CREATE TABLE IF NOT EXISTS class_sessions (
    class_id      SERIAL PRIMARY KEY,
    teacher_id    INT         NOT NULL,
    lesson_id     INT         NOT NULL,
    batch_id      INT         NOT NULL,
    class_date    DATE        NOT NULL,
    delivery_mode VARCHAR(20) NOT NULL,
    room_type     VARCHAR(100),

    CONSTRAINT fk_class_teacher
        FOREIGN KEY (teacher_id)
        REFERENCES teachers(teacher_id),

    CONSTRAINT fk_class_lesson
        FOREIGN KEY (lesson_id)
        REFERENCES lessons(lesson_id),

    CONSTRAINT fk_class_batch
        FOREIGN KEY (batch_id)
        REFERENCES batches(batch_id),

    CONSTRAINT chk_delivery_mode
        CHECK (delivery_mode IN ('Onsite', 'Online'))
);

-- [1.11] Student Attendance
CREATE TABLE IF NOT EXISTS student_attendance (
    attendance_id SERIAL PRIMARY KEY,
    class_id      INT     NOT NULL,
    enrollment_id INT     NOT NULL,
    is_present    BOOLEAN NOT NULL,

    CONSTRAINT fk_attendance_class
        FOREIGN KEY (class_id)
        REFERENCES class_sessions(class_id),

    CONSTRAINT fk_attendance_enrollment
        FOREIGN KEY (enrollment_id)
        REFERENCES enrollments(enrollment_id),

    CONSTRAINT uq_class_enrollment
        UNIQUE (class_id, enrollment_id)
);

-- [1.12] Feedback
CREATE TABLE IF NOT EXISTS feedback (
    feedback_id     SERIAL PRIMARY KEY,
    feedback_type   VARCHAR(50)  NOT NULL,
    first_name      VARCHAR(100) NOT NULL,
    last_name       VARCHAR(100) NOT NULL,
    email           VARCHAR(160),
    section         VARCHAR(100) NOT NULL,
    message         TEXT         NOT NULL,
    attachment_path VARCHAR(255),
    is_read         BOOLEAN      NOT NULL DEFAULT FALSE,
    submitted_at    TIMESTAMPTZ  NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- [1.13] Member Attendance (Daily Ministry Checklist)
CREATE TABLE IF NOT EXISTS member_attendance (
    attendance_id   SERIAL PRIMARY KEY,
    attendance_date DATE      NOT NULL,
    member_id       INT       NOT NULL,
    recorded_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_member_attendance_member
        FOREIGN KEY (member_id)
        REFERENCES members(member_id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT uq_member_attendance_date
        UNIQUE (attendance_date, member_id)
);

-- [1.14] Audit Logs (Trigger-Populated Security & Change Trail)
CREATE TABLE IF NOT EXISTS audit_logs (
    audit_id   BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    table_name VARCHAR(64) NOT NULL,
    operation  VARCHAR(10) NOT NULL,
    record_id  TEXT,
    old_data   JSONB,
    new_data   JSONB,
    changed_by NAME        NOT NULL DEFAULT CURRENT_USER,
    changed_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP
);


-- ============================================================================
-- 2. INDEXES (Read & Foreign-Key Optimization)
-- ============================================================================

-- [2.1] Network Leaders & Teachers
CREATE INDEX IF NOT EXISTS idx_network_leaders_name
    ON network_leaders (last_name ASC, first_name ASC);

CREATE INDEX IF NOT EXISTS idx_teachers_name
    ON teachers (last_name ASC, first_name ASC);

-- [2.2] Members
CREATE INDEX IF NOT EXISTS idx_members_status_created
    ON members (status, created_at ASC, member_id ASC);

CREATE INDEX IF NOT EXISTS idx_members_status_registered
    ON members (status, registered_at DESC, member_id DESC);

CREATE INDEX IF NOT EXISTS idx_members_name
    ON members (last_name ASC, first_name ASC);

CREATE INDEX IF NOT EXISTS idx_members_leader_id
    ON members (leader_id);

CREATE INDEX IF NOT EXISTS idx_members_community
    ON members (community);

CREATE INDEX IF NOT EXISTS idx_members_cell_leader
    ON members (cell_leader);

-- [2.3] Events
CREATE INDEX IF NOT EXISTS idx_events_date_time
    ON events (date ASC, time ASC, event_id ASC);

-- [2.4] Lessons & Batches
CREATE INDEX IF NOT EXISTS idx_lessons_no
    ON lessons (lesson_no ASC);

CREATE INDEX IF NOT EXISTS idx_batches_open_id
    ON batches (is_enrollment_open DESC, batch_id ASC);

CREATE INDEX IF NOT EXISTS idx_batches_level_no
    ON batches (ld_level_no ASC, batch_id ASC);

-- [2.5] Students
CREATE INDEX IF NOT EXISTS idx_students_name
    ON students (last_name ASC, first_name ASC);

CREATE INDEX IF NOT EXISTS idx_students_leader_id
    ON students (leader_id);

-- [2.6] Enrollments
CREATE INDEX IF NOT EXISTS idx_enrollments_batch_status
    ON enrollments (batch_id, status);

CREATE INDEX IF NOT EXISTS idx_enrollments_student_id
    ON enrollments (student_id);

-- [2.7] Class Sessions
CREATE INDEX IF NOT EXISTS idx_class_sessions_date
    ON class_sessions (class_date ASC, class_id ASC);

CREATE INDEX IF NOT EXISTS idx_class_sessions_batch_lesson
    ON class_sessions (batch_id, lesson_id);

CREATE INDEX IF NOT EXISTS idx_class_sessions_teacher_id
    ON class_sessions (teacher_id);

CREATE INDEX IF NOT EXISTS idx_class_sessions_lesson_id
    ON class_sessions (lesson_id);

-- [2.8] Student Attendance
CREATE INDEX IF NOT EXISTS idx_student_attendance_class_id
    ON student_attendance (class_id);

CREATE INDEX IF NOT EXISTS idx_student_attendance_enrollment_id
    ON student_attendance (enrollment_id);

-- [2.9] Feedback
CREATE INDEX IF NOT EXISTS idx_feedback_submitted_at
    ON feedback (submitted_at DESC);

CREATE INDEX IF NOT EXISTS idx_feedback_is_read
    ON feedback (is_read);

CREATE INDEX IF NOT EXISTS idx_feedback_type
    ON feedback (feedback_type);

-- [2.10] Member Attendance
CREATE INDEX IF NOT EXISTS idx_member_attendance_date
    ON member_attendance (attendance_date);

-- [2.11] Audit Logs
CREATE INDEX IF NOT EXISTS idx_audit_logs_table_changed
    ON audit_logs (table_name, changed_at DESC);


-- ============================================================================
-- 3. STORED FUNCTIONS (Write & Workflow Routines)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- [3.1] Admin Authentication
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION admin_signup(
    p_first_name    VARCHAR,
    p_last_name     VARCHAR,
    p_username      VARCHAR,
    p_password_hash VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO admin (first_name, last_name, username, password_hash, created_at)
    VALUES (p_first_name, p_last_name, p_username, p_password_hash, CURRENT_TIMESTAMP);
END;
$$;

CREATE OR REPLACE FUNCTION admin_signin(
    p_username VARCHAR
)
RETURNS TABLE (
    admin_id      INT,
    first_name    VARCHAR,
    last_name     VARCHAR,
    username      VARCHAR,
    password_hash VARCHAR
)
LANGUAGE plpgsql
AS $$
BEGIN
    RETURN QUERY
    SELECT a.admin_id, a.first_name, a.last_name, a.username, a.password_hash
    FROM admin a
    WHERE a.username = p_username;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.2] Network Leaders
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION register_network_leader(
    p_first_name VARCHAR,
    p_last_name  VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO network_leaders (first_name, last_name)
    VALUES (p_first_name, p_last_name);
END;
$$;

CREATE OR REPLACE FUNCTION update_network_leader(
    p_leader_id  INT,
    p_first_name VARCHAR,
    p_last_name  VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE network_leaders
    SET first_name = p_first_name,
        last_name  = p_last_name
    WHERE leader_id = p_leader_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_network_leader(p_leader_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM network_leaders
    WHERE leader_id = p_leader_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.3] Members
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION register_member(
    p_first_name    VARCHAR,
    p_middle_name   VARCHAR,
    p_last_name     VARCHAR,
    p_gender        VARCHAR,
    p_birthday      DATE,
    p_cell_leader   VARCHAR,
    p_leader_id     INT,
    p_community     VARCHAR,
    p_phone         VARCHAR,
    p_messenger     VARCHAR,
    p_email         VARCHAR,
    p_registered_at DATE DEFAULT CURRENT_DATE
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO members (
        first_name,
        middle_name,
        last_name,
        gender,
        birthday,
        cell_leader,
        leader_id,
        community,
        phone,
        messenger,
        email,
        registered_at,
        status
    )
    VALUES (
        p_first_name,
        NULLIF(TRIM(p_middle_name), ''),
        p_last_name,
        p_gender,
        p_birthday,
        NULLIF(TRIM(p_cell_leader), ''),
        p_leader_id,
        NULLIF(TRIM(p_community), ''),
        NULLIF(TRIM(p_phone), ''),
        NULLIF(TRIM(p_messenger), ''),
        NULLIF(TRIM(p_email), ''),
        COALESCE(p_registered_at, CURRENT_DATE),
        'Pending'
    );
END;
$$;

CREATE OR REPLACE FUNCTION approve_member(p_member_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE members
    SET status      = 'Approved',
        reviewed_at = CURRENT_TIMESTAMP
    WHERE member_id = p_member_id
      AND status = 'Pending';
END;
$$;

CREATE OR REPLACE FUNCTION reject_member(p_member_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE members
    SET status      = 'Rejected',
        reviewed_at = CURRENT_TIMESTAMP
    WHERE member_id = p_member_id
      AND status = 'Pending';
END;
$$;

CREATE OR REPLACE FUNCTION update_member(
    p_member_id     INT,
    p_first_name    VARCHAR,
    p_middle_name   VARCHAR,
    p_last_name     VARCHAR,
    p_gender        VARCHAR,
    p_birthday      DATE,
    p_cell_leader   VARCHAR,
    p_leader_id     INT,
    p_community     VARCHAR,
    p_phone         VARCHAR,
    p_messenger     VARCHAR,
    p_email         VARCHAR,
    p_registered_at DATE
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE members
    SET first_name    = p_first_name,
        middle_name   = NULLIF(TRIM(p_middle_name), ''),
        last_name     = p_last_name,
        gender        = p_gender,
        birthday      = p_birthday,
        cell_leader   = NULLIF(TRIM(p_cell_leader), ''),
        leader_id     = p_leader_id,
        community     = NULLIF(TRIM(p_community), ''),
        phone         = NULLIF(TRIM(p_phone), ''),
        messenger     = NULLIF(TRIM(p_messenger), ''),
        email         = NULLIF(TRIM(p_email), ''),
        registered_at = COALESCE(p_registered_at, registered_at)
    WHERE member_id = p_member_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_member(p_member_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM members
    WHERE member_id = p_member_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.4] Events
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION create_event(
    p_title VARCHAR,
    p_date  DATE,
    p_time  TIME,
    p_place VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO events (title, date, time, place)
    VALUES (p_title, p_date, p_time, p_place);
END;
$$;

CREATE OR REPLACE FUNCTION update_event(
    p_event_id INT,
    p_title    VARCHAR,
    p_date     DATE,
    p_time     TIME,
    p_place    VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE events
    SET title = p_title,
        date  = p_date,
        time  = p_time,
        place = p_place
    WHERE event_id = p_event_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_event(p_event_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM events
    WHERE event_id = p_event_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.5] Teachers
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION register_teacher(
    p_first_name VARCHAR,
    p_last_name  VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO teachers (first_name, last_name)
    VALUES (p_first_name, p_last_name);
END;
$$;

CREATE OR REPLACE FUNCTION update_teacher(
    p_teacher_id INT,
    p_first_name VARCHAR,
    p_last_name  VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE teachers
    SET first_name = p_first_name,
        last_name  = p_last_name
    WHERE teacher_id = p_teacher_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_teacher(p_teacher_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM teachers
    WHERE teacher_id = p_teacher_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.6] Lessons
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION create_lesson(
    p_lesson_no    INT,
    p_lesson_title VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO lessons (lesson_no, lesson_title)
    VALUES (p_lesson_no, p_lesson_title);
END;
$$;

CREATE OR REPLACE FUNCTION update_lesson(
    p_lesson_id    INT,
    p_lesson_no    INT,
    p_lesson_title VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE lessons
    SET lesson_no    = p_lesson_no,
        lesson_title = p_lesson_title
    WHERE lesson_id = p_lesson_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_lesson(p_lesson_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM lessons
    WHERE lesson_id = p_lesson_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.7] Batches
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION create_batch(
    p_batch_name         VARCHAR,
    p_ld_level_no        INT,
    p_is_enrollment_open BOOLEAN
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO batches (batch_name, ld_level_no, is_enrollment_open)
    VALUES (p_batch_name, p_ld_level_no, p_is_enrollment_open);
END;
$$;

CREATE OR REPLACE FUNCTION update_batch(
    p_batch_id           INT,
    p_batch_name         VARCHAR,
    p_ld_level_no        INT,
    p_is_enrollment_open BOOLEAN
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE batches
    SET batch_name         = p_batch_name,
        ld_level_no        = p_ld_level_no,
        is_enrollment_open = p_is_enrollment_open
    WHERE batch_id = p_batch_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_batch(p_batch_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM batches
    WHERE batch_id = p_batch_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.8] Students
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION register_student(
    p_leader_id  INT,
    p_first_name VARCHAR,
    p_last_name  VARCHAR,
    p_gender     VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO students (leader_id, first_name, last_name, gender, enrolled_at)
    VALUES (p_leader_id, p_first_name, p_last_name, p_gender, CURRENT_TIMESTAMP);
END;
$$;

CREATE OR REPLACE FUNCTION update_student(
    p_student_id INT,
    p_leader_id  INT,
    p_first_name VARCHAR,
    p_last_name  VARCHAR,
    p_gender     VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE students
    SET leader_id  = p_leader_id,
        first_name = p_first_name,
        last_name  = p_last_name,
        gender     = p_gender
    WHERE student_id = p_student_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_student(p_student_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM students
    WHERE student_id = p_student_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.9] Enrollments
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION create_enrollment(
    p_student_id      INT,
    p_batch_id        INT,
    p_status          VARCHAR,
    p_graduation_date DATE
)
RETURNS TEXT
LANGUAGE plpgsql
AS $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM enrollments
        WHERE student_id = p_student_id
          AND batch_id = p_batch_id
    ) THEN
        RETURN 'Student already enrolled in this batch';
    END IF;

    INSERT INTO enrollments (student_id, batch_id, status, graduation_date)
    VALUES (p_student_id, p_batch_id, p_status, p_graduation_date);

    RETURN 'Enrollment created successfully';
END;
$$;

CREATE OR REPLACE FUNCTION update_enrollment(
    p_enrollment_id   INT,
    p_student_id      INT,
    p_batch_id        INT,
    p_status          VARCHAR,
    p_graduation_date DATE
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE enrollments
    SET student_id      = p_student_id,
        batch_id        = p_batch_id,
        status          = p_status,
        graduation_date = p_graduation_date
    WHERE enrollment_id = p_enrollment_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_enrollment(p_enrollment_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM student_attendance
    WHERE enrollment_id = p_enrollment_id;

    DELETE FROM enrollments
    WHERE enrollment_id = p_enrollment_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.10] Class Sessions
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION create_class_session(
    p_teacher_id    INT,
    p_class_date    DATE,
    p_delivery_mode VARCHAR,
    p_lesson_id     INT,
    p_batch_id      INT,
    p_room_type     VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO class_sessions (teacher_id, class_date, delivery_mode, lesson_id, batch_id, room_type)
    VALUES (p_teacher_id, p_class_date, p_delivery_mode, p_lesson_id, p_batch_id, NULLIF(TRIM(p_room_type), ''));
END;
$$;

CREATE OR REPLACE FUNCTION update_class_session(
    p_class_id      INT,
    p_teacher_id    INT,
    p_class_date    DATE,
    p_delivery_mode VARCHAR,
    p_lesson_id     INT,
    p_batch_id      INT,
    p_room_type     VARCHAR
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE class_sessions
    SET teacher_id    = p_teacher_id,
        class_date    = p_class_date,
        delivery_mode = p_delivery_mode,
        lesson_id     = p_lesson_id,
        batch_id      = p_batch_id,
        room_type     = NULLIF(TRIM(p_room_type), '')
    WHERE class_id = p_class_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_class_session(p_class_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM student_attendance
    WHERE class_id = p_class_id;

    DELETE FROM class_sessions
    WHERE class_id = p_class_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.11] Student Attendance
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION create_attendance(
    p_class_id      INT,
    p_enrollment_id INT,
    p_is_present    BOOLEAN
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO student_attendance (class_id, enrollment_id, is_present)
    VALUES (p_class_id, p_enrollment_id, p_is_present);
END;
$$;

CREATE OR REPLACE FUNCTION update_attendance(
    p_attendance_id INT,
    p_class_id      INT,
    p_enrollment_id INT,
    p_is_present    BOOLEAN
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE student_attendance
    SET class_id      = p_class_id,
        enrollment_id = p_enrollment_id,
        is_present    = p_is_present
    WHERE attendance_id = p_attendance_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_attendance(p_attendance_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM student_attendance
    WHERE attendance_id = p_attendance_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.12] Feedback
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION create_feedback(
    p_feedback_type   VARCHAR,
    p_first_name      VARCHAR,
    p_last_name       VARCHAR,
    p_email           VARCHAR,
    p_section         VARCHAR,
    p_message         TEXT,
    p_attachment_path VARCHAR DEFAULT NULL
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    INSERT INTO feedback (
        feedback_type,
        first_name,
        last_name,
        email,
        section,
        message,
        attachment_path
    )
    VALUES (
        p_feedback_type,
        p_first_name,
        p_last_name,
        NULLIF(TRIM(p_email), ''),
        p_section,
        p_message,
        NULLIF(TRIM(p_attachment_path), '')
    );
END;
$$;

CREATE OR REPLACE FUNCTION update_feedback_status(
    p_feedback_id INT,
    p_is_read     BOOLEAN
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    UPDATE feedback
    SET is_read = p_is_read
    WHERE feedback_id = p_feedback_id;
END;
$$;

CREATE OR REPLACE FUNCTION delete_feedback(p_feedback_id INT)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM feedback
    WHERE feedback_id = p_feedback_id;
END;
$$;


-- ----------------------------------------------------------------------------
-- [3.13] Member Attendance (Daily Ministry Checklist)
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION save_member_attendance(
    p_attendance_date DATE,
    p_member_ids      INT[]
)
RETURNS VOID
LANGUAGE plpgsql
AS $$
BEGIN
    DELETE FROM member_attendance
    WHERE attendance_date = p_attendance_date;

    IF p_member_ids IS NOT NULL AND array_length(p_member_ids, 1) > 0 THEN
        INSERT INTO member_attendance (attendance_date, member_id)
        SELECT DISTINCT p_attendance_date, unnest(p_member_ids);
    END IF;
END;
$$;


-- ============================================================================
-- 4. DATABASE TRIGGERS (Audit Logging & Domain Automation)
-- ============================================================================

-- ----------------------------------------------------------------------------
-- [4.1] Automated Audit Trail on Enrollments & Members
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_audit_changes()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_record_id TEXT;
BEGIN
    IF TG_OP = 'DELETE' THEN
        v_record_id := COALESCE(
            to_jsonb(OLD)->>'enrollment_id',
            to_jsonb(OLD)->>'member_id'
        );
        INSERT INTO audit_logs (table_name, operation, record_id, old_data)
        VALUES (TG_TABLE_NAME, TG_OP, v_record_id, to_jsonb(OLD));
        RETURN OLD;
    ELSIF TG_OP = 'UPDATE' THEN
        v_record_id := COALESCE(
            to_jsonb(NEW)->>'enrollment_id',
            to_jsonb(NEW)->>'member_id'
        );
        INSERT INTO audit_logs (table_name, operation, record_id, old_data, new_data)
        VALUES (TG_TABLE_NAME, TG_OP, v_record_id, to_jsonb(OLD), to_jsonb(NEW));
        RETURN NEW;
    ELSIF TG_OP = 'INSERT' THEN
        v_record_id := COALESCE(
            to_jsonb(NEW)->>'enrollment_id',
            to_jsonb(NEW)->>'member_id'
        );
        INSERT INTO audit_logs (table_name, operation, record_id, new_data)
        VALUES (TG_TABLE_NAME, TG_OP, v_record_id, to_jsonb(NEW));
        RETURN NEW;
    END IF;
    RETURN NULL;
END;
$$;

DROP TRIGGER IF EXISTS trg_audit_enrollments ON enrollments;
CREATE TRIGGER trg_audit_enrollments
AFTER INSERT OR UPDATE OR DELETE ON enrollments
FOR EACH ROW EXECUTE FUNCTION fn_audit_changes();

DROP TRIGGER IF EXISTS trg_audit_members ON members;
CREATE TRIGGER trg_audit_members
AFTER UPDATE OR DELETE ON members
FOR EACH ROW EXECUTE FUNCTION fn_audit_changes();


-- ----------------------------------------------------------------------------
-- [4.2] Automatic 10-Lesson Graduation Calculation
-- ----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_auto_graduate_enrollment()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_current_status    VARCHAR(20);
    v_completed_lessons INT;
BEGIN
    -- Only evaluate when attendance is marked present
    IF NEW.is_present IS TRUE THEN
        SELECT status
        INTO v_current_status
        FROM enrollments
        WHERE enrollment_id = NEW.enrollment_id;

        IF v_current_status = 'Active' THEN
            SELECT COUNT(DISTINCT cs.lesson_id)
            INTO v_completed_lessons
            FROM student_attendance sa
            JOIN class_sessions cs ON cs.class_id = sa.class_id
            WHERE sa.enrollment_id = NEW.enrollment_id
              AND sa.is_present IS TRUE;

            -- Automatically graduate once all 10 required lessons are completed
            IF v_completed_lessons >= 10 THEN
                UPDATE enrollments
                SET status          = 'Graduated',
                    graduation_date = CURRENT_DATE
                WHERE enrollment_id = NEW.enrollment_id
                  AND status = 'Active';
            END IF;
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_auto_graduate_enrollment ON student_attendance;
CREATE TRIGGER trg_auto_graduate_enrollment
AFTER INSERT OR UPDATE OF is_present ON student_attendance
FOR EACH ROW EXECUTE FUNCTION fn_auto_graduate_enrollment();


-- ============================================================================
-- 5. ROLE-BASED ACCESS CONTROL (CREATE ROLE, GRANT, REVOKE)
-- ============================================================================

-- [5.1] Revoke default PUBLIC privileges (Principle of Least Privilege)
DO $$
BEGIN
    EXECUTE format('REVOKE ALL ON DATABASE %I FROM PUBLIC', current_database());
END $$;

REVOKE ALL ON SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL FUNCTIONS IN SCHEMA public FROM PUBLIC;

-- [5.2] Create application roles (idempotent for Docker re-runs)
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'leadership_viewer') THEN
        CREATE ROLE leadership_viewer NOLOGIN;
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'leadership_app') THEN
        CREATE ROLE leadership_app LOGIN PASSWORD 'AppStrongPassword2026!';
    END IF;

    IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'leadership_admin') THEN
        CREATE ROLE leadership_admin LOGIN PASSWORD 'AdminStrongPassword2026!';
    END IF;
END $$;

-- [5.3] Baseline connection & schema usage
DO $$
BEGIN
    EXECUTE format(
        'GRANT CONNECT ON DATABASE %I TO leadership_viewer, leadership_app, leadership_admin',
        current_database()
    );
END $$;

GRANT USAGE ON SCHEMA public TO leadership_viewer, leadership_app, leadership_admin;

-- [5.4] Role-specific least-privilege permissions
-- Viewer Role (Students & Network Leaders: read-only on non-sensitive tables)
GRANT SELECT ON
    network_leaders, members, events, teachers, lessons,
    batches, students, enrollments, class_sessions, student_attendance
TO leadership_viewer;
REVOKE ALL ON admin, audit_logs, feedback FROM leadership_viewer;

-- Application Role (PHP PDO backend: scoped DML + EXECUTE on stored functions)
GRANT SELECT, INSERT, UPDATE ON
    members, events, students, enrollments,
    class_sessions, student_attendance, feedback, member_attendance
TO leadership_app;
GRANT SELECT ON network_leaders, teachers, lessons, batches TO leadership_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO leadership_app;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO leadership_app;

-- Block direct DELETE on attendance/enrollment history & restrict password_hash exposure
REVOKE DELETE ON student_attendance, enrollments, member_attendance FROM leadership_app;
REVOKE ALL ON admin, audit_logs FROM leadership_app;
GRANT SELECT (admin_id, first_name, last_name, username, created_at) ON admin TO leadership_app;
GRANT INSERT ON audit_logs TO leadership_app;

-- Admin Role (Pastors / Staff / Elders: full operational control; append-only audit logs)
GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO leadership_admin;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO leadership_admin;
GRANT EXECUTE ON ALL FUNCTIONS IN SCHEMA public TO leadership_admin;
REVOKE UPDATE, DELETE, TRUNCATE ON audit_logs FROM leadership_admin, leadership_app, leadership_viewer;


-- ============================================================================
-- 6. BULK DATA GENERATION VIA generate_series() (1,000,000+ RECORDS)
-- ============================================================================

-- [6.1] Seed prerequisite reference hierarchy & 1,000,000 student_attendance rows
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM student_attendance) THEN
        -- Seed 1 Admin, 1 Network Leader, 1 Teacher, 1 Batch
        INSERT INTO admin (first_name, last_name, username, password_hash)
        VALUES ('System', 'Admin', 'superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')
        ON CONFLICT (username) DO NOTHING;

        INSERT INTO network_leaders (first_name, last_name)
        VALUES ('Carlos', 'Mendoza');

        INSERT INTO teachers (first_name, last_name)
        VALUES ('Pastor', 'Reyes');

        INSERT INTO batches (batch_name, ld_level_no, is_enrollment_open)
        VALUES ('Batch 2026-A (Foundations)', 1, TRUE);

        -- Seed 10 Required Leadership Lessons (1..10)
        INSERT INTO lessons (lesson_no, lesson_title)
        SELECT
            gs,
            'Leadership Lesson ' || gs || ': Foundations of Ministry'
        FROM generate_series(1, 10) AS gs
        ON CONFLICT (lesson_no) DO NOTHING;

        -- Seed 10 Class Sessions (class_id 1..10, one per lesson for batch_id 1)
        INSERT INTO class_sessions (teacher_id, lesson_id, batch_id, class_date, delivery_mode, room_type)
        SELECT
            1,
            gs,
            1,
            DATE '2026-01-04' + ((gs - 1) * 7),
            CASE WHEN gs % 3 = 0 THEN 'Online' ELSE 'Onsite' END,
            CASE WHEN gs % 3 = 0 THEN 'Zoom Room A' ELSE 'Main Sanctuary Hall' END
        FROM generate_series(1, 10) AS gs;

        -- Seed 100,000 Students
        INSERT INTO students (leader_id, first_name, last_name, gender, enrolled_at)
        SELECT
            1,
            'Student_' || gs,
            'Member_' || gs,
            CASE WHEN gs % 2 = 0 THEN 'Female' ELSE 'Male' END,
            TIMESTAMP '2026-01-01 08:00:00' + ((gs % 30) * INTERVAL '1 hour')
        FROM generate_series(1, 100000) AS gs;

        -- Seed 100,000 Enrollments (enrollment_id 1..100,000 in batch_id 1)
        INSERT INTO enrollments (student_id, batch_id, status, graduation_date)
        SELECT
            gs,
            1,
            CASE WHEN gs % 25 = 0 THEN 'Dropped' ELSE 'Active' END,
            NULL
        FROM generate_series(1, 100000) AS gs;

        -- Seed 1,000,000 Realistic Transactional Attendance Records
        -- 100,000 enrollments x 10 class sessions = 1,000,000 valid relational records
        -- ~85% Present (is_present = TRUE), ~15% Absent (is_present = FALSE)
        INSERT INTO student_attendance (class_id, enrollment_id, is_present)
        SELECT
            ((gs - 1) % 10) + 1 AS class_id,
            ((gs - 1) / 10) + 1 AS enrollment_id,
            (gs % 7 <> 0)        AS is_present
        FROM generate_series(1, 1000000) AS gs;
    END IF;
END $$;

-- Refresh query planner statistics so all indexes are immediately utilized
ANALYZE students;
ANALYZE enrollments;
ANALYZE class_sessions;
ANALYZE student_attendance;
ANALYZE audit_logs;