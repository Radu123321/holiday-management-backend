<?php

/**
 * EXAMPLE USAGE - How to use the Holiday Management System
 */

require_once 'vendor/autoload.php';

use App\Repositories\HolidayRepository;
use App\Models\EmployeeHoliday;

$holidayRepo = new HolidayRepository();

echo "EXAMPLE 1: Add a pending holiday\n\n";
try {
    $holiday = $holidayRepo->addHoliday(
        employeeId: 1,
        date: '2024-12-24',
        status: EmployeeHoliday::STATUS_PENDING,
        notes: 'Christmas Eve'
    );
    
    echo "Holiday added successfully.\n";
    echo "Holiday ID: {$holiday->id}\n";
    echo "Employee ID: {$holiday->employeeId}\n";
    echo "Date: {$holiday->date}\n";
    echo "Status: {$holiday->status}\n";
    echo "Notes: {$holiday->notes}\n\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n\n";
}

echo "EXAMPLE 2: Add an approved holiday\n\n";
try {
    $holiday = $holidayRepo->addHoliday(
        employeeId: 1,
        date: '2024-12-27',
        status: EmployeeHoliday::STATUS_APPROVED,
        notes: 'Between Christmas and New Year'
    );
    
    echo "Holiday approved and added.\n";
    echo "Holiday ID: {$holiday->id}\n";
    echo "Date: {$holiday->date}\n\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n\n";
}

echo "EXAMPLE 3: Try to add invalid holiday (before employment)\n\n";
try {
    $holiday = $holidayRepo->addHoliday(
        employeeId: 1,
        date: '2019-12-25',
        status: EmployeeHoliday::STATUS_PENDING
    );
    
    echo "Holiday added.\n\n";
    
} catch (PDOException $e) {
    echo "Expected error: " . $e->getMessage() . "\n\n";
}

echo "EXAMPLE 4: Add holiday on a public holiday\n\n";
try {
    $holiday = $holidayRepo->addHoliday(
        employeeId: 1,
        date: '2024-12-25',
        status: EmployeeHoliday::STATUS_PENDING,
        notes: 'Want to work during Christmas'
    );
    
    echo "Holiday added with warning.\n";
    echo "Date: {$holiday->date}\n";
    echo "Notes: {$holiday->notes}\n";
    echo "(Notice the warning was added automatically)\n\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n\n";
}

echo "EXAMPLE 5: Try to add duplicate holiday\n\n";
try {
    $holiday = $holidayRepo->addHoliday(
        employeeId: 1,
        date: '2024-12-24',
        status: EmployeeHoliday::STATUS_PENDING
    );
    
    echo "Holiday added.\n\n";
    
} catch (PDOException $e) {
    echo "Expected error: Duplicate entry\n\n";
}

echo "All examples completed.\n";
