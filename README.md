# AI-Integrated Digital Governance Platform for OMSC SSG

A comprehensive web-based platform for multi-campus Supreme Student Government (SSG) of Occidental Mindoro State College that manages student governance communication, document approvals, announcements, student feedback, and chat support.

## Features

### User Authentication & Roles
- Login with role selection
- Role-based access control
- Different dashboards per role
- **User Registration System** - New users can register with the system

### Role-Based Access
- **Federation Admin / MIS Officer**: Full access, user management, system logs
- **SAS Coordinator**: Document reviewer, comments, approval
- **Campus Director**: Document reviewer, comments, approval
- **Adviser & Co-Adviser**: Document reviewer, comments, approval
- **Campus SSG Officers**: Submit documents, announcements, view status
- **Students**: View announcements, submit feedback, chat support

### Core Modules

#### Document Management
- Document submission system (PDF/DOC)
- Shared reviewer inbox for SAS/Adviser/Co-Adviser/Campus Director
- Comment section for corrections
- Approve/Return functionality
- Status tracking (Pending/Returned/Approved)

#### Notification System
- Automatic notifications for document status changes
- Announcement notifications
- Chat message notifications

#### Announcements
- Admin & SSG can post announcements
- Students can view announcements

#### Student Feedback
- Students can submit concerns
- Admin & officers can reply

#### Real-time Chat System
- Simple chat interface between students and staff
- Message history and notifications

#### AI Suggestions Tool
- Document analysis for grammar and formatting improvements
- PHP-based text analysis engine

#### Activity Logs
- Comprehensive logging of user activities
- Search and filter capabilities

#### Forum System
- Category-based discussion threads
- Thread creation and replies
- Upvoting/downvoting posts
- User reputation system
- Thread pinning and locking
- Search functionality
- User profiles with activity history
- Profile picture upload and display

## Technology Stack

- **Backend**: PHP (procedural/OOP)
- **Database**: MySQL
- **Frontend**: HTML, CSS, JavaScript
- **UI Frameworks**: Bootstrap 5, TailwindCSS
- **Charts**: Chart.js
- **Icons**: Font Awesome

## Installation

See [INSTALLATION.md](INSTALLATION.md) for detailed installation instructions.

## Database Schema

The database schema is defined in [database_schema.sql](database_schema.sql) and includes:

- Users with roles
- Documents and document reviews
- Announcements
- Feedback system
- Chat messages
- Notifications
- Activity logs
- Forum categories, threads, and posts
- User reputation system
- Post voting system
- User profile pictures

## User Registration

New users can register through the registration page (`register.php`). The registration form includes:
- First Name (required)
- Last Name (required)
- Username (required, must be unique)
- Email Address (required, must be unique)
- Password (required, minimum 6 characters)
- Confirm Password (required)
- Role (required)
- Campus (required)
- Department (optional)
- Profile Picture (optional)

After registration, users can log in using their username/email and password.

## Folder Structure

```
ssgsystem/
├── assets/           # CSS, JavaScript, and images
├── includes/         # Common PHP files (auth, db connection)
├── modules/          # Role-specific modules
│   ├── admin/        # Admin dashboard and functions
│   ├── sas/          # SAS Coordinator functions
│   ├── campus_director/ # Campus Director functions
│   ├── adviser/      # Adviser/Co-Adviser functions
│   ├── ssg/          # SSG Officer functions
│   ├── student/      # Student functions
│   └── forum/        # Forum system
├── uploads/          # Document uploads
│   └── profile_pictures/ # User profile pictures
└── ...               # Configuration and root files
```

## Default Users

For testing purposes, the system includes default users with the password "password":

- admin (Federation Admin)
- sas_coordinator (SAS Coordinator)
- campus_director (Campus Director)
- adviser (Adviser)
- co_adviser (Co-Adviser)
- ssg_officer (SSG Officer)
- student (Student)

## Security Features

- Password hashing
- Session management
- Role-based access control
- SQL injection prevention
- XSS protection

## Contributing

1. Fork the repository
2. Create a feature branch
3. Commit your changes
4. Push to the branch
5. Create a pull request

## License

This project is proprietary to Occidental Mindoro State College.

## Support

For support, contact the development team or create an issue in the repository.