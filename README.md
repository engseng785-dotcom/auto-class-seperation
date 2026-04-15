# Auto Class Separation System

A comprehensive web-based system for automatically assigning students to class groups based on their academic performance and predefined score lines.

## Features

### 🏠 Dashboard
- **Student Statistics**: Total students, gender distribution (male/female)
- **Race Distribution**: Visual charts showing distribution across Chinese, Malay, Indian, and other races
- **Student List**: Complete student information with class group assignments
- **Interactive Charts**: Race and gender distribution visualizations

### 🏫 Class Group Management
- **Add Class Groups**: Create new class groups with priority levels
- **Priority System**: 
  - Priority 1: Highest priority (students placed here first)
  - Priority 2: Second highest (if not qualifying for Priority 1)
  - Priority 3: Third in line (if not meeting Priority 1 or 2 requirements)
- **Score Line Settings**: Configure minimum scores for each subject per class group
- **Manual Class Reassignment**: Trigger automatic reassignment for all students
- **View Student Assignments**: Navigate to marks entry for detailed view

### 📚 Subject Management
- **Add Subjects**: Create new subjects with unique codes
- **Subject List**: Manage all subjects with edit/delete functionality
- **Pre-loaded Subjects**: Default subjects including Bahasa Chinese, Bahasa Melayu, Mathematics, Science, etc.

### 👥 Student Management
- **Excel Import**: Bulk import students from Excel files
- **Manual Addition**: Add individual students with detailed information
- **Student Information**: Name, class, student number, gender, race, religion
- **Template Downloads**: Excel templates for easy data entry

### 📝 Marks Entry
- **Excel Import**: Import marks for multiple students at once
- **Manual Entry**: Add individual marks for specific students and subjects
- **Auto Class Assignment**: Automatic assignment based on score lines and priority
- **Student Marks Display**: Comprehensive view of all student marks
- **Manual Assignment Override**: Override automatic assignments when needed
- **Report Generation**: PDF and Excel export capabilities

## 🗄️ Database Structure

### Tables
- **users**: Admin authentication
- **class_groups**: Class group definitions with priority levels
- **subjects**: Subject information and codes
- **students**: Student personal and academic information
- **score_lines**: Minimum score requirements for class group assignment
- **student_marks**: Individual student marks for each subject

### Key Relationships
- Students are assigned to class groups based on marks and score lines
- Priority system ensures fair assignment based on academic performance
- Score lines define minimum requirements for each subject per class group

## 🚀 Installation & Setup

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (for dependencies)

### 1. Database Setup
```sql
# Import the database structure
mysql -u root -p < database.sql
```

### 2. Configuration
```php
# Edit config.php with your database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'auto_class_separation');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
```

### 3. Dependencies
```bash
# Install PHP dependencies (if using PhpSpreadsheet for Excel)
composer require phpoffice/phpspreadsheet
```

### 4. File Permissions
```bash
# Ensure proper permissions for uploads and reports
chmod 755 uploads/
chmod 755 reports/
```

### 5. Web Server Configuration
- Point your web server to the project directory
- Ensure PHP has write permissions for uploads and reports

## 🔐 Default Login
- **Username**: admin
- **Password**: admin123

## 🌐 Language Support
The system supports three languages:
- **English** (en) - Default
- **Bahasa Melayu** (ms) - Malay
- **中文** (zh) - Chinese

Language can be changed using the language switcher in the top-right corner of each page.

## 📊 Priority System Overview

### How It Works
1. **Priority 1**: Students who meet criteria for this group are placed here first
2. **Priority 2**: Students placed here only if they don't qualify for Priority 1
3. **Priority 3**: Students assigned here if they don't meet Priority 1 or 2 requirements

### Example
If a student qualifies for both "Sains Tulen" (Priority 1) and "Perdagangan" (Priority 2), they will be assigned to "Sains Tulen" because it has higher priority.

### Updating Priorities
- Priority levels can be updated at any time
- System automatically reassigns students according to new priority order
- Manual reassignment can be triggered from the class group management page

## 📁 File Structure
```
auto_class_separation_system/
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── script.js
├── config.php
├── database.sql
├── header.php
├── footer.php
├── login.php
├── logout.php
├── dashboard.php
├── class_group_management.php
├── subject_management.php
├── student_management.php
├── marks_entry.php
├── README.md
└── uploads/
    └── (Excel files)
```

## 🔧 API Endpoints

### Authentication
- `POST /login.php` - Admin login
- `GET /logout.php` - Admin logout

### Data Management
- `POST /class_group_management.php` - CRUD operations for class groups
- `POST /subject_management.php` - CRUD operations for subjects
- `POST /student_management.php` - CRUD operations for students
- `POST /marks_entry.php` - CRUD operations for marks

## 📈 Usage Workflow

### 1. Initial Setup
1. Create class groups with priority levels
2. Configure score lines for each class group and subject
3. Add subjects to the system

### 2. Student Management
1. Import students via Excel or add manually
2. Verify student information and demographics

### 3. Marks Entry
1. Import student marks via Excel or enter manually
2. Review and validate mark data

### 4. Class Assignment
1. Run automatic class assignment
2. Review assignments and make manual adjustments if needed
3. Generate reports for analysis

## 🛠️ Customization

### Adding New Languages
1. Edit `config.php`
2. Add new language translations to the `$translations` array
3. Update language switcher in header files

### Modifying Score Line Logic
1. Edit the auto-assignment logic in `marks_entry.php`
2. Modify the `run_auto_assignment` case in the switch statement
3. Update priority system if needed

### Adding New Features
1. Create new PHP files following existing patterns
2. Update navigation in `header.php`
3. Add necessary database tables and relationships

## 🔍 Troubleshooting

### Common Issues
1. **Database Connection**: Verify credentials in `config.php`
2. **File Uploads**: Check directory permissions and PHP upload settings
3. **Excel Import**: Ensure PhpSpreadsheet is installed if using Excel features
4. **Session Issues**: Verify PHP session configuration

### Debug Mode
- Enable debug mode by setting error reporting in `config.php`
- Check browser console for JavaScript errors
- Review PHP error logs for server-side issues

## 📝 License
This project is open source and available under the MIT License.

## 🤝 Contributing
1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Submit a pull request

## 📞 Support
For support and questions, please create an issue in the repository or contact the development team.

---

**Note**: This system is designed for educational institutions and should be used in compliance with local data protection and privacy regulations.
