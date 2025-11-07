# Holiday Management System - Mdundo Test

Employee Holiday Management System implementing all requirements from the Mdundo Full Stack Web Developer test.

## Setup Instructions

### 1. Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- Composer

### 2. Database Setup
```bash
# Create database
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS holiday_management"

# Import schema
mysql -u root -p holiday_management < database_schema.sql
```

### 3. Configure Database Connection
Edit `src/Database/Connection.php` and update your MySQL credentials (lines 16-19):
```php
$host = 'localhost';
$port = '3306';
$dbname = 'holiday_management';
$username = 'root';
$password = '';
```

### 4. Install Dependencies
```bash
composer install
```

## Project Structure

```
project/
|-- src/
|   |-- Database/
|   |   |-- Connection.php          # Database connection (Singleton pattern)
|   |-- Models/
|   |   |-- EmployeeHoliday.php     # Holiday model
|   |-- Repositories/
|   |   |-- HolidayRepository.php   # Main business logic (all 3 requirements)
|   |-- Controllers/
|       |-- HolidayController.php   # Controller example for API usage
|-- database_schema.sql             # Database schema with all tables and triggers
|-- example_usage.php               # Basic usage examples
|-- complete_example.php            # Complete demo of all requirements
|-- controller_example.php          # REST API controller usage examples
|-- composer.json                   # Dependencies configuration
|-- README.md                       # This file
```

## Requirements Implementation

### Requirement A: Database Structure

**File:** `database_schema.sql`

**Tables:**
- `countries` - Country information and annual holiday entitlements
- `employees` - Employee details with employment dates
- `public_holidays` - Public holidays per country
- `employee_holidays` - Employee holiday bookings
- `employee_holiday_audit` - Audit trail for holiday status changes

**Features:**
- Foreign key constraints for data integrity
- Database triggers for validation (employment dates, public holiday warnings)
- Prorated holiday entitlement calculation support
- Audit trail for status changes

### Requirement B: Add Holiday Method

**Location:** `src/Repositories/HolidayRepository.php` -> `addHoliday()`

**Method Signature:**
```php
public function addHoliday(
    int $employeeId,
    string $date,
    string $status = EmployeeHoliday::STATUS_PENDING,
    ?string $notes = null
): EmployeeHoliday
```

**Usage Example:**
```php
use App\Repositories\HolidayRepository;
use App\Models\EmployeeHoliday;

$holidayRepo = new HolidayRepository();

$holiday = $holidayRepo->addHoliday(
    employeeId: 1,
    date: '2024-12-25',
    status: EmployeeHoliday::STATUS_PENDING,
    notes: 'Christmas holiday'
);

echo "Holiday added with ID: {$holiday->id}";
```

**Features:**
- Validates employment dates automatically (via database triggers)
- Checks for public holiday conflicts (via database triggers)
- Prevents duplicate bookings (unique constraint)
- Returns the created EmployeeHoliday object
- Throws PDOException on validation errors

### Requirement C: Compute Remaining Holidays

**Location:** `src/Repositories/HolidayRepository.php` -> `computeRemainingHolidays()`

**Method Signature:**
```php
public function computeRemainingHolidays(
    int $employeeId, 
    string $asOfDate
): array
```

**Return Format:**
```php
[
    'year' => 2024,
    'total_entitlement' => 28.0,      // Prorated based on employment dates
    'used_holidays' => 5,              // Count of approved holidays
    'remaining_holidays' => 23.0       // Entitlement - Used
]
```

**Usage Example:**
```php
$result = $holidayRepo->computeRemainingHolidays(
    employeeId: 1,
    asOfDate: '2024-11-07'
);

echo "Remaining holidays: {$result['remaining_holidays']} days";
```

**Features:**
- Calculates prorated entitlement for employees who started mid-year
- Handles employees who left mid-year
- Counts only approved holidays
- Accurate date calculations

### Requirement D: List Employees with Holidays

**Location:** `src/Repositories/HolidayRepository.php` -> `listEmployeesWithHolidays()`

**Method Signature:**
```php
public function listEmployeesWithHolidays(
    string $startDate, 
    string $endDate
): array
```

**Return Format:**
```php
[
    [
        'id' => 1,
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john.doe@example.com',
        'employment_start_date' => '2020-01-15',
        'employment_end_date' => null,
        'country_name' => 'United Kingdom',
        'country_code' => 'GBR',
        'annual_holiday_entitlement' => 28,
        'total_holidays_taken' => 5,
        'total_public_holidays' => 8
    ],
    // ... more employees
]
```

**Usage Example:**
```php
$employees = $holidayRepo->listEmployeesWithHolidays(
    startDate: '2024-01-01',
    endDate: '2024-12-31'
);

foreach ($employees as $emp) {
    echo "{$emp['first_name']} {$emp['last_name']}: ";
    echo "{$emp['total_holidays_taken']} holidays taken\n";
}
```

**Features:**
- Returns all employees active during the period
- Counts approved holidays in the period
- Counts public holidays per employee's country
- Ordered by last name, first name

## Running Examples

### Basic Usage
```bash
php example_usage.php
```
Demonstrates the `addHoliday()` method with various scenarios.

### Complete Demo
```bash
php complete_example.php
```
Demonstrates all three requirements with detailed output.

### Controller Example
```bash
php controller_example.php
```
Shows how to use the HolidayController in a REST API context.

## Controller Usage (REST API Example)

The `HolidayController` class provides methods suitable for REST API endpoints:

**Add Holiday:**
```php
POST /api/holidays
Body: {
    "employee_id": 1,
    "date": "2024-12-25",
    "status": "pending",
    "notes": "Christmas holiday"
}
```

**Get Remaining Holidays:**
```php
GET /api/employees/{id}/remaining-holidays?as_of_date=2024-11-07
```

**List Employees with Holidays:**
```php
GET /api/employees/holidays?start_date=2024-01-01&end_date=2024-12-31
```

## Database Schema Details

### Tables

**countries**
- `id` - Primary key
- `name` - Country name
- `code` - ISO country code (3 letters)
- `annual_holiday_entitlement` - Days per year

**employees**
- `id` - Primary key
- `country_id` - Foreign key to countries
- `first_name`, `last_name`, `email`
- `employment_start_date` - Employment start date
- `employment_end_date` - NULL for active employees

**public_holidays**
- `id` - Primary key
- `country_id` - Foreign key to countries
- `name` - Holiday name
- `date` - Holiday date
- `year` - Generated column

**employee_holidays**
- `id` - Primary key
- `employee_id` - Foreign key to employees
- `date` - Holiday date
- `status` - pending|approved|rejected|cancelled
- `notes` - Optional notes

### Database Triggers

1. **before_employee_holiday_insert** - Validates employment dates
2. **before_employee_holiday_update** - Validates date changes
3. **check_public_holiday_conflict** - Adds warning for public holidays
4. **validate_holiday_entitlement** - Prevents exceeding annual entitlement
5. **audit_holiday_status_change** - Logs status changes

## Testing

The system includes comprehensive validation:
- Employment date validation
- Duplicate prevention
- Holiday entitlement limits
- Public holiday detection
- Prorated calculations

Run the example files to test all functionality.

## Notes

- All dates should be in 'Y-m-d' format (e.g., '2024-12-25')
- Status values: 'pending', 'approved', 'rejected', 'cancelled'
- Holiday entitlement is prorated based on employment start date
- Database triggers handle most validations automatically
- Only approved holidays count toward the annual entitlement

## Author

Solution for Mdundo Full Stack Web Developer technical test.
