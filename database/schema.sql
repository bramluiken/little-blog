-- Little Blog Database Schema
-- PostgreSQL Database Schema for Blurts Microblogging Platform
--
-- This schema implements a unified device-based authentication system
-- where both guests and admins use the same identity and device session mechanism.
-- No passwords required - all authentication is via email verification.

-- =============================================================================
-- DROP EXISTING TABLES (for clean reinstalls)
-- =============================================================================

DROP TABLE IF EXISTS replies CASCADE;
DROP TABLE IF EXISTS messages CASCADE;
DROP TABLE IF EXISTS device_sessions CASCADE;
DROP TABLE IF EXISTS identities CASCADE;
DROP TABLE IF EXISTS blurts CASCADE;
DROP TABLE IF EXISTS themes CASCADE;

-- =============================================================================
-- CORE TABLES
-- =============================================================================

-- Blurts: The main content (posts)
CREATE TABLE blurts (
    id SERIAL PRIMARY KEY,
    identity_id INTEGER NOT NULL,  -- Will reference identities.id
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Themes: Theme configuration (filesystem is source of truth)
CREATE TABLE themes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    active BOOLEAN DEFAULT FALSE,
    settings_json TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================================================
-- UNIFIED AUTHENTICATION SYSTEM
-- =============================================================================

-- Identities: Unified identity for both guests and admins
-- Admins have is_admin=TRUE, guests have is_admin=FALSE
CREATE TABLE identities (
    id SERIAL PRIMARY KEY,
    verified_email VARCHAR(255) UNIQUE NOT NULL,
    canonical_name VARCHAR(100) NOT NULL,
    verification_token VARCHAR(255),
    is_admin BOOLEAN DEFAULT FALSE NOT NULL,
    language VARCHAR(5) DEFAULT 'en' NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Device Sessions: Per-device authentication sessions
-- Each device gets its own session with JWT token
-- Sessions never expire (permanent authentication)
CREATE TABLE device_sessions (
    id SERIAL PRIMARY KEY,
    device_token_hash VARCHAR(255) UNIQUE NOT NULL,
    identity_id INTEGER REFERENCES identities(id) ON DELETE SET NULL,
    device_fingerprint TEXT,
    ip_address VARCHAR(45),
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    language VARCHAR(5) DEFAULT 'en' NOT NULL,
    last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================================================
-- CONTENT INTERACTION TABLES
-- =============================================================================

-- Replies: Public replies to blurts (linked to identities)
CREATE TABLE replies (
    id SERIAL PRIMARY KEY,
    blurt_id INTEGER NOT NULL REFERENCES blurts(id) ON DELETE CASCADE,
    identity_id INTEGER NOT NULL REFERENCES identities(id) ON DELETE CASCADE,
    device_session_id INTEGER REFERENCES device_sessions(id) ON DELETE SET NULL,
    content TEXT NOT NULL,
    parent_reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Messages: Private messages between identities and admin
CREATE TABLE messages (
    id SERIAL PRIMARY KEY,
    identity_id INTEGER NOT NULL REFERENCES identities(id) ON DELETE CASCADE,
    device_session_id INTEGER REFERENCES device_sessions(id) ON DELETE SET NULL,
    from_guest BOOLEAN NOT NULL DEFAULT TRUE,
    subject VARCHAR(255),
    content TEXT NOT NULL,
    email_message_id VARCHAR(255),
    parent_message_id INTEGER REFERENCES messages(id) ON DELETE SET NULL,
    read_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================================================
-- FOREIGN KEY CONSTRAINTS
-- =============================================================================

-- Add foreign key for blurts -> identities
ALTER TABLE blurts
    ADD CONSTRAINT fk_blurts_identity
    FOREIGN KEY (identity_id) REFERENCES identities(id) ON DELETE CASCADE;

-- =============================================================================
-- INDEXES FOR PERFORMANCE
-- =============================================================================

-- Blurts indexes
CREATE INDEX idx_blurts_identity_id ON blurts(identity_id);
CREATE INDEX idx_blurts_created_at ON blurts(created_at DESC);

-- Themes indexes
CREATE INDEX idx_themes_active ON themes(active);
CREATE INDEX idx_themes_name ON themes(name);

-- Identities indexes
CREATE INDEX idx_identities_verified_email ON identities(verified_email);
CREATE INDEX idx_identities_verification_token ON identities(verification_token);
CREATE INDEX idx_identities_is_admin ON identities(is_admin);
CREATE INDEX idx_identities_language ON identities(language);

-- Device sessions indexes
CREATE INDEX idx_device_sessions_token_hash ON device_sessions(device_token_hash);
CREATE INDEX idx_device_sessions_email ON device_sessions(email);
CREATE INDEX idx_device_sessions_identity_id ON device_sessions(identity_id);
CREATE INDEX idx_device_sessions_verification_token ON device_sessions(verification_token);
CREATE INDEX idx_device_sessions_last_active ON device_sessions(last_active_at);

-- Replies indexes
CREATE INDEX idx_replies_blurt_id ON replies(blurt_id);
CREATE INDEX idx_replies_identity_id ON replies(identity_id);
CREATE INDEX idx_replies_device_session_id ON replies(device_session_id);
CREATE INDEX idx_replies_parent_id ON replies(parent_reply_id);
CREATE INDEX idx_replies_created_at ON replies(created_at DESC);

-- Messages indexes
CREATE INDEX idx_messages_identity_id ON messages(identity_id);
CREATE INDEX idx_messages_device_session_id ON messages(device_session_id);
CREATE INDEX idx_messages_email_message_id ON messages(email_message_id);
CREATE INDEX idx_messages_created_at ON messages(created_at DESC);
CREATE INDEX idx_messages_read_at ON messages(read_at);

-- =============================================================================
-- TRIGGERS FOR AUTO-UPDATE TIMESTAMPS
-- =============================================================================

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Apply triggers to tables with updated_at
CREATE TRIGGER update_blurts_updated_at BEFORE UPDATE ON blurts
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_themes_updated_at BEFORE UPDATE ON themes
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_identities_updated_at BEFORE UPDATE ON identities
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_device_sessions_updated_at BEFORE UPDATE ON device_sessions
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_replies_updated_at BEFORE UPDATE ON replies
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- =============================================================================
-- INITIAL DATA
-- =============================================================================

-- Note: No default admin user created
-- Use the /install route to create your first admin account via web interface
-- This ensures proper email verification and device-based authentication setup

-- Note: Themes are auto-discovered from filesystem
-- Run: php scripts/init-themes.php to populate themes table from themes/ directory

-- =============================================================================
-- SCHEMA NOTES
-- =============================================================================

-- Authentication System:
-- - No passwords: All auth via email verification
-- - Device-based: Each device gets unique JWT token
-- - Never expires: Permanent sessions (manually revocable)
-- - Unified: Guests and admins use same system (is_admin flag differentiates)
-- - Multi-device: Same identity can authenticate on multiple devices

-- Identity Types:
-- - Guest: is_admin = FALSE (can reply, send messages)
-- - Admin: is_admin = TRUE (can post blurts, manage content)

-- Device Sessions:
-- - Stores per-device authentication info
-- - JWT token hash stored for verification
-- - Can be revoked independently
-- - Tracks last activity for security

-- Content Ownership:
-- - Blurts owned by identities (admins only)
-- - Replies owned by identities (linked to device session)
-- - Messages owned by identities (linked to device session)

-- Language Support:
-- - Stored at identity level (canonical_name)
-- - Also tracked per device_session for flexibility
-- - Default: 'en' (English)
-- - Available: 'en', 'nl' (see src/config/app.php)
