# Unified Campus Identity Management System

A comprehensive PHP-based system that unifies multiple campus identity management systems into a single, centralized platform.

## 🎯 Features

- **Single Database Architecture**: All campuses and users stored in one unified database
- **Campus Separation**: Data isolation through foreign key relationships
- **Role-Based Access Control**: Super Admin, Campus Admin, Staff, and Student roles
- **Dynamic Campus Switching**: Super Admin can switch between campuses
- **Unified Login**: Single login page with campus selection
- **API Integration**: Campus-specific API URLs for ID generation
- **Activity Logging**: Comprehensive audit trail
- **Responsive Design**: Modern Bootstrap-based UI

## 🏗️ Database Schema

### Core Tables

1. **campuses** - Campus information and configuration
2. **users** - Centralized user management
3. **students** - Campus-specific student data
4. **staff** - Campus-specific staff data
5. **system_settings** - Global system configuration
6. **activity_logs** - Audit trail and logging

### Key Relationships

- `users.campus_id` → `campuses.id` (Many-to-One)
- `students.user_id` → `users.id` (One-to-One)
- `students.campus_id` → `campuses.id` (Many-to-One)
- `staff.user_id` → `users.id` (One-to-One)
- `staff.campus_id` → `campuses.id` (Many-to-One)

## 🚀 Installation

1. **Database Setup**
   ```sql
   -- Import the database schema
   mysql -u root -p < database/unified_campus_system.sql
   ```

2. **Configuration**
   - Update `initialize.php` with your database credentials
   - Configure `BASE_URL` in `initialize.php`
   - Set up campus-specific API URLs

3. **Web Server Setup**
   - Place files in your web server directory
   - Ensure PHP 7.4+ is installed
   - Enable MySQL extension

## 👥 User Roles

### Super Administrator
- Full system access
- Can switch between campuses
- Manage all users and campuses
- System configuration access

### Campus Administrator
- Full access to assigned campus
- Manage campus users and students
- Generate ID cards
- View campus statistics

### Staff
- Limited access to assigned campus
- View and edit own profile
- Generate own ID card

### Student
- Limited access to assigned campus
- View and edit own profile
- Generate own ID card

## 🔧 Configuration

### Campus Configuration
Each campus is configured in the `campuses` table with:
- Name and code
- API URL for ID generation
- Contact information
- Logo and branding

### System Settings
Global settings stored in `system_settings` table:
- System name and version
- Session timeout
- Login attempt limits
- ID card templates
- QR code settings

## 📁 File Structure

```
unified_system/
├── admin/                 # Admin panel
│   ├── inc/              # Include files
│   ├── student/          # Student management
│   ├── user/             # User management
│   └── system_info/      # System settings
├── classes/              # PHP classes
│   ├── DBConnection.php  # Database connection
│   ├── CampusManager.php # Campus management
│   ├── Login.php         # Authentication
│   └── SystemSettings.php # Settings management
├── config/               # Configuration files
├── database/             # Database schema
├── assets/               # Static assets
├── uploads/              # File uploads
└── images/               # Campus images
```

## 🔐 Security Features

- **Password Hashing**: MD5 hashing for passwords
- **SQL Injection Prevention**: Prepared statements
- **Session Management**: Secure session handling
- **Role-Based Access**: Granular permissions
- **Activity Logging**: Complete audit trail
- **Input Validation**: Server-side validation

## 🌐 API Integration

Each campus can have its own API URL for:
- ID card generation
- Student data synchronization
- External system integration

## 📊 Dashboard Features

- **Real-time Statistics**: User counts, student/staff numbers
- **Campus Information**: Contact details, API URLs
- **Quick Actions**: Direct access to common tasks
- **Campus Switching**: For Super Admin users

## 🔄 Migration from Existing Systems

To migrate from existing campus systems:

1. **Export Data**: Export users, students, and staff from existing systems
2. **Transform Data**: Convert to unified schema format
3. **Import Data**: Import into unified database
4. **Update References**: Update any external references
5. **Test Integration**: Verify API connections and functionality

## 🛠️ Development

### Adding New Campuses
1. Insert record in `campuses` table
2. Configure API URL and settings
3. Add campus-specific images
4. Test campus functionality

### Customizing Roles
1. Update role definitions in `initialize.php`
2. Modify permission checks in `CampusManager.php`
3. Update UI elements for new roles
4. Test role-based access

## 📝 Default Credentials

- **Super Admin**: `superadmin` / `admin123`
- **Email**: `admin@unified-campus.edu`

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection**: Check credentials in `initialize.php`
2. **Session Issues**: Verify session configuration
3. **Permission Errors**: Check user roles and campus assignments
4. **API Integration**: Verify campus API URLs

### Logs
Check `activity_logs` table for system activity and errors.

## 📄 License

This project is proprietary software. All rights reserved.

## 🤝 Support

For technical support or questions, contact the system administrator.
