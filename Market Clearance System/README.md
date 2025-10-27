# Market Clearance System

A comprehensive PHP-based web application for managing market vendor applications and renewals with a robust admin panel for approval/rejection workflow.

## Features

### User Features
- **User Registration & Login**: Secure authentication system with password validation
- **New Application**: Submit new vendor applications with file uploads
- **Renewal Application**: Submit renewal applications for existing vendors
- **Profile Management**: Users can view and update their profiles
- **File Upload**: Support for multiple file types (JPG, PNG, PDF, DOC, DOCX)

### Admin Features
- **Dashboard**: Real-time statistics and recent applications overview
- **Vendor Management**: View all applications with filtering and search
- **Approval/Rejection System**: Approve or reject applications with admin notes
- **File Viewer**: View uploaded documents directly in the browser
- **Profile Management**: Admin can change profile information and password
- **Site Settings**: Configure site appearance and settings

## Database Schema

The system uses MySQL with the following main tables:

### Core Tables
- **users**: User accounts (admin, vendor, staff)
- **vendors**: Vendor applications and renewals
- **vendor_documents**: File uploads for each application
- **admin_profiles**: Admin settings and site configuration
- **login_sessions**: Session management
- **login_attempts**: Security logging
- **user_activity_log**: Activity tracking

### Key Relationships
- `vendors.user_id` → `users.user_id` (Foreign Key)
- `vendor_documents.vendor_id` → `vendors.vendor_id` (Foreign Key)
- `admin_profiles.admin_id` → `users.user_id` (Foreign Key)

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Steps

1. **Database Setup**
   ```sql
   -- Import the database schema
   mysql -u root -p < daet_market_db.sql
   ```

2. **Configuration**
   - Update `config.php` with your database credentials
   - Ensure proper file permissions for uploads directory

3. **File Structure**
   ```
   Market Clearance System/
   ├── application.php          # New application form
   ├── renewal.php             # Renewal application form
   ├── adminpanel.php          # Admin dashboard
   ├── vendor_details.php      # Vendor details viewer
   ├── config.php              # Database configuration
   ├── auth_functions.php      # Authentication functions
   ├── daet_market_db.sql      # Database schema
   └── uploads/                 # File upload directory
       ├── applications/        # Application documents
       └── admin/              # Admin assets
   ```

## Default Login Credentials

### Admin Account
- **Email**: admin@daetmarket.com
- **Password**: Admin123!

## File Upload Security

- **File Type Validation**: Only allows JPG, PNG, PDF, DOC, DOCX
- **File Size Limit**: Maximum 5MB per file
- **Secure Storage**: Files stored outside web root with unique names
- **Path Traversal Protection**: Prevents directory traversal attacks

## Security Features

- **Password Hashing**: Uses bcrypt with cost factor 12
- **Session Management**: Secure session handling with timeout
- **SQL Injection Protection**: Prepared statements throughout
- **XSS Protection**: Input sanitization and output escaping
- **CSRF Protection**: Session-based token validation
- **File Upload Security**: Type and size validation
- **Access Control**: Role-based access control (admin/vendor)

## API Endpoints

### Admin Panel AJAX Endpoints
- `POST adminpanel.php?action=approve_vendor` - Approve vendor application
- `POST adminpanel.php?action=reject_vendor` - Reject vendor application
- `POST adminpanel.php?action=update_profile` - Update admin profile
- `POST adminpanel.php?action=save_settings` - Save site settings

## Vendor Application Workflow

1. **User Registration**: Vendor creates account
2. **Application Submission**: User fills application form with documents
3. **Admin Review**: Admin views application and documents
4. **Decision**: Admin approves or rejects with notes
5. **Notification**: User receives status update

## File Structure Details

### Core Application Files
- `application.php`: Handles new vendor applications
- `renewal.php`: Handles renewal applications
- `adminpanel.php`: Main admin dashboard and management
- `vendor_details.php`: Detailed vendor application viewer

### Configuration Files
- `config.php`: Database connection and constants
- `auth_functions.php`: Authentication and security functions
- `daet_market_db.sql`: Complete database schema

### Styling
- Bootstrap 5.3.0 for responsive design
- Font Awesome 6.4.0 for icons
- Custom CSS for admin panel styling

## Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## Performance Considerations

- **Database Indexing**: Optimized queries with proper indexes
- **File Compression**: Automatic image optimization
- **Caching**: Session-based caching for admin data
- **Pagination**: Large dataset handling

## Error Handling

- **Graceful Degradation**: System continues functioning with errors
- **User-Friendly Messages**: Clear error messages for users
- **Logging**: Comprehensive error logging for debugging
- **Validation**: Client and server-side validation

## Future Enhancements

- Email notifications for status changes
- Bulk operations for admin
- Advanced reporting and analytics
- Mobile app integration
- API for third-party integrations

## Support

For technical support or questions about the system, please contact the development team.

## License

This project is proprietary software developed for Daet Public Market Office.


