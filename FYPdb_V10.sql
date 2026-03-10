-- Using supabase, this file just for reference
-- ============================================================================
-- FYPdb V10 - Complete Database Schema
-- ============================================================================
-- Changes from V9:
--   + appointments table
--   + supporter_notes table
--   + support_threads table
--   + support_messages table
--   + DROP / ADD for new tables added to clean-slate block
--   + Sample data for all 4 new tables
--   + Updated verification query count
--   + Updated Expected Output comment
-- ============================================================================

-- Drop existing tables and types (clean slate)
DROP TABLE IF EXISTS support_messages CASCADE;
DROP TABLE IF EXISTS support_threads CASCADE;
DROP TABLE IF EXISTS supporter_notes CASCADE;
DROP TABLE IF EXISTS appointments CASCADE;
DROP TABLE IF EXISTS child_supporters CASCADE;
DROP TABLE IF EXISTS child_parent_relationship CASCADE;
DROP TABLE IF EXISTS mood_records CASCADE;
DROP TABLE IF EXISTS sound_events CASCADE;
DROP TABLE IF EXISTS login_attempts CASCADE;
DROP TABLE IF EXISTS session_tokens CASCADE;
DROP TABLE IF EXISTS risk_keywords CASCADE;
DROP TABLE IF EXISTS emotion_analysis CASCADE;
DROP TABLE IF EXISTS conversations CASCADE;
DROP TABLE IF EXISTS children CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TYPE IF EXISTS appt_status CASCADE;
DROP TYPE IF EXISTS appt_mode CASCADE;
DROP TYPE IF EXISTS note_category CASCADE;
DROP TYPE IF EXISTS relationship_type CASCADE;
DROP TYPE IF EXISTS access_level CASCADE;
DROP TYPE IF EXISTS mood_level CASCADE;
DROP TYPE IF EXISTS user_role CASCADE;
DROP TYPE IF EXISTS child_gender CASCADE;
DROP TYPE IF EXISTS message_sender CASCADE;
DROP TYPE IF EXISTS emotion_type CASCADE;
DROP TYPE IF EXISTS risk_level CASCADE;
DROP TYPE IF EXISTS sound_type CASCADE;

-- ============================================================================
-- ENUM TYPES
-- ============================================================================

CREATE TYPE user_role AS ENUM ('parent', 'therapist', 'guardian', 'admin');
CREATE TYPE child_gender AS ENUM ('male', 'female', 'other');
CREATE TYPE message_sender AS ENUM ('child', 'ai');
CREATE TYPE emotion_type AS ENUM ('sad', 'happy', 'angry', 'scared', 'anxious', 'neutral');
CREATE TYPE risk_level AS ENUM ('low', 'medium', 'high', 'critical');
CREATE TYPE sound_type AS ENUM (
    'unknown', 'crying', 'laughing', 'shouting',
    'talking', 'screaming', 'whimpering', 'other'
);
CREATE TYPE mood_level AS ENUM ('angry', 'sad', 'average', 'happy', 'very_happy');
CREATE TYPE relationship_type AS ENUM ('primary', 'secondary', 'therapist', 'other');
CREATE TYPE access_level AS ENUM ('full', 'view_only', 'limited');

-- NEW ENUMS for V10
CREATE TYPE appt_status AS ENUM ('scheduled', 'completed', 'cancelled');
-- 'online' = video call, 'offline' = in-person
CREATE TYPE appt_mode AS ENUM ('online', 'offline');
-- Matches notes.js category values exactly
CREATE TYPE note_category AS ENUM ('observation', 'action', 'followup');

-- ============================================================================
-- 1. USERS TABLE
-- ============================================================================

CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role user_role DEFAULT 'parent',
    verification_code VARCHAR(6),
    verification_expires TIMESTAMP,
    is_verified BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_users_verified ON users(is_verified);

-- ============================================================================
-- 2. CHILDREN TABLE
-- ============================================================================

CREATE TABLE children (
    id SERIAL PRIMARY KEY,
    medical_record_no VARCHAR(20) UNIQUE NOT NULL,
    child_name VARCHAR(100) NOT NULL,
    birth_date DATE NOT NULL,
    gender child_gender,
    parent_id INTEGER,
    share_code VARCHAR(8) UNIQUE NOT NULL,
    temp_pin VARCHAR(60),
    pin_hash VARCHAR(60),
    must_change_pin BOOLEAN DEFAULT TRUE,
    last_login_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (parent_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX idx_children_medical_no ON children(medical_record_no);
CREATE INDEX idx_children_parent ON children(parent_id);
CREATE INDEX idx_children_share_code ON children(share_code);

-- ============================================================================
-- 2B. CHILD-SUPPORTER RELATIONSHIP TABLE
-- ============================================================================

CREATE TABLE child_supporters (
    id SERIAL PRIMARY KEY,
    child_id INTEGER NOT NULL,
    supporter_id INTEGER NOT NULL,
    relationship_type relationship_type DEFAULT 'secondary',
    access_level access_level DEFAULT 'full',
    added_by INTEGER,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    notes TEXT,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (supporter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE(child_id, supporter_id)
);

CREATE INDEX idx_supporter_child ON child_supporters(child_id);
CREATE INDEX idx_supporter_user ON child_supporters(supporter_id);
CREATE INDEX idx_supporter_active ON child_supporters(is_active);
CREATE INDEX idx_supporter_type ON child_supporters(relationship_type);

-- ============================================================================
-- 3. SESSION TOKENS TABLE
-- ============================================================================

CREATE TABLE session_tokens (
    id SERIAL PRIMARY KEY,
    child_id INTEGER NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    device_id VARCHAR(100),
    device_name VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    last_used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE
);

CREATE INDEX idx_tokens_child ON session_tokens(child_id);
CREATE INDEX idx_tokens_token ON session_tokens(token);
CREATE INDEX idx_tokens_expires ON session_tokens(expires_at);

-- ============================================================================
-- 4. LOGIN ATTEMPTS TABLE
-- ============================================================================

CREATE TABLE login_attempts (
    id SERIAL PRIMARY KEY,
    medical_record_no VARCHAR(20) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    success BOOLEAN NOT NULL,
    ip_address VARCHAR(45),
    device_info TEXT
);

CREATE INDEX idx_attempts_medical ON login_attempts(medical_record_no);
CREATE INDEX idx_attempts_time ON login_attempts(attempted_at DESC);
CREATE INDEX idx_attempts_success ON login_attempts(success);

-- ============================================================================
-- 5. CONVERSATIONS TABLE (AI chat - written by Android/AI team)
-- ============================================================================

CREATE TABLE conversations (
    id SERIAL PRIMARY KEY,
    child_id INTEGER NOT NULL,
    sender message_sender NOT NULL,
    message TEXT NOT NULL,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    session_id VARCHAR(100),
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE
);

CREATE INDEX idx_conv_child_time ON conversations(child_id, timestamp DESC);
CREATE INDEX idx_conv_session ON conversations(session_id);

-- ============================================================================
-- 6. EMOTION ANALYSIS TABLE (written by AI team)
-- ============================================================================

CREATE TABLE emotion_analysis (
    id SERIAL PRIMARY KEY,
    conversation_id INTEGER NOT NULL,
    child_id INTEGER NOT NULL,
    emotion_type emotion_type NOT NULL,
    confidence_score DECIMAL(4,3),
    analyzed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE
);

CREATE INDEX idx_emotion_child_time ON emotion_analysis(child_id, analyzed_at DESC);
CREATE INDEX idx_emotion_type ON emotion_analysis(emotion_type);

-- ============================================================================
-- 7. RISK KEYWORDS TABLE (written by AI team)
-- ============================================================================

CREATE TABLE risk_keywords (
    id SERIAL PRIMARY KEY,
    conversation_id INTEGER NOT NULL,
    child_id INTEGER NOT NULL,
    keyword VARCHAR(50) NOT NULL,
    risk_level risk_level NOT NULL,
    context_snippet TEXT,
    detected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE
);

CREATE INDEX idx_risk_child_level ON risk_keywords(child_id, risk_level);
CREATE INDEX idx_risk_detected ON risk_keywords(detected_at DESC);

-- ============================================================================
-- 8. SOUND EVENTS TABLE (written by Android team)
-- ============================================================================

CREATE TABLE sound_events (
    id SERIAL PRIMARY KEY,
    child_id INTEGER NOT NULL,
    detected_at TIMESTAMP NOT NULL,
    volume_db DECIMAL(5,2) NOT NULL,
    audio_file VARCHAR(255) NOT NULL,
    duration_ms INTEGER DEFAULT 3000,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sound_type sound_type DEFAULT 'unknown',
    confidence DECIMAL(4,3),
    frequency_peak INTEGER,
    is_reviewed BOOLEAN DEFAULT FALSE,
    reviewed_by INTEGER,
    reviewed_at TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX idx_sound_child_time ON sound_events(child_id, detected_at DESC);
CREATE INDEX idx_sound_type ON sound_events(sound_type);
CREATE INDEX idx_sound_reviewed ON sound_events(is_reviewed);
CREATE INDEX idx_sound_volume ON sound_events(volume_db DESC);
CREATE INDEX idx_sound_uploaded ON sound_events(uploaded_at DESC);

-- ============================================================================
-- 9. MOOD RECORDS TABLE (written by Android team)
-- ============================================================================

CREATE TABLE mood_records (
    id SERIAL PRIMARY KEY,
    child_id INTEGER NOT NULL,
    mood_level mood_level NOT NULL,
    mood_value INTEGER NOT NULL CHECK (mood_value >= 0 AND mood_value <= 4),
    recorded_date DATE NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    context VARCHAR(100),
    device_id VARCHAR(100),
    synced_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    UNIQUE(child_id, recorded_date)
);

CREATE INDEX idx_mood_child_date ON mood_records(child_id, recorded_date DESC);
CREATE INDEX idx_mood_level ON mood_records(mood_level);
CREATE INDEX idx_mood_recorded ON mood_records(recorded_at DESC);

-- ============================================================================
-- 10. APPOINTMENTS TABLE (NEW in V10)
-- ============================================================================
-- Who creates it? Therapist or Parent/Guardian via Web Dashboard.
-- One appointment = one child + one supporter (the person who booked it).
-- appt_date + appt_time = when the session is.
-- mode: online (video call) or offline (in-person clinic).
-- status lifecycle: scheduled → completed OR cancelled.
-- BUSINESS RULE: same child cannot have two 'scheduled' appointments
--   at the exact same date+time (enforced by partial unique index below).

CREATE TABLE appointments (
    id SERIAL PRIMARY KEY,
    child_id INTEGER NOT NULL,
    -- The web user who created / owns this appointment
    created_by INTEGER NOT NULL,

    appt_date DATE NOT NULL,
    appt_time TIME NOT NULL,          -- e.g. 09:30:00
    duration_min INTEGER DEFAULT 60   -- 30 / 45 / 60 / 90 minutes
        CHECK (duration_min > 0),
    mode appt_mode DEFAULT 'offline',
    status appt_status DEFAULT 'scheduled',

    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Prevent double-booking: same child, same slot, only one 'scheduled'
CREATE UNIQUE INDEX idx_appt_no_double_book
    ON appointments(child_id, appt_date, appt_time)
    WHERE status = 'scheduled';

CREATE INDEX idx_appt_child      ON appointments(child_id);
CREATE INDEX idx_appt_creator    ON appointments(created_by);
CREATE INDEX idx_appt_date       ON appointments(appt_date);
CREATE INDEX idx_appt_status     ON appointments(status);

-- ============================================================================
-- 11. SUPPORTER NOTES TABLE (NEW in V10)
-- ============================================================================
-- Who creates it? Any web user (therapist / parent / guardian).
-- One note = one child + one author + one category.
-- category: matches notes.js exactly (observation / action / followup).
-- DELETE rule: only the author can delete their own note (enforced in PHP).
-- No UNIQUE constraint: same author can write multiple notes for same child.

CREATE TABLE supporter_notes (
    id SERIAL PRIMARY KEY,
    child_id INTEGER NOT NULL,
    author_id INTEGER NOT NULL,         -- the web user who wrote the note

    category note_category NOT NULL DEFAULT 'observation',
    content TEXT NOT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_notes_child    ON supporter_notes(child_id);
CREATE INDEX idx_notes_author   ON supporter_notes(author_id);
CREATE INDEX idx_notes_category ON supporter_notes(category);
CREATE INDEX idx_notes_created  ON supporter_notes(created_at DESC);

-- ============================================================================
-- 12. SUPPORT THREADS TABLE (NEW in V10)
-- ============================================================================
-- One thread = one child + one therapist + one supporter (parent/guardian).
-- UNIQUE(child_id, therapist_id, supporter_id) ensures there is only ever
--   ONE conversation channel between this exact trio.
-- unread_therapist / unread_supporter track unread count PER SIDE separately,
--   because therapist and parent have different "inbox" views.
-- last_message_at is updated every time a new message is inserted,
--   so the thread list can be sorted "most recent first".

CREATE TABLE support_threads (
    id SERIAL PRIMARY KEY,
    child_id INTEGER NOT NULL,
    therapist_id INTEGER NOT NULL,
    supporter_id INTEGER NOT NULL,      -- parent or guardian

    unread_therapist INTEGER DEFAULT 0,
    unread_supporter INTEGER DEFAULT 0,
    last_message_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT NOW(),

    FOREIGN KEY (child_id)     REFERENCES children(id) ON DELETE CASCADE,
    FOREIGN KEY (therapist_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (supporter_id) REFERENCES users(id) ON DELETE CASCADE,

    -- Only one channel per (child, therapist, parent/guardian) trio
    UNIQUE(child_id, therapist_id, supporter_id)
);

CREATE INDEX idx_thread_child     ON support_threads(child_id);
CREATE INDEX idx_thread_therapist ON support_threads(therapist_id);
CREATE INDEX idx_thread_supporter ON support_threads(supporter_id);
CREATE INDEX idx_thread_last_msg  ON support_threads(last_message_at DESC);

-- ============================================================================
-- 13. SUPPORT MESSAGES TABLE (NEW in V10)
-- ============================================================================
-- One message = one thread + one sender.
-- is_read is tracked per-message for future fine-grained read receipts.
--   (The summary unread count lives in support_threads for fast queries.)

CREATE TABLE support_messages (
    id SERIAL PRIMARY KEY,
    thread_id INTEGER NOT NULL,
    sender_id INTEGER NOT NULL,
    content TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    sent_at TIMESTAMP DEFAULT NOW(),

    FOREIGN KEY (thread_id) REFERENCES support_threads(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX idx_msg_thread_time ON support_messages(thread_id, sent_at ASC);
CREATE INDEX idx_msg_sender      ON support_messages(sender_id);
CREATE INDEX idx_msg_unread      ON support_messages(is_read) WHERE is_read = FALSE;

-- ============================================================================
-- HELPER FUNCTION: Generate unique share code
-- ============================================================================

CREATE OR REPLACE FUNCTION generate_share_code()
RETURNS VARCHAR(8) AS $$
DECLARE
    new_code VARCHAR(8);
    code_exists BOOLEAN;
BEGIN
    LOOP
        new_code := UPPER(SUBSTRING(MD5(RANDOM()::TEXT || CLOCK_TIMESTAMP()::TEXT), 1, 8));
        SELECT EXISTS(SELECT 1 FROM children WHERE share_code = new_code) INTO code_exists;
        EXIT WHEN NOT code_exists;
    END LOOP;
    RETURN new_code;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================
-- SAMPLE DATA
-- ============================================================================

-- Users (password for all: 'password123')
INSERT INTO users (email, password_hash, full_name, role, is_verified) VALUES
('therapist@mindbuddy.com', '$2y$10$fnoZBAu7p9tOTjySwl8heupM73gkKDuAULRtC/DtOTRnROLdgw/Km', 'Dr. Sarah Chen', 'therapist', TRUE),
('parent1@test.com',        '$2y$10$fnoZBAu7p9tOTjySwl8heupM73gkKDuAULRtC/DtOTRnROLdgw/Km', 'John Smith',    'parent',    TRUE),
('parent2@test.com',        '$2y$10$fnoZBAu7p9tOTjySwl8heupM73gkKDuAULRtC/DtOTRnROLdgw/Km', 'Mary Wong',     'parent',    TRUE),
('guardian@test.com',       '$2y$10$fnoZBAu7p9tOTjySwl8heupM73gkKDuAULRtC/DtOTRnROLdgw/Km', 'David Lee',     'guardian',  TRUE),
('admin@mindbuddy.com',     '$2y$10$fnoZBAu7p9tOTjySwl8heupM73gkKDuAULRtC/DtOTRnROLdgw/Km', 'Admin User',    'admin',     TRUE),
('father@test.com',         '$2y$10$fnoZBAu7p9tOTjySwl8heupM73gkKDuAULRtC/DtOTRnROLdgw/Km', 'Michael Wong',  'parent',    TRUE);

-- Children
INSERT INTO children (medical_record_no, child_name, birth_date, gender, parent_id, share_code, temp_pin, pin_hash, must_change_pin) VALUES
('HB-2025-0001', 'Alex Wong', '2018-05-20', 'male',   2, 'ABC12XYZ',
    '$2y$10$Tq27eGAYn3qIK/z9VXSrPOUUU/.ZolPKJ7ejLcXaj65iO4rKXp7t6', NULL,  TRUE),
('HB-2025-0002', 'Emma Chen', '2019-08-15', 'female', 3, 'DEF34UVW',
    NULL, '$2y$10$v5BF0XteK2rQZxJyEvKahuhhTQhTbw74eWr/727OzI2x8ByQPr.be', FALSE),
('HB-2025-0003', 'Tommy Lee', '2020-03-10', 'male',   2, 'GHI56RST',
    NULL, '$2y$10$v5BF0XteK2rQZxJyEvKahuhhTQhTbw74eWr/727OzI2x8ByQPr.be', FALSE);

-- Child-supporter relationships
INSERT INTO child_supporters (child_id, supporter_id, relationship_type, access_level, added_by, notes) VALUES
(1, 2, 'primary',   'full',      2, 'John Smith (parent) - created account'),
(1, 6, 'secondary', 'full',      2, 'Michael Wong (parent) - linked via share code ABC12XYZ'),
(1, 1, 'therapist', 'view_only', 2, 'Dr. Sarah Chen - assigned therapist'),
(2, 3, 'primary',   'full',      3, 'Mary Wong (parent) - created account'),
(3, 2, 'primary',   'full',      2, 'John Smith (parent) - created account'),
(3, 4, 'secondary', 'limited',   2, 'David Lee (guardian) - linked via share code GHI56RST');

-- Conversations
INSERT INTO conversations (child_id, sender, message, session_id) VALUES
(1, 'child', 'I feel sad today',                                      'session_20260125_001'),
(1, 'ai',    'I understand. Can you tell me more about what made you feel sad?', 'session_20260125_001'),
(1, 'child', 'My friend didn''t play with me',                        'session_20260125_001'),
(1, 'ai',    'That must have been disappointing. How did that make you feel?',   'session_20260125_001'),
(1, 'child', 'I felt lonely and sad',                                  'session_20260125_001'),
(2, 'child', 'I had a great day!',                                     'session_20260125_002'),
(2, 'ai',    'That''s wonderful! What made your day great?',            'session_20260125_002');

-- Emotion analysis
INSERT INTO emotion_analysis (conversation_id, child_id, emotion_type, confidence_score) VALUES
(1, 1, 'sad',   0.875),
(3, 1, 'sad',   0.920),
(5, 1, 'sad',   0.845),
(6, 2, 'happy', 0.950);

-- Risk keywords
INSERT INTO risk_keywords (conversation_id, child_id, keyword, risk_level, context_snippet) VALUES
(1, 1, 'sad',    'low', 'I feel sad today'),
(5, 1, 'lonely', 'low', 'I felt lonely and sad');

-- Sound events
INSERT INTO sound_events (child_id, detected_at, volume_db, audio_file, duration_ms) VALUES
(1, '2026-01-25 14:30:45', 75.50, 'child_1_1737795045000.wav', 3000),
(1, '2026-01-25 15:15:20', 82.30, 'child_1_1737797720000.wav', 3000),
(2, '2026-01-25 16:45:10', 78.90, 'child_2_1737803110000.wav', 3000);

INSERT INTO sound_events (child_id, detected_at, volume_db, audio_file, duration_ms, sound_type, confidence, frequency_peak, is_reviewed, reviewed_by, reviewed_at, notes) VALUES
(1, '2026-01-24 10:20:30', 85.20, 'child_1_1737694830000.wav', 3000, 'crying',   0.850, 450,  TRUE, 1, '2026-01-24 11:00:00', 'Confirmed: Child was upset about school'),
(1, '2026-01-24 14:15:00', 72.10, 'child_1_1737708900000.wav', 3000, 'laughing', 0.920, 800,  TRUE, 2, '2026-01-24 15:30:00', 'Playing with toys, happy sound'),
(2, '2026-01-24 18:40:15', 88.50, 'child_2_1737724815000.wav', 3000, 'shouting', 0.780, 950, FALSE, NULL, NULL, NULL);

-- Mood records
INSERT INTO mood_records (child_id, mood_level, mood_value, recorded_date, context) VALUES
(1, 'sad',       1, '2026-01-25', 'morning'),
(1, 'sad',       1, '2026-01-26', 'after_school'),
(1, 'average',   2, '2026-01-27', 'bedtime'),
(1, 'average',   2, '2026-01-28', 'morning'),
(1, 'happy',     3, '2026-01-29', 'after_therapy'),
(1, 'happy',     3, '2026-01-30', 'morning'),
(1, 'very_happy',4, '2026-01-31', 'after_school'),
(2, 'happy',     3, '2026-01-25', 'morning'),
(2, 'very_happy',4, '2026-01-26', 'after_school'),
(2, 'happy',     3, '2026-01-27', 'bedtime'),
(2, 'very_happy',4, '2026-01-28', 'morning'),
(2, 'very_happy',4, '2026-01-29', 'after_school'),
(2, 'happy',     3, '2026-01-30', 'bedtime'),
(2, 'very_happy',4, '2026-01-31', 'morning'),
(3, 'average',   2, '2026-01-29', 'morning'),
(3, 'happy',     3, '2026-01-30', 'after_school'),
(3, 'happy',     3, '2026-01-31', 'morning');

-- ============================================================================
-- SAMPLE DATA: appointments (V10 NEW)
-- ============================================================================
-- Alex Wong has 3 appointments booked by Dr. Sarah Chen (therapist, user_id=1)
-- Emma Chen has 1 appointment booked by Mary Wong (parent, user_id=3)
-- All dates are future relative to sample data date (2026-01)

INSERT INTO appointments (child_id, created_by, appt_date, appt_time, duration_min, mode, status, notes) VALUES
-- Alex Wong: scheduled upcoming
(1, 1, '2026-02-05', '10:00:00', 60, 'offline', 'scheduled',  'Weekly therapy check-in'),
-- Alex Wong: completed past session
(1, 1, '2026-01-29', '10:00:00', 60, 'offline', 'completed', 'Post-holiday session - mood improving'),
-- Alex Wong: cancelled
(1, 2, '2026-01-20', '14:00:00', 45, 'online',  'cancelled', 'Parent rescheduled due to school event'),
-- Emma Chen: upcoming
(2, 3, '2026-02-10', '15:30:00', 60, 'online',  'scheduled',  'First online session with Emma'),
-- Tommy Lee: scheduled
(3, 1, '2026-02-12', '11:00:00', 60, 'offline', 'scheduled',  NULL);

-- ============================================================================
-- SAMPLE DATA: supporter_notes (V10 NEW)
-- ============================================================================
-- category must be: observation / action / followup

INSERT INTO supporter_notes (child_id, author_id, category, content) VALUES
-- Notes about Alex Wong
(1, 1, 'observation', 'Alex seems more withdrawn after school. Mentioned not wanting to go back tomorrow.'),
(1, 1, 'action',      'Referred Alex to art therapy twice a week starting Feb. Discuss with parents at next session.'),
(1, 2, 'followup',    'Follow up with school teacher to check on social dynamics in class.'),
-- Notes about Emma Chen
(2, 3, 'observation', 'Emma had a very positive week. Sleeping better and eating well.'),
(2, 1, 'followup',    'Check in after online session on Feb 10 to see if format works for Emma.'),
-- Notes about Tommy Lee
(3, 2, 'observation', 'Tommy complained about stomachaches before school. May be anxiety-related.'),
(3, 4, 'followup',    'Guardian will monitor Tommy''s appetite and report back by end of week.');

-- ============================================================================
-- SAMPLE DATA: support_threads + support_messages (V10 NEW)
-- ============================================================================
-- Thread 1: about Alex Wong, between Dr. Sarah Chen (1) and John Smith (2)
-- Thread 2: about Tommy Lee, between Dr. Sarah Chen (1) and John Smith (2)
-- Thread 3: about Emma Chen, between Dr. Sarah Chen (1) and Mary Wong (3)

INSERT INTO support_threads (child_id, therapist_id, supporter_id, unread_therapist, unread_supporter, last_message_at) VALUES
(1, 1, 2, 0, 2, '2026-01-30 09:15:00'),   -- Alex, Sarah ↔ John Smith
(3, 1, 2, 1, 0, '2026-01-28 17:40:00'),   -- Tommy, Sarah ↔ John Smith
(2, 1, 3, 0, 0, '2026-01-27 11:00:00');   -- Emma, Sarah ↔ Mary Wong

INSERT INTO support_messages (thread_id, sender_id, content, is_read, sent_at) VALUES
-- Thread 1: Alex Wong (Sarah ↔ John Smith)
(1, 2, 'Hi Dr. Chen, Alex had a difficult night. He kept crying and didn''t want to sleep.',                         FALSE, '2026-01-29 20:00:00'),
(1, 1, 'Thank you for letting me know. Can we do a quick call tomorrow morning before school?',                        TRUE,  '2026-01-29 20:30:00'),
(1, 2, 'Yes, 8am works. Also, should I limit his screen time this week?',                                              FALSE, '2026-01-30 09:10:00'),
(1, 1, 'Yes, limit to 1 hour after school. Let''s discuss a calming routine at our session on Feb 5.',               FALSE, '2026-01-30 09:15:00'),
-- Thread 2: Tommy Lee (Sarah ↔ John Smith)
(2, 2, 'Tommy said he doesn''t want to go to school. He seems scared but won''t say why.',                           TRUE,  '2026-01-28 17:00:00'),
(2, 1, 'This is important. I''ll prepare some emotion cards for our next session. Keep a mood diary for him this week.', FALSE, '2026-01-28 17:40:00'),
-- Thread 3: Emma Chen (Sarah ↔ Mary Wong)  
(3, 3, 'Emma has been really happy this week! She even asked to call her therapist.',                                   TRUE,  '2026-01-27 10:30:00'),
(3, 1, 'That''s great progress! Keep encouraging her. See you at the online session Feb 10.',                         TRUE,  '2026-01-27 11:00:00');

-- ============================================================================
-- VIEWS (all V9 views retained, no changes needed)
-- ============================================================================

CREATE OR REPLACE VIEW unreviewed_sound_events AS
SELECT se.id, se.child_id, c.child_name, se.detected_at, se.volume_db, se.audio_file, se.sound_type
FROM sound_events se JOIN children c ON se.child_id = c.id
WHERE se.is_reviewed = FALSE ORDER BY se.detected_at DESC;

CREATE OR REPLACE VIEW sound_events_summary AS
SELECT c.id AS child_id, c.child_name,
    COUNT(se.id) AS total_events,
    COUNT(CASE WHEN se.sound_type != 'unknown' THEN 1 END) AS analyzed_count,
    COUNT(CASE WHEN se.is_reviewed THEN 1 END) AS reviewed_count,
    ROUND(AVG(se.volume_db), 1) AS avg_volume_db,
    MAX(se.detected_at) AS last_event_time
FROM children c LEFT JOIN sound_events se ON c.id = se.child_id
GROUP BY c.id, c.child_name ORDER BY c.id;

CREATE OR REPLACE VIEW high_volume_alerts AS
SELECT se.id, se.child_id, c.child_name, se.detected_at, se.volume_db, se.audio_file, se.is_reviewed
FROM sound_events se JOIN children c ON se.child_id = c.id
WHERE se.volume_db > 80.0 ORDER BY se.detected_at DESC;

CREATE OR REPLACE VIEW mood_trends AS
SELECT c.id AS child_id, c.child_name, mr.recorded_date, mr.mood_level, mr.mood_value, mr.context, mr.recorded_at,
    LAG(mr.mood_value) OVER (PARTITION BY mr.child_id ORDER BY mr.recorded_date) AS previous_mood,
    mr.mood_value - LAG(mr.mood_value) OVER (PARTITION BY mr.child_id ORDER BY mr.recorded_date) AS mood_change,
    CASE
        WHEN mr.mood_value - LAG(mr.mood_value) OVER (PARTITION BY mr.child_id ORDER BY mr.recorded_date) > 0 THEN 'Improving'
        WHEN mr.mood_value - LAG(mr.mood_value) OVER (PARTITION BY mr.child_id ORDER BY mr.recorded_date) < 0 THEN 'Declining'
        ELSE 'Stable'
    END AS trend
FROM mood_records mr JOIN children c ON mr.child_id = c.id
ORDER BY c.id, mr.recorded_date DESC;

CREATE OR REPLACE VIEW mood_weekly_summary AS
SELECT c.id AS child_id, c.child_name,
    COUNT(mr.id) AS total_records,
    ROUND(AVG(mr.mood_value), 2) AS avg_mood,
    MODE() WITHIN GROUP (ORDER BY mr.mood_level) AS most_common_mood,
    MIN(mr.mood_value) AS min_mood, MAX(mr.mood_value) AS max_mood,
    MIN(mr.recorded_date) AS first_record_date, MAX(mr.recorded_date) AS last_record_date
FROM children c LEFT JOIN mood_records mr ON c.id = mr.child_id
WHERE mr.recorded_date >= CURRENT_DATE - INTERVAL '7 days'
GROUP BY c.id, c.child_name ORDER BY c.id;

CREATE OR REPLACE VIEW mood_alerts AS
WITH consecutive_low_moods AS (
    SELECT child_id, recorded_date, mood_value,
        LAG(mood_value, 1) OVER (PARTITION BY child_id ORDER BY recorded_date) AS prev_mood_1,
        LAG(mood_value, 2) OVER (PARTITION BY child_id ORDER BY recorded_date) AS prev_mood_2
    FROM mood_records
)
SELECT c.id AS child_id, c.child_name, clm.recorded_date, clm.mood_value,
    'Low mood for 3+ consecutive days' AS alert_type
FROM consecutive_low_moods clm JOIN children c ON clm.child_id = c.id
WHERE clm.mood_value <= 1 AND clm.prev_mood_1 <= 1 AND clm.prev_mood_2 <= 1
ORDER BY clm.recorded_date DESC;

CREATE OR REPLACE VIEW user_accessible_children AS
SELECT u.id AS user_id, u.full_name AS user_name, u.role AS user_role,
    c.id AS child_id, c.child_name, c.medical_record_no, c.birth_date, c.share_code,
    cs.relationship_type, cs.access_level, cs.added_at, cs.notes AS relationship_notes,
    CASE
        WHEN cs.relationship_type = 'primary'   AND u.role = 'parent'   THEN 'Primary Parent'
        WHEN cs.relationship_type = 'primary'   AND u.role = 'guardian' THEN 'Primary Guardian'
        WHEN cs.relationship_type = 'secondary' AND u.role = 'parent'   THEN 'Secondary Parent'
        WHEN cs.relationship_type = 'secondary' AND u.role = 'guardian' THEN 'Secondary Guardian'
        WHEN cs.relationship_type = 'therapist'                          THEN 'Therapist'
        ELSE 'Other'
    END AS full_role_description
FROM users u
JOIN child_supporters cs ON u.id = cs.supporter_id
JOIN children c ON cs.child_id = c.id
WHERE cs.is_active = TRUE ORDER BY u.id, c.id;

CREATE OR REPLACE VIEW child_supporters_list AS
SELECT c.id AS child_id, c.child_name, c.share_code,
    u.full_name AS supporter_name, u.role AS supporter_role,
    cs.relationship_type, cs.access_level,
    CASE
        WHEN cs.relationship_type = 'primary'   AND u.role = 'parent'   THEN 'Primary Parent'
        WHEN cs.relationship_type = 'primary'   AND u.role = 'guardian' THEN 'Primary Guardian'
        WHEN cs.relationship_type = 'secondary' AND u.role = 'parent'   THEN 'Secondary Parent'
        WHEN cs.relationship_type = 'secondary' AND u.role = 'guardian' THEN 'Secondary Guardian'
        WHEN cs.relationship_type = 'therapist'                          THEN 'Therapist'
        ELSE 'Other'
    END AS full_description,
    cs.added_at, cs.notes
FROM children c
LEFT JOIN child_supporters cs ON c.id = cs.child_id AND cs.is_active = TRUE
LEFT JOIN users u ON cs.supporter_id = u.id
ORDER BY c.id, cs.relationship_type, cs.added_at;

-- ============================================================================
-- NEW VIEWS for V10
-- ============================================================================

-- Inbox view: what each user sees in their support-chat thread list
-- Shows both sides (therapist and supporter) with their unread counts
CREATE OR REPLACE VIEW inbox_threads AS
SELECT
    st.id AS thread_id,
    c.id AS child_id, c.child_name,
    th.id AS therapist_id, th.full_name AS therapist_name,
    sp.id AS supporter_id, sp.full_name AS supporter_name, sp.role AS supporter_role,
    st.unread_therapist, st.unread_supporter,
    st.last_message_at,
    -- The most recent message text (for thread list preview)
    (SELECT content FROM support_messages WHERE thread_id = st.id ORDER BY sent_at DESC LIMIT 1) AS last_message_preview
FROM support_threads st
JOIN children c  ON st.child_id     = c.id
JOIN users th    ON st.therapist_id = th.id
JOIN users sp    ON st.supporter_id = sp.id
ORDER BY st.last_message_at DESC NULLS LAST;

-- Upcoming appointments per child (for context panel in support-chat)
CREATE OR REPLACE VIEW upcoming_appointments AS
SELECT
    a.id, a.child_id, c.child_name,
    a.created_by, u.full_name AS created_by_name,
    a.appt_date, a.appt_time, a.duration_min, a.mode, a.status, a.notes,
    (a.appt_date::TEXT || ' ' || a.appt_time::TEXT) AS appt_datetime_str
FROM appointments a
JOIN children c ON a.child_id = c.id
JOIN users u    ON a.created_by = u.id
WHERE a.status = 'scheduled'
  AND a.appt_date >= CURRENT_DATE
ORDER BY a.appt_date ASC, a.appt_time ASC;

-- ============================================================================
-- VERIFICATION QUERIES
-- ============================================================================

SELECT
    (SELECT COUNT(*) FROM users)            AS users_count,
    (SELECT COUNT(*) FROM children)         AS children_count,
    (SELECT COUNT(*) FROM child_supporters) AS supporters_count,
    (SELECT COUNT(*) FROM session_tokens)   AS tokens_count,
    (SELECT COUNT(*) FROM login_attempts)   AS attempts_count,
    (SELECT COUNT(*) FROM conversations)    AS conversations_count,
    (SELECT COUNT(*) FROM emotion_analysis) AS emotions_count,
    (SELECT COUNT(*) FROM risk_keywords)    AS risks_count,
    (SELECT COUNT(*) FROM sound_events)     AS sound_events_count,
    (SELECT COUNT(*) FROM mood_records)     AS mood_records_count,
    -- V10 new tables
    (SELECT COUNT(*) FROM appointments)     AS appointments_count,
    (SELECT COUNT(*) FROM supporter_notes)  AS notes_count,
    (SELECT COUNT(*) FROM support_threads)  AS threads_count,
    (SELECT COUNT(*) FROM support_messages) AS messages_count;

-- ============================================================================
-- WEB DASHBOARD QUERY EXAMPLES (V9 retained + V10 additions)
-- ============================================================================

/* --- APPOINTMENTS --- */

-- GET /api/appointments?created_by=:user_id&status=scheduled
/*
SELECT a.*, c.child_name, u.full_name AS created_by_name
FROM appointments a
JOIN children c ON a.child_id = c.id
JOIN users u    ON a.created_by = u.id
WHERE a.created_by = $1            -- filter by logged-in user
  AND a.status = 'scheduled'
ORDER BY a.appt_date ASC, a.appt_time ASC;
*/

-- POST /api/appointments (check for double-booking before insert)
/*
SELECT id FROM appointments
WHERE child_id = $1
  AND appt_date = $2
  AND appt_time = $3
  AND status = 'scheduled';
-- If row exists → 409 Conflict
-- Else → INSERT
*/

-- PATCH /api/appointments/:id/cancel (only creator can cancel)
/*
UPDATE appointments
SET status = 'cancelled', updated_at = NOW()
WHERE id = $1 AND created_by = $2;
*/

/* --- NOTES --- */

-- GET /api/notes?child_id=:id&category=observation
/*
SELECT sn.*, u.full_name AS author_name, u.role AS author_role, c.child_name
FROM supporter_notes sn
JOIN users u    ON sn.author_id = u.id
JOIN children c ON sn.child_id  = c.id
JOIN child_supporters cs ON cs.child_id = sn.child_id
WHERE sn.child_id = $1
  AND cs.supporter_id = $2    -- must have access to this child
  AND cs.is_active = TRUE
  AND ($3 IS NULL OR sn.category = $3::note_category)
ORDER BY sn.created_at DESC;
*/

-- DELETE /api/notes/:id (only author can delete)
/*
DELETE FROM supporter_notes WHERE id = $1 AND author_id = $2;
*/

/* --- INBOX / SUPPORT CHAT --- */

-- GET /api/inbox (threads for current user)
/*
SELECT * FROM inbox_threads
WHERE therapist_id = $1 OR supporter_id = $1;
*/

-- GET /api/inbox/:thread_id/messages
/*
SELECT sm.*, u.full_name AS sender_name, u.role AS sender_role
FROM support_messages sm
JOIN users u ON sm.sender_id = u.id
WHERE sm.thread_id = $1
ORDER BY sm.sent_at ASC;
*/

-- POST /api/inbox/:thread_id/messages (send message + update thread)
/*
BEGIN;
INSERT INTO support_messages (thread_id, sender_id, content)
VALUES ($1, $2, $3);

UPDATE support_threads
SET last_message_at = NOW(),
    -- increment unread for the OTHER party
    unread_therapist = CASE WHEN $2 != therapist_id THEN unread_therapist + 1 ELSE unread_therapist END,
    unread_supporter = CASE WHEN $2 != supporter_id THEN unread_supporter + 1 ELSE unread_supporter END
WHERE id = $1;
COMMIT;
*/

-- PATCH /api/inbox/:thread_id/read (mark as read, reset unread counter)
/*
UPDATE support_threads
SET unread_therapist = CASE WHEN $2 = therapist_id THEN 0 ELSE unread_therapist END,
    unread_supporter = CASE WHEN $2 = supporter_id THEN 0 ELSE unread_supporter END
WHERE id = $1;
*/

-- ============================================================================
-- Expected Verification Output (V10):
-- ============================================================================
/*
users_count:         6
children_count:      3
supporters_count:    6
tokens_count:        0
attempts_count:      0
conversations_count: 7
emotions_count:      4
risks_count:         2
sound_events_count:  6
mood_records_count:  17
appointments_count:  5   (NEW)
notes_count:         7   (NEW)
threads_count:       3   (NEW)
messages_count:      8   (NEW)
*/

-- ============================================================================
-- END OF SCHEMA V10
-- ============================================================================