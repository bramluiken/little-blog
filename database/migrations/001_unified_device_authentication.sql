-- Migration: Unified Device-Based Authentication System
-- Complete replacement of authentication system - NO BACKWARD COMPATIBILITY
-- Drops old tables (users, guests, guest_sessions) and creates unified system
-- Both guests and admins use device-based JWT authentication with identities table

-- =============================================================================
-- STEP 1: Drop all old authentication tables
-- =============================================================================

-- Drop dependent tables first
DROP TABLE IF EXISTS replies CASCADE;
DROP TABLE IF EXISTS messages CASCADE;

-- Drop old authentication tables
DROP TABLE IF EXISTS guest_sessions CASCADE;
DROP TABLE IF EXISTS guests CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- =============================================================================
-- STEP 2: Create unified identities table
-- =============================================================================

-- Identities: Unified identity for both guests (is_admin=FALSE) and admins (is_admin=TRUE)
CREATE TABLE identities (
    id SERIAL PRIMARY KEY,
    verified_email VARCHAR(255) UNIQUE NOT NULL,
    canonical_name VARCHAR(100) NOT NULL,
    verification_token VARCHAR(255),
    is_admin BOOLEAN DEFAULT FALSE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================================================
-- STEP 3: Create device sessions table
-- =============================================================================

-- Device Sessions: Per-device authentication for both guests and admins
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
-- STEP 4: Create replies and messages tables
-- =============================================================================

-- Replies: Public replies to blurts (linked to identities, not devices)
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

-- Messages: Private messages between admin and users (linked to identities)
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
-- STEP 5: Create indexes for performance
-- =============================================================================

-- Identities indexes
CREATE INDEX idx_identities_verified_email ON identities(verified_email);
CREATE INDEX idx_identities_verification_token ON identities(verification_token);
CREATE INDEX idx_identities_is_admin ON identities(is_admin);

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
CREATE INDEX idx_replies_created_at ON replies(created_at);

-- Messages indexes
CREATE INDEX idx_messages_identity_id ON messages(identity_id);
CREATE INDEX idx_messages_device_session_id ON messages(device_session_id);
CREATE INDEX idx_messages_email_message_id ON messages(email_message_id);
CREATE INDEX idx_messages_created_at ON messages(created_at DESC);

-- =============================================================================
-- STEP 6: Create update triggers
-- =============================================================================

-- Identity updates trigger
CREATE TRIGGER update_identities_updated_at BEFORE UPDATE ON identities
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Device sessions updates trigger
CREATE TRIGGER update_device_sessions_updated_at BEFORE UPDATE ON device_sessions
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Replies updates trigger
CREATE TRIGGER update_replies_updated_at BEFORE UPDATE ON replies
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- =============================================================================
-- NOTES
-- =============================================================================

-- ✅ No backward compatibility - clean break from old system
-- ✅ Admin accounts deleted - must use /install to create first admin
-- ✅ Guest accounts deleted - guests must re-authenticate
-- ✅ Sessions never expire - permanent device authentication
-- ✅ Email verification required for admin security
-- ✅ Shared verification links across devices
-- ✅ Unified system: admins are special identities (is_admin=TRUE)

-- After running this migration:
-- 1. Visit /install to create first admin account
-- 2. Admin verifies email to access admin panel
-- 3. Guests re-authenticate with email (new or returning)
-- 4. All old sessions/accounts are deleted (fresh start)
