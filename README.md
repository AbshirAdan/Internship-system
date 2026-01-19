# Internship Management System

## Project Overview

The Internship Management System is a comprehensive web-based platform built using PHP, MySQL, and Bootstrap 5. It facilitates the management of internships by connecting students, companies, and administrators in a streamlined manner. The system provides role-based access control, enabling different user types to perform specific functions related to internship placement and tracking.

## Detailed System Description

The Internship Management System is designed to streamline the entire internship process from application to completion. The system operates on a three-tier architecture connecting students seeking internship opportunities, companies offering internships, and administrators overseeing the entire ecosystem.

The system begins with user registration where students and companies can sign up. Companies must submit verification documents for admin approval before gaining access. Once approved, companies can post internship opportunities with detailed descriptions, requirements, and application deadlines.

Students can browse available internships, view detailed information, and submit applications along with cover letters and resumes. The system tracks application status (pending, reviewed, accepted, rejected) and sends notifications to keep all parties informed.

Administrators have full oversight of the system, managing user accounts, approving company registrations, monitoring all applications, and generating comprehensive reports. The system also includes attendance tracking for ongoing internships and progress reporting functionality.

The database is normalized with relationships between users, students, companies, internships, applications, attendance records, and progress reports. All data operations use secure prepared statements to prevent SQL injection attacks, and file uploads are validated for security.

## System Roles

### Admin

**Features:**
- Comprehensive user management (view, edit, delete students and companies)
- Company registration approval/rejection
- Full internship oversight and management
- Application monitoring and assignment
- Student and company profile management
- Attendance tracking oversight
- Report generation and analytics
- System-wide notifications
- Dashboard with key performance metrics

**What the role can do:**
- Approve or reject company registrations
- View all students, companies, and internships in the system
- Assign students to internships directly
- Monitor attendance and progress reports
- Generate various system reports
- Manage system settings and configurations
- View detailed statistics and analytics

**How it works in the system:**
The admin acts as the central authority with complete access to all system data. They oversee the entire internship ecosystem, ensuring smooth operations between students and companies. Admins can intervene in any process, assign students to internships when needed, and maintain the integrity of the system.

### Company

**Features:**
- Create and manage internship listings
- View and manage student applications
- Review student profiles, cover letters, and resumes
- Accept or reject applicants
- Manage company profile and information
- Track application statistics
- Attendance monitoring for assigned interns
- Progress report generation
- Dashboard with recent applications

**What the role can do:**
- Post new internship opportunities
- Review submitted applications
- Update application statuses (pending, reviewed, accepted, rejected)
- Download student resumes and view cover letters
- Generate progress reports for interns
- Update company profile information
- View statistics about applications to their postings

**How it works in the system:**
Companies serve as internship providers, posting opportunities and selecting suitable candidates. They manage their own listings and interact with student applications. Once students are accepted, companies can monitor their progress and generate reports.

### Student

**Features:**
- User registration and profile management
- Browse available internships
- Apply for internships with cover letters and resumes
- Track application status
- Attendance recording for current internships
- Profile management with image upload
- Notification system
- View assigned internships
- Progress report viewing

**What the role can do:**
- Create and update personal profile
- Search and apply for internships
- Upload cover letters and resumes
- Track application progress
- Record daily attendance for active internships
- View accepted internship details
- Update personal information and profile picture

**How it works in the system:**
Students are the primary seekers in the system, applying for available internships. They submit applications with supporting documents and track their progress. Once accepted, they can record attendance and access their internship details.

## Project File Structure

```
internship-system/
├── admin/                    # Administrator module
│   ├── dashboard.php        # Admin dashboard with analytics
│   ├── students.php         # Manage student accounts
│   ├── companies.php        # Manage company accounts
│   ├── internships.php      # Manage all internships
│   ├── applications.php     # View all applications
│   ├── view_student.php     # View student details
│   ├── view_company.php     # View company details
│   ├── view_internship.php  # View internship details
│   ├── assign_from_app.php  # Assign internships from applications
│   ├── attendance.php       # Manage attendance records
│   ├── reports.php          # Generate system reports
│   └── notifications.php    # System notifications
├── company/                  # Company module
│   ├── dashboard.php        # Company dashboard
│   ├── internships.php      # Manage company internships
│   ├── applicants.php       # View and manage applicants
│   ├── profile.php          # Company profile management
│   ├── evaluation.php       # Evaluation management
│   ├── progress_reports.php # Progress report management
│   └── view_internship.php  # View internship details
├── student/                  # Student module
│   ├── dashboard.php        # Student dashboard
│   ├── internships.php      # Browse and apply for internships
│   ├── profile.php          # Student profile management
│   ├── attendance.php       # Attendance tracking
│   ├── reports.php          # Progress reports
│   ├── notifications.php    # View notifications
│   └── apply_internship.php # Apply for specific internship
├── auth/                     # Authentication module
│   ├── login.php            # User login
│   ├── register.php         # User registration
│   └── logout.php           # User logout
├── includes/                 # Shared components
│   ├── header.php           # Page header component
│   ├── sidebar.php          # Navigation sidebar
│   ├── footer.php           # Page footer component
│   ├── auth_check.php       # Authentication middleware
│   ├── db.php               # Database connection
│   └── permission_check.php # Permission verification
├── assets/                   # Static assets
│   ├── css/                 # Stylesheets
│   │   └── style.css        # Main stylesheet
│   └── js/                  # JavaScript files
│       └── main.js          # Main JavaScript
├── uploads/                  # File uploads
│   ├── documents/           # Company verification documents
│   ├── profile_images/      # User profile images
│   └── resumes/             # Student resumes
├── database.sql              # Database schema and initial data
├── index.php                 # Landing page
└── README.md                 # Project documentation
```

## System Connection Using PHP and MySQL

The system connects PHP and MySQL through a robust database abstraction layer. The connection is established in `includes/db.php` using PDO (PHP Data Objects) with the following configuration:

- **Connection Method**: PDO with MySQL driver
- **Security**: Prepared statements for all database queries to prevent SQL injection
- **Encoding**: UTF-8 for proper international character support
- **Error Handling**: Exception-based error handling with graceful degradation
- **Credentials**: Stored securely in configuration file with default XAMPP settings

The system follows best practices for database interaction:
- All user inputs are sanitized before database operations
- Session-based authentication ensures only authorized users access data
- Foreign key relationships maintain data integrity
- Transactions are used for complex operations
- Connection pooling is optimized for performance

## Setup and Installation Instructions

### Prerequisites
- XAMPP (or similar stack) with Apache and MySQL
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Modern web browser

### Installation Steps

1. **Download the Project**
   - Extract the project files to your XAMPP htdocs directory
   - Path should be: `C:/xampp/htdocs/internship-system/`

2. **Start Services**
   - Launch XAMPP Control Panel
   - Start Apache and MySQL services

3. **Database Setup**
   - Open phpMyAdmin in your browser (http://localhost/phpmyadmin)
   - Create a new database named "internship_system"
   - Import the `database.sql` file from the project root

4. **Configure Database Connection**
   - Open `includes/db.php` in a text editor
   - Verify database credentials match your MySQL setup
   - Default settings: host=localhost, database=internship_system, username=root, password=123

5. **Set File Permissions**
   - Ensure the `uploads/` directory has write permissions for file uploads

6. **Run the Application**
   - Open your browser and navigate to http://localhost/internship-system
   - Access the system using the appropriate login credentials

### Default Accounts
- **Admin**: Username: admin@example.com, Password: admin123
- **Company**: Sample company accounts after registration and approval
- **Student**: Student accounts created through registration

## Project Team Information

**Technology**: PHP
**Title**: Internship Management System

**Team Members**:
- Name: Abshir Adan Hassan — ID: C1220665
- Name: Yahye Ali Gacal — ID: C1220989
- Name: Cabdulaahi Cabdi Axmed — ID: C1220988
- Name: Shukri Hussein Doyow — ID: C1221161