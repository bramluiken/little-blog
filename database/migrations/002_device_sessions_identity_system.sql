-- Migration: Device Sessions and Identity System
-- Replaces the old guests/guest_sessions tables with a new device-centric authentication system
-- This migration provides:
-- 1. Device-based sessions that never expire
-- 2. Unified guest identities when multiple devices share a verified email
-- 3. Shared verification links that work across devices
-- 4. Conditional verification based on email uniqueness

-- Drop old tables and dependencies completely (no backward compatibility)
DROP TABLE IF EXISTS replies CASCADE;
DROP TABLE IF EXISTS messages CASCADE;
DROP TABLE IF EXISTS guest_sessions CASCADE;
DROP TABLE IF EXISTS guests CASCADE;

-- Guest Identities: Unified identity across verified devices with same email
CREATE TABLE guest_identities (
    id SERIAL PRIMARY KEY,
    verified_email VARCHAR(255) UNIQUE NOT NULL,
    canonical_name VARCHAR(100) NOT NULL,
    verification_token VARCHAR(255), -- Shared token for all unverified devices
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Device Sessions: Per-device authentication, can share email across devices
CREATE TABLE device_sessions (
    id SERIAL PRIMARY KEY,
    device_token_hash VARCHAR(255) UNIQUE NOT NULL,
    guest_identity_id INTEGER REFERENCES guest_identities(id) ON DELETE SET NULL,
    device_fingerprint TEXT,
    ip_address VARCHAR(45),
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255), -- Shared across devices with same email
    language VARCHAR(5) DEFAULT 'en' NOT NULL,
    last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Indexes for performance
CREATE INDEX idx_device_sessions_token_hash ON device_sessions(device_token_hash);
CREATE INDEX idx_device_sessions_email ON device_sessions(email);
CREATE INDEX idx_device_sessions_identity_id ON device_sessions(guest_identity_id);
CREATE INDEX idx_device_sessions_verification_token ON device_sessions(verification_token);
CREATE INDEX idx_device_sessions_last_active ON device_sessions(last_active_at);
CREATE INDEX idx_guest_identities_verified_email ON guest_identities(verified_email);
CREATE INDEX idx_guest_identities_verification_token ON guest_identities(verification_token);

-- Update trigger for guest_identities
CREATE TRIGGER update_guest_identities_updated_at BEFORE UPDATE ON guest_identities
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Update trigger for device_sessions
CREATE TRIGGER update_device_sessions_updated_at BEFORE UPDATE ON device_sessions
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Replies table (public replies to blurts)
-- Now references guest_identity_id instead of individual device
CREATE TABLE replies (
    id SERIAL PRIMARY KEY,
    blurt_id INTEGER NOT NULL REFERENCES blurts(id) ON DELETE CASCADE,
    guest_identity_id INTEGER NOT NULL REFERENCES guest_identities(id) ON DELETE CASCADE,
    device_session_id INTEGER REFERENCES device_sessions(id) ON DELETE SET NULL,
    content TEXT NOT NULL,
    parent_reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Messages table (private messages between admin and guests)
-- Now references guest_identity_id instead of individual device
CREATE TABLE messages (
    id SERIAL PRIMARY KEY,
    guest_identity_id INTEGER NOT NULL REFERENCES guest_identities(id) ON DELETE CASCADE,
    device_session_id INTEGER REFERENCES device_sessions(id) ON DELETE SET NULL,
    from_guest BOOLEAN NOT NULL DEFAULT TRUE,
    subject VARCHAR(255),
    content TEXT NOT NULL,
    email_message_id VARCHAR(255),
    parent_message_id INTEGER REFERENCES messages(id) ON DELETE SET NULL,
    read_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Indexes for replies
CREATE INDEX idx_replies_blurt_id ON replies(blurt_id);
CREATE INDEX idx_replies_guest_identity_id ON replies(guest_identity_id);
CREATE INDEX idx_replies_device_session_id ON replies(device_session_id);
CREATE INDEX idx_replies_parent_id ON replies(parent_reply_id);
CREATE INDEX idx_replies_created_at ON replies(created_at);

-- Indexes for messages
CREATE INDEX idx_messages_guest_identity_id ON messages(guest_identity_id);
CREATE INDEX idx_messages_device_session_id ON messages(device_session_id);
CREATE INDEX idx_messages_email_message_id ON messages(email_message_id);
CREATE INDEX idx_messages_created_at ON messages(created_at DESC);

-- Update triggers for replies and messages
CREATE TRIGGER update_replies_updated_at BEFORE UPDATE ON replies
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

-- Note: Sessions never expire. No cleanup function needed.
-- Devices authenticate once and maintain permanent session via device token.
