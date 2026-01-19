<?php
/**
 * Migration Script: Add 'failed' status to internships table
 * 
 * This script updates the internships table to include 'failed' as a valid status option.
 * Run this script once to update your existing database.
 */

require_once __DIR__ . '/includes/db.php';

try {
    echo "Starting migration: Add 'failed' status to internships table...\n";
    
    // Alter the internships table to add 'failed' status
    $sql = "ALTER TABLE internships 
            MODIFY COLUMN status ENUM('active', 'inactive', 'filled', 'failed', 'completed', 'cancelled') DEFAULT 'active'";
    
    $pdo->exec($sql);
    
    echo "✓ Migration completed successfully!\n";
    echo "The internships table now supports the following statuses:\n";
    echo "  - Active\n";
    echo "  - Inactive\n";
    echo "  - Filled\n";
    echo "  - Failed (NEW)\n";
    echo "  - Completed\n";
    echo "  - Cancelled\n";
    
} catch(PDOException $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
    exit(1);
}
