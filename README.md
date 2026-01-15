# Child Vaccination Management System

A comprehensive PHP/MySQL web application for managing child vaccination schedules, hospital appointments, and vaccination records.

## Features

### Admin Panel
- **Dashboard**: Overview of system statistics and recent activities
- **Children Management**: View all registered children and their details
- **Vaccination Dates**: Manage and view upcoming vaccination schedules
- **Reports**: Generate comprehensive vaccination reports
- **Vaccines List**: Manage vaccine inventory and availability
- **Parent Requests**: Approve or reject appointment requests
- **Hospitals Management**: Add, update, and manage hospital information
- **Booking Details**: View and manage all appointments

### Parent Panel
- **Dashboard**: Overview of children and vaccination schedules
- **My Children**: Add and manage children's profiles
- **Vaccination Schedule**: View upcoming vaccination dates
- **Book Hospital**: Schedule appointments with hospitals
- **My Appointments**: View and manage appointments
- **Vaccination Reports**: View vaccination history and certificates
- **My Profile**: Manage personal information

### Hospital Panel
- **Dashboard**: Overview of appointments and inventory
- **Appointments**: Manage incoming appointment requests
- **Vaccine Inventory**: Update vaccine stock and availability
- **Reports**: Generate hospital performance reports
- **Hospital Profile**: Manage hospital information

## Installation

1. **Database Setup**:
   - Create a MySQL database named `vaccination_system`
   - Import the SQL file from `database.sql`
   - Default admin credentials: username: `admin`, password: `password`

2. **Server Setup**:
   - Place the project folder in your web server directory (e.g., `htdocs/vaccination_system`)
   - Configure database connection in `config/database.php`

3. **Requirements**:
   - PHP 7.4 or higher
   - MySQL 5.7 or higher
   - Web server (Apache/Nginx)

## Database Structure

### Main Tables
- `users`: User accounts (admin, parents, hospitals)
- `children`: Children's information and profiles
- `vaccines`: Vaccine information and specifications
- `hospitals`: Hospital details and locations
- `vaccination_schedule`: Vaccination timeline for each child
- `appointments`: Booking and appointment details
- `hospital_vaccines`: Vaccine inventory per hospital

## Default Login Credentials

### Admin
- Username: `admin`
- Password: `password`
- Email: `admin@vaccination.com`

### Sample Hospitals
- City General Hospital
- Children Health Center  
- Community Medical Center
- Public Health Clinic

## Usage

1. **Admin Access**:
   - Login with admin credentials
   - Manage hospitals, view reports, approve requests
   - Monitor system-wide vaccination activities

2. **Parent Registration**:
   - Register as a parent user
   - Add children profiles
   - Book vaccination appointments
   - View vaccination schedules and history

3. **Hospital Registration**:
   - Register as a hospital
   - Update vaccine inventory
   - Manage appointments
   - Track vaccination completion

## Features Overview

### Automated Scheduling
- Vaccination schedules are automatically generated based on child's age
- Recommended vaccination ages are pre-configured
- Reminders and notifications system

### Multi-user System
- Three distinct user types with separate dashboards
- Role-based access control
- Secure authentication system

### Reporting
- Vaccination completion reports
- Hospital performance analytics
- Child vaccination history
- Export functionality (PDF/Excel)

### Appointment Management
- Online booking system
- Approval workflow
- Status tracking (pending/approved/completed)
- Email notifications

## Security Features

- Password hashing using PHP password_hash()
- SQL injection prevention with PDO prepared statements
- Session management and validation
- Role-based access control
- Input validation and sanitization

## Customization

### Adding New Vaccines
Edit the `vaccines` table to add new vaccines with recommended age months.

### Hospital Management
Admin can add new hospitals through the admin panel.

### User Roles
System supports three roles: admin, parent, and hospital.

## Support

For technical support or questions, please contact the system administrator.

## License

This project is developed for educational purposes as part of an E-project.
