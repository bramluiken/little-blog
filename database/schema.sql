-- Little Blog Database Schema
-- PostgreSQL Database Schema for Blurts Microblogging Platform

-- Drop tables if they exist (for clean reinstalls)
DROP TABLE IF EXISTS replies CASCADE;
DROP TABLE IF EXISTS messages CASCADE;
DROP TABLE IF EXISTS guests CASCADE;
DROP TABLE IF EXISTS blurts CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TABLE IF EXISTS themes CASCADE;

-- Users table (single admin user)
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Blurts table (the main content)
CREATE TABLE blurts (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Themes table (for customizable template system)
CREATE TABLE themes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) UNIQUE NOT NULL,
    display_name VARCHAR(100) NOT NULL,
    active BOOLEAN DEFAULT FALSE,
    settings_json TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Guests table (for JWT-authenticated guest users)
CREATE TABLE guests (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    jwt_token_hash VARCHAR(255) NOT NULL,
    email_verified BOOLEAN DEFAULT FALSE,
    verification_token VARCHAR(255),
    last_active_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Replies table (public replies to blurts)
CREATE TABLE replies (
    id SERIAL PRIMARY KEY,
    blurt_id INTEGER NOT NULL REFERENCES blurts(id) ON DELETE CASCADE,
    guest_id INTEGER NOT NULL REFERENCES guests(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    parent_reply_id INTEGER REFERENCES replies(id) ON DELETE CASCADE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Messages table (private messages between admin and guests)
CREATE TABLE messages (
    id SERIAL PRIMARY KEY,
    guest_id INTEGER NOT NULL REFERENCES guests(id) ON DELETE CASCADE,
    from_guest BOOLEAN NOT NULL DEFAULT TRUE,
    subject VARCHAR(255),
    content TEXT NOT NULL,
    email_message_id VARCHAR(255), -- For tracking email thread
    parent_message_id INTEGER REFERENCES messages(id) ON DELETE SET NULL,
    read_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create indexes for better performance
CREATE INDEX idx_blurts_user_id ON blurts(user_id);
CREATE INDEX idx_blurts_created_at ON blurts(created_at DESC);
CREATE INDEX idx_themes_active ON themes(active);
CREATE INDEX idx_guests_email ON guests(email);
CREATE INDEX idx_guests_jwt_token_hash ON guests(jwt_token_hash);
CREATE INDEX idx_replies_blurt_id ON replies(blurt_id);
CREATE INDEX idx_replies_guest_id ON replies(guest_id);
CREATE INDEX idx_replies_parent_id ON replies(parent_reply_id);
CREATE INDEX idx_replies_created_at ON replies(created_at);
CREATE INDEX idx_messages_guest_id ON messages(guest_id);
CREATE INDEX idx_messages_email_message_id ON messages(email_message_id);
CREATE INDEX idx_messages_created_at ON messages(created_at DESC);

-- Insert default admin user (password: admin123 - CHANGE THIS!)
-- Password hash for 'admin123' using bcrypt
INSERT INTO users (username, password_hash, email)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@example.com');

-- Note: Themes are auto-discovered from the themes/ directory
-- The database only stores which theme is currently active
-- Run the theme initialization script to populate this table: php scripts/init-themes.php

-- Function to update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- Triggers to auto-update updated_at
CREATE TRIGGER update_users_updated_at BEFORE UPDATE ON users
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_blurts_updated_at BEFORE UPDATE ON blurts
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_themes_updated_at BEFORE UPDATE ON themes
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_guests_updated_at BEFORE UPDATE ON guests
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();

CREATE TRIGGER update_replies_updated_at BEFORE UPDATE ON replies
    FOR EACH ROW EXECUTE FUNCTION update_updated_at_column();
