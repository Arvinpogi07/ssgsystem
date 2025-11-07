<?php
/**
 * Database Initialization Script
 * This script initializes the database with the schema
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ssgsystem');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully or already exists\n";
} else {
    echo "Error creating database: " . $conn->error . "\n";
}

// Select database
$conn->select_db(DB_NAME);

// Create tables in the correct order to handle foreign key dependencies
$tables = [
    // Users table (no dependencies)
    "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        email VARCHAR(100) UNIQUE,
        first_name VARCHAR(50) NOT NULL,
        last_name VARCHAR(50) NOT NULL,
        role ENUM('admin', 'sas', 'campus_director', 'adviser', 'co_adviser', 'ssg', 'student', 'federation_admin') NOT NULL,
        campus VARCHAR(100),
        department VARCHAR(100),
        contact_number VARCHAR(20),
        profile_picture VARCHAR(255),
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )",
    
    // Announcements table (depends on users)
    "CREATE TABLE IF NOT EXISTS announcements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        content TEXT NOT NULL,
        posted_by INT NOT NULL,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Documents table (depends on users)
    "CREATE TABLE IF NOT EXISTS documents (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        description TEXT,
        file_path VARCHAR(255) NOT NULL,
        file_type ENUM('pdf', 'doc', 'docx') NOT NULL,
        submitted_by INT NOT NULL,
        status ENUM('pending', 'returned', 'approved') DEFAULT 'pending',
        submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (submitted_by) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Document reviews table (depends on documents and users)
    "CREATE TABLE IF NOT EXISTS document_reviews (
        id INT AUTO_INCREMENT PRIMARY KEY,
        document_id INT NOT NULL,
        reviewer_id INT NOT NULL,
        comments TEXT,
        status ENUM('pending', 'returned', 'approved') NOT NULL,
        reviewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
        FOREIGN KEY (reviewer_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Feedback table (depends on users)
    "CREATE TABLE IF NOT EXISTS feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        subject VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        status ENUM('open', 'in_progress', 'resolved') DEFAULT 'open',
        response TEXT,
        responded_by INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (responded_by) REFERENCES users(id) ON DELETE SET NULL
    )",
    
    // Chat messages table (depends on users)
    "CREATE TABLE IF NOT EXISTS chat_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        sender_id INT NOT NULL,
        receiver_id INT NOT NULL,
        message TEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Notifications table (depends on users)
    "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        is_read BOOLEAN DEFAULT FALSE,
        related_type ENUM('document', 'announcement', 'feedback', 'chat'),
        related_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Activity logs table (depends on users)
    "CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action VARCHAR(255) NOT NULL,
        description TEXT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    // Announcement comments table (depends on announcements and users)
    "CREATE TABLE IF NOT EXISTS announcement_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        announcement_id INT NOT NULL,
        user_id INT NOT NULL,
        comment TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )"
];

// Execute table creation statements
echo "Creating tables...\n";
foreach ($tables as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Table created successfully\n";
    } else {
        echo "Error creating table: " . $conn->error . "\n";
    }
}

// Insert sample data
$sample_data = [
    // Insert sample users
    "INSERT IGNORE INTO users (username, password, email, first_name, last_name, role, campus, department) VALUES
    ('admin', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@omsc.edu.ph', 'Admin', 'User', 'admin', 'Main Campus', 'Administration'),
    ('sas_coordinator', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'sas@omsc.edu.ph', 'SAS', 'Coordinator', 'sas', 'Main Campus', 'Student Affairs'),
    ('campus_director', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'director@omsc.edu.ph', 'Campus', 'Director', 'campus_director', 'Main Campus', 'Administration'),
    ('adviser', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'adviser@omsc.edu.ph', 'SSG', 'Adviser', 'adviser', 'Main Campus', 'Student Affairs'),
    ('co_adviser', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'coadviser@omsc.edu.ph', 'SSG', 'Co-Adviser', 'co_adviser', 'Main Campus', 'Student Affairs'),
    ('ssg_officer', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ssg@omsc.edu.ph', 'SSG', 'Officer', 'ssg', 'Main Campus', 'Student Government'),
    ('student', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student@omsc.edu.ph', 'Student', 'User', 'student', 'Main Campus', 'College of Arts and Sciences')",
    
    // Insert sample announcements
    "INSERT IGNORE INTO announcements (title, content, posted_by, is_active) VALUES
    ('Welcome to the New SSG Platform', 'We are excited to launch our new digital governance platform for student affairs.', 1, 1),
    ('Upcoming Campus Event', 'Join us for the annual student leadership conference on November 15th.', 1, 1)",
    
    // Insert sample documents
    "INSERT IGNORE INTO documents (title, description, file_path, file_type, submitted_by, status) VALUES
    ('Constitution Proposal', 'Draft of the new SSG constitution for review.', '/uploads/constitution.pdf', 'pdf', 6, 'pending'),
    ('Event Budget Request', 'Budget proposal for the upcoming cultural fest.', '/uploads/budget.docx', 'docx', 6, 'approved')",
    
    // Insert forum categories
    "INSERT IGNORE INTO forum_categories (name, description) VALUES
    ('General Discussion', 'General topics and discussions for all students'),
    ('Academic Support', 'Questions and discussions about courses, exams, and academic matters'),
    ('Campus Life', 'Discussions about campus events, activities, and student life'),
    ('Technical Support', 'Help with technical issues related to the platform or campus systems'),
    ('Feedback & Suggestions', 'Share your feedback and suggestions for improving the SSG platform')"
];

echo "Inserting sample data...\n";
foreach ($sample_data as $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Sample data inserted successfully\n";
    } else {
        echo "Error inserting sample data: " . $conn->error . "\n";
    }
}

$conn->close();
echo "Database initialization complete!\n";
?>