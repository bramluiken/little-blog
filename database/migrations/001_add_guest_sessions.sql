-- Migration: Add guest_sessions table for multi-device authentication
-- This allows guests to be authenticated on multiple devices simultaneously

CREATE TABLE guest_sessions (
    id SERIAL PRIMARY KEY,
    guest_id INTEGER NOT NULL REFERENCES guests(id) ON DELETE CASCADE,
    jwt_token_hash VARCHAR(255) UNIQUE NOT NULL,
    user_agent TEXT,
    ip_address VARCHAR(45),
    last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Index for fast token lookups
CREATE INDEX idx_guest_sessions_jwt_token_hash ON guest_sessions(jwt_token_hash);
CREATE INDEX idx_guest_sessions_guest_id ON guest_sessions(guest_id);
CREATE INDEX idx_guest_sessions_last_active ON guest_sessions(last_active_at);

-- Optional: Clean up old sessions (older than 30 days of inactivity)
CREATE OR REPLACE FUNCTION cleanup_old_guest_sessions()
RETURNS void AS $$
BEGIN
    DELETE FROM guest_sessions
    WHERE last_active_at < CURRENT_TIMESTAMP - INTERVAL '30 days';
END;
$$ LANGUAGE plpgsql;

-- Note: The jwt_token_hash column in guests table becomes deprecated
-- but we keep it for backwards compatibility during migration
