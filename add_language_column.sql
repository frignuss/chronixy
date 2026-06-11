-- Add language column to users table for multi-language support
ALTER TABLE users ADD COLUMN language VARCHAR(2) DEFAULT 'en';
