# Disaster Relief Platform

A comprehensive web-based disaster relief platform that connects communities, volunteers, and organizations to provide rapid response during emergencies.

## Features

### User Features
- **Authentication System**: Secure signup/login with role-based access
- **Request Aid**: Submit requests for emergency assistance (shelter, food, medical, transportation)
- **Offer Resources**: Volunteers and organizations can offer help and resources
- **Donation System**: Secure online donations with multiple payment gateways
- **Real-time Updates**: Track request status and receive notifications
- **User Dashboard**: Manage requests, view history, and track contributions

### Admin Features
- **Admin Dashboard**: Comprehensive overview of incidents, requests, and resources
- **Incident Management**: Create, update, and manage disaster incidents
- **Request Management**: Assign requests to responders, track progress
- **Volunteer Management**: Manage volunteer registrations and assignments
- **Donation Tracking**: Monitor donations and generate financial reports
- **Analytics & Reporting**: Generate reports and view statistics

### Technical Features
- **Responsive Design**: Mobile-first design that works on all devices
- **Security**: CSRF protection, input sanitization, secure authentication
- **Database**: MySQL with optimized schema and indexes
- **Maps Integration**: Location-based services (ready for Google Maps API)
- **Payment Integration**: Support for Razorpay, Stripe, and PayPal
- **Real-time Notifications**: SMS and email notifications (configurable)

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (optional, for additional packages)

### Setup Instructions

1. **Clone/Download the project**
   ```bash
   git clone <repository-url>
   # or download and extract to your web server directory
   ```

2. **Database Setup**
   - Create a new MySQL database named `disaster_relief`
   - Import the database schema:
   ```bash
   mysql -u root -p disaster_relief < database/schema.sql
   ```

3. **Configuration**
   - Update database credentials in `config/config.php`
   - Configure API keys for maps, payment gateways, and SMS services
   - Set up email SMTP settings if needed

4. **File Permissions**
   - Ensure the `uploads/` directory is writable
   - Set appropriate permissions for log files

5. **Default Admin Account**
   - Email: `admin@disasterrelief.com`
   - Password: `password` (change immediately after first login)

## Configuration

### API Keys Required
- **Google Maps API**: For location services and maps
- **Razorpay**: For payment processing (Indian market)
- **Stripe**: For international payments
- **PayPal**: Alternative payment method
- **Twilio**: For SMS notifications
- **SMTP**: For email notifications

### Environment Variables
Update the following in `config/config.php`:

```php
// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'disaster_relief');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');

// API Keys
define('GOOGLE_MAPS_API_KEY', 'your_google_maps_api_key');
define('RAZORPAY_KEY_ID', 'your_razorpay_key_id');
define('RAZORPAY_KEY_SECRET', 'your_razorpay_key_secret');
define('TWILIO_SID', 'your_twilio_sid');
define('TWILIO_TOKEN', 'your_twilio_token');
```

## Usage

### For End Users
1. **Register**: Create an account as a user or volunteer
2. **Request Aid**: Submit requests for emergency assistance
3. **Offer Help**: Provide resources or volunteer services
4. **Donate**: Make financial contributions to relief efforts
5. **Track Progress**: Monitor request status through dashboard

### For Administrators
1. **Login**: Use admin credentials to access admin panel
2. **Manage Incidents**: Create and update disaster incidents
3. **Process Requests**: Assign and track aid requests
4. **Coordinate Resources**: Manage volunteers and resource allocation
5. **Generate Reports**: View analytics and export data

## File Structure

```
disaster_relief/
├── admin/                  # Admin panel files
│   └── dashboard.php      # Admin dashboard
├── assets/                # Static assets
│   └── css/
│       └── style.css      # Main stylesheet
├── auth/                  # Authentication files
│   ├── login.php         # Login page
│   ├── register.php      # Registration page
│   └── logout.php        # Logout handler
├── config/               # Configuration files
│   ├── config.php        # Main configuration
│   └── database.php      # Database connection
├── database/             # Database files
│   └── schema.sql        # Database schema
├── models/               # Data models
│   ├── User.php          # User model
│   ├── Incident.php      # Incident model
│   └── Request.php       # Request model
├── uploads/              # File uploads directory
├── index.php             # Landing page
├── incidents.php         # Incidents listing
├── request-aid.php       # Aid request form
├── donate.php            # Donation page
├── dashboard.php         # User dashboard
└── README.md             # This file
```

## Security Features

- **CSRF Protection**: All forms include CSRF tokens
- **Input Sanitization**: All user inputs are sanitized
- **SQL Injection Prevention**: Prepared statements used throughout
- **Password Hashing**: Secure password hashing with PHP's password_hash()
- **Session Security**: Secure session configuration
- **File Upload Security**: Restricted file types and sizes

## Browser Support

- Chrome 70+
- Firefox 65+
- Safari 12+
- Edge 79+
- Mobile browsers (iOS Safari, Chrome Mobile)

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- Email: admin@disasterrelief.com
- Phone: +91-1234567890

## Emergency Contacts

- Emergency Services: 112
- Fire Department: 101
- Police: 100
- Medical Emergency: 108

---

**Note**: This is a demonstration platform. For production use, ensure all API keys are properly configured and security measures are implemented according to your requirements.
