-- Migration to add 'failed' status to internships table
-- Run this script to update your existing database

ALTER TABLE internships 
MODIFY COLUMN status ENUM('active', 'inactive', 'filled', 'failed', 'completed', 'cancelled') DEFAULT 'active';
