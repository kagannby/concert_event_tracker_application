# Concert & Event Tracking Web Application

A comprehensive web-based application for managing and tracking concerts and events, built with PHP and MySQL.


## Project Overview

This multi-user web application enables event management with three distinct user roles:
- **Admin**: Manages event organizers and monitors all events
- **Event Organizer**: Creates and manages events after admin approval
- **Attendee**: Browses and registers for approved events
- **Guest**: Public access to browse events and access JSON APIs

## Features

### Admin Features
- Approve/reject organizer registrations
- Activate/deactivate organizer accounts
- Monitor and manage all events
- Approve/reject event submissions
- Delete organizers and events
- View system statistics

### Event Organizer Features
- Register with organization details
- Add, edit, and delete events (after approval)
- Upload event posters/images
- View registered attendees for their events
- Filter events by approval status (pending, approved, rejected)

### Attendee Features
- Register and login as regular user
- Browse all approved events
- Register for events
- Cancel event registrations
- View list of registered events
- Search events by title, artist, date, or location

### Guest Features (Public Access)
- Browse approved events without login
- Search for events
- Access JSON API endpoints:
  - `/public/api_events.php` - All approved events
  - `/public/api_organizer_events.php?organizer_id=X` - Events by specific organizer

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, Bootstrap 5.3
- **JavaScript**: Vanilla JS with Bootstrap Bundle

## Installation & Setup

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx) with PHP support
- phpMyAdmin (optional, for database management)

### Local Installation

1. **Clone or Download the Project**
   ```bash
   cd /your/web/root/directory
   # Extract the project files here
   ```

2. **Create Database**
   - Open phpMyAdmin or MySQL command line
   - Create a new database named `concert_tracker`
   - Import the database schema:
     ```bash
     mysql -u root -p concert_tracker < database.sql
     ```
   - Or in phpMyAdmin: Import → Select `database.sql` → Go

3. **Configure Database Connection**
   - Open `config/database.php`
   - Update the database credentials:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     define('DB_NAME', 'concert_tracker');
     ```

4. **Set Permissions**
   ```bash
   chmod 755 uploads/
   chmod 644 config/*.php
   ```

5. **Access the Application**
   - Navigate to: `http://localhost/your-project-folder/`
   - Or if using XAMPP: `http://localhost/concert_tracker/`

### Demo Accounts

The database comes pre-loaded with demo accounts (password for all: `admin123`):

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@concerttracker.com | admin123 |
| Organizer | livemusicinc@example.com | admin123 |
| Organizer | starproductions@example.com | admin123 |
| Attendee | alice@example.com | admin123 |
| Attendee | bob@example.com | admin123 |

## Hosting on Free Web Hosting

### Recommended Free Hosting Providers

1. **InfinityFree** (https://infinityfree.net)
   - Unlimited bandwidth
   - MySQL databases included
   - Free subdomain provided

2. **000webhost** (https://www.000webhost.com)
   - 300 MB storage
   - 1 MySQL database
   - Free SSL certificate

3. **Hostinger Free** (https://www.hostinger.com)
   - Basic PHP & MySQL support
   - Control panel access

### Deployment Steps

1. **Sign up** for a free hosting account

2. **Upload Files**
   - Using FTP client (FileZilla recommended):
     - Host: Provided by hosting service
     - Username: Your hosting username
     - Password: Your hosting password
     - Port: Usually 21
   - Upload all project files to `public_html` or `htdocs` directory

3. **Create MySQL Database**
   - Login to hosting control panel
   - Navigate to MySQL Databases
   - Create new database: `concert_tracker`
   - Create database user and assign to database
   - Note: Username/password/database name

4. **Import Database**
   - Open phpMyAdmin from control panel
   - Select your database
   - Click Import tab
   - Choose `database.sql` file
   - Click Go

5. **Update Configuration**
   - Edit `config/database.php` with your hosting database credentials:
     ```php
     define('DB_HOST', 'your_host'); // Usually 'localhost' or provided by host
     define('DB_USER', 'your_db_user');
     define('DB_PASS', 'your_db_password');
     define('DB_NAME', 'your_db_name');
     ```

6. **Test the Application**
   - Visit your hosted URL: `http://yourusername.infinityfreeapp.com`
   - Login with demo accounts
   - Test all features

## Project Structure

```
concert_tracker/
├── admin/                  # Admin panel pages
│   ├── dashboard.php
│   ├── manage_organizers.php
│   └── manage_events.php
├── attendee/              # Attendee pages
│   ├── event_details.php
│   └── my_registrations.php
├── assets/                # Static assets
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── main.js
├── config/                # Configuration files
│   ├── auth.php          # Authentication functions
│   ├── database.php      # Database connection
│   └── functions.php     # Helper functions
├── includes/              # Reusable components
│   ├── header.php
│   └── footer.php
├── organizer/            # Event organizer pages
│   ├── dashboard.php
│   ├── add_event.php
│   ├── edit_event.php
│   ├── delete_event.php
│   └── view_attendees.php
├── public/               # Public API endpoints
│   ├── api_events.php
│   └── api_organizer_events.php
├── uploads/              # User-uploaded images
├── database.sql          # Database schema
├── index.php            # Home page
├── login.php            # Login page
├── register.php         # Registration page
├── logout.php           # Logout handler
└── README.md            # This file
```

## API Endpoints

### Get All Approved Events
```
GET /public/api_events.php
```
Returns JSON array of all approved events.

### Get Events by Organizer
```
GET /public/api_organizer_events.php?organizer_id=2
```
Returns JSON array of approved events by specific organizer.

**Example Response:**
```json
{
  "success": true,
  "count": 5,
  "events": [
    {
      "event_id": 1,
      "title": "Summer Jazz Festival 2025",
      "artist": "The Blue Notes Quartet",
      "event_date": "2025-07-15",
      "event_time": "19:00:00",
      "venue_name": "Central Park Amphitheater",
      "location": "New York, NY",
      "poster_image_url": "http://yourdomain.com/uploads/image.jpg",
      "registration_count": 25
    }
  ]
}
```

## Security Features

- Password hashing using PHP's `password_hash()`
- SQL injection protection via prepared statements and escaping
- Role-based access control
- Session-based authentication
- File upload validation (type and size)
- XSS protection via `htmlspecialchars()`

## Browser Compatibility

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

## Known Limitations

- Single file upload per event
- No email notifications
- No payment processing
- Limited to approved event visibility for guests

## Troubleshooting

### Database Connection Issues
- Verify database credentials in `config/database.php`
- Ensure MySQL service is running
- Check if database user has proper privileges

### Image Upload Issues
- Verify `uploads/` directory has write permissions (chmod 755)
- Check PHP upload limits in `php.ini`:
  - `upload_max_filesize = 10M`
  - `post_max_size = 10M`

### Login Problems
- Clear browser cache and cookies
- Verify user exists in database
- Check if organizer account is approved

## Future Enhancements

- Email notifications for approvals/registrations
- Event capacity limits
- Ticket pricing and payment integration
- Social media sharing
- Event categories and tags
- Advanced reporting and analytics
- QR code generation for tickets

## Support

For issues or questions, contact the development team.

## License

This project is developed as part of CTIS256 course requirements.

---

**Last Updated**: October 2024
