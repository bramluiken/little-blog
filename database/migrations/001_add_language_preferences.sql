-- Migration: Add language preference support
-- Date: 2025-10-28
-- Description: Adds language preference columns to users and guests tables

-- Add language preference to users table
ALTER TABLE users
ADD COLUMN language VARCHAR(5) DEFAULT 'en' NOT NULL;

-- Add language preference to guests table
ALTER TABLE guests
ADD COLUMN language VARCHAR(5) DEFAULT 'en' NOT NULL;

-- Add comment for documentation
COMMENT ON COLUMN users.language IS 'User preferred language (ISO 639-1 code)';
COMMENT ON COLUMN guests.language IS 'Guest preferred language (ISO 639-1 code)';

-- Create index for language filtering (if needed in future)
CREATE INDEX idx_users_language ON users(language);
CREATE INDEX idx_guests_language ON guests(language);
