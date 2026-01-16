# Internship Management System

## Project Overview

The Internship Management System is a comprehensive web-based platform built using PHP, MySQL, and Bootstrap 5. It facilitates the management of internships by connecting students, companies, and administrators in a streamlined manner. The system provides role-based access control, enabling different user types to perform specific functions related to internship placement and tracking.

## Features

### Student Features
- User registration and authentication
- Profile management with image upload capability
- Browse and apply for available internships
- Submit cover letters and resumes with applications
- Track application status (pending, accepted, rejected)
- View and manage attendance records
- Generate and view reports
- Receive notifications about application status

### Company Features
- Company registration (requires admin approval)
- Create and manage internship listings
- View and manage student applications
- Review student cover letters and resumes
- Accept or reject applicants
- Manage company profile and information
- View recent applications dashboard

### Administrator Features
- Manage all users (students and companies)
- Approve company registrations
- Oversee all internships and applications
- View comprehensive analytics and statistics
- Manage system notifications
- Admin dashboard with key metrics

## System Architecture

### Technology Stack
- **Backend**: PHP (Procedural Programming)
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, Bootstrap 5
- **JavaScript**: Client-side interactions
- **Authentication**: PHP Sessions with secure password hashing

### Security Features
- Prepared statements to prevent SQL injection
- Password hashing using PHP's password_hash()
- Session-based authentication
- File upload validation and security measures
- Role-based access control

### File Structure

```
internship-system/
├── admin/                    # Administrator module
│   ├── dashboard.php        # Admin dashboard
│   ├── students.php         # Manage students
│   ├── companies.php        # Manage companies
│   ├── internships.php      # Manage internships
│   ├── view_student.php     # View student details
│   ├── view_company.php     # View company details
│   ├── view_internship.php  # View internship details
│   └── assign_from_app.php  # Assign internships from applications
├── company/                  # Company module
│   ├── dashboard.php        # Company dashboard
│   ├── internships.php      # Manage company internships
│   ├── applicants.php       # View and manage applicants
│   ├── profile.php          # Company profile management
│   ├── evaluation.php       # Evaluation management
│   └── view_internship.php  # View internship details
├── student/                  # Student module
│   ├── dashboard.php        # Student dashboard
│   ├── internships.php      # Browse and apply for internships
│   ├── profile.php          # Student profile management
│   ├── attendance.php       # Attendance tracking
│   ├── reports.php          # Generate and view reports
│   └── notifications.php    # View notifications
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
│   ├── get_unread_count.php # Notification count
│   └── mark_notification_read.php # Mark notifications as read
├── assets/                   # Static assets
│   ├── css/                 # Stylesheets
│   │   └── style.css        # Main stylesheet
│   └── js/                  # JavaScript files
│       └── main.js          # Main JavaScript
├── uploads/                  # File uploads
│   ├── documents/           # Company documents
│   ├── profile_images/      # Student profile images
│   └── resumes/             # Student resumes
├── database.sql              # Database schema
├── index.php                 # Home page
└── README.md                 # This file
```

## Database Structure

The system uses a normalized database structure with the following key tables:
- `users` - Stores user credentials and roles
- `students` - Student profile information
- `companies` - Company profile information
- `internships` - Internship listings
- `applications` - Student applications to internships (with motivation and resume fields)
- `attendance` - Student attendance records
- `notifications` - System notifications
- `reports` - Generated reports

## Installation

1. Clone or copy the project files to your web server directory
2. Import the `database.sql` file into your MySQL database
3. Update the database connection settings in `includes/db.php`
4. Ensure the `uploads/` directory has write permissions
5. Access the system through your web browser

## Usage

1. **Administrator**: Access admin panel with admin credentials
2. **Company**: Register as a company (approval required) and create internships
3. **Student**: Register as a student and apply for internships

## Group Members

| Name | ID |
|------|-----|
| Abshir Adan Hassan | C1220665 |
| Yahye Ali Gacal | C1220989 |
| Cabdulaahi Cabdi Axmed | C1220988 |
| Shukri Hussein Doyow | C1221161 |

## License

This project is created for academic purposes and is freely available for educational use.