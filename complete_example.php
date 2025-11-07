<?php

/**
 * COMPLETE EXAMPLE - All Requirements Demonstrated
 * 
 * This file demonstrates all three requirements:
 * B - Add holiday for an employee
 * C - Compute remaining holidays
 * D - List all employees with holiday statistics
 */

require_once 'vendor/autoload.php';

use App\Repositories\HolidayRepository;
use App\Models\EmployeeHoliday;

$holidayRepo = new HolidayRepository();

echo "MDUNDO HOLIDAY MANAGEMENT SYSTEM - DEMO\n\n";

echo "REQUIREMENT B: Add Holiday for Employee\n\n";

try {
    echo "Adding holidays for John Doe (Employee ID: 1)...\n\n";
    
    $holidays = [
        '2024-07-15' => 'Summer vacation - Week 1',
        '2024-07-16' => 'Summer vacation - Week 1',
        '2024-07-17' => 'Summer vacation - Week 1',
        '2024-07-18' => 'Summer vacation - Week 1',
        '2024-07-19' => 'Summer vacation - Week 1',
    ];
    
    foreach ($holidays as $date => $note) {
        try {
            $holiday = $holidayRepo->addHoliday(
                employeeId: 1,
                date: $date,
                status: EmployeeHoliday::STATUS_APPROVED,
                notes: $note
            );
            echo "Holiday added: {$date} - {$note}\n";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') !== false) {
                echo "Holiday already exists: {$date}\n";
            } else {
                echo "Error: {$e->getMessage()}\n";
            }
        }
    }
    
    echo "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n\n";
}

echo "REQUIREMENT C: Compute Remaining Holidays\n\n";

try {
    $asOfDate = '2024-11-07';
    $result = $holidayRepo->computeRemainingHolidays(1, $asOfDate);
    
    echo "Employee: John Doe (ID: 1)\n";
    echo "As of Date: {$asOfDate}\n";
    echo "Year: {$result['year']}\n";
    echo "Total Entitlement: {$result['total_entitlement']} days\n";
    echo "Used Holidays: {$result['used_holidays']} days\n";
    echo "Remaining Holidays: {$result['remaining_holidays']} days\n\n";
    
    $result2 = $holidayRepo->computeRemainingHolidays(5, $asOfDate);
    echo "Employee: Peter Parker (ID: 5)\n";
    echo "As of Date: {$asOfDate}\n";
    echo "Year: {$result2['year']}\n";
    echo "Total Entitlement: {$result2['total_entitlement']} days\n";
    echo "Used Holidays: {$result2['used_holidays']} days\n";
    echo "Remaining Holidays: {$result2['remaining_holidays']} days\n\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n\n";
}

echo "REQUIREMENT D: List All Employees with Holiday Statistics\n\n";

try {
    $startDate = '2024-01-01';
    $endDate = '2024-12-31';
    
    echo "Period: {$startDate} to {$endDate}\n\n";
    
    $employees = $holidayRepo->listEmployeesWithHolidays($startDate, $endDate);
    
    if (empty($employees)) {
        echo "No employees found for this period.\n\n";
    } else {
        echo sprintf(
            "%-4s %-20s %-30s %-15s %8s %8s\n",
            "ID",
            "Name",
            "Email",
            "Country",
            "Holidays",
            "Public"
        );
        echo "\n";
        
        foreach ($employees as $emp) {
            $fullName = $emp['first_name'] . ' ' . $emp['last_name'];
            echo sprintf(
                "%-4s %-20s %-30s %-15s %8s %8s\n",
                $emp['id'],
                substr($fullName, 0, 20),
                substr($emp['email'], 0, 30),
                substr($emp['country_code'], 0, 15),
                $emp['total_holidays_taken'],
                $emp['total_public_holidays']
            );
        }
        
        echo "\n";
        echo "Total Employees: " . count($employees) . "\n";
        
        $totalHolidays = array_sum(array_column($employees, 'total_holidays_taken'));
        echo "Total Holidays Taken: {$totalHolidays} days\n";
    }
    
    echo "\n";
    
} catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n\n";
}

echo "ADDITIONAL EXAMPLES\n\n";

echo "Example 1: Compute remaining holidays for multiple employees\n\n";

try {
    $employeeIds = [1, 2, 3, 4, 5];
    $asOfDate = date('Y-m-d');
    
    foreach ($employeeIds as $empId) {
        try {
            $result = $holidayRepo->computeRemainingHolidays($empId, $asOfDate);
            echo sprintf(
                "Employee %d: %d/%0.2f holidays used (%.2f remaining)\n",
                $empId,
                $result['used_holidays'],
                $result['total_entitlement'],
                $result['remaining_holidays']
            );
        } catch (PDOException $e) {
            // Skip if employee doesn't exist
        }
    }
    
    echo "\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n\n";
}

echo "Example 2: Add holiday on a public holiday (should add warning)\n\n";

try {
    $holiday = $holidayRepo->addHoliday(
        employeeId: 1,
        date: '2024-12-23',
        status: EmployeeHoliday::STATUS_PENDING,
        notes: 'Day before Christmas'
    );
    
    echo "Holiday added successfully.\n";
    echo "Date: {$holiday->date}\n";
    echo "Status: {$holiday->status}\n";
    echo "Notes: {$holiday->notes}\n";
    
} catch (PDOException $e) {
    if (strpos($e->getMessage(), 'Duplicate') !== false) {
        echo "Holiday already exists for this date.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}

echo "\n";
echo "All requirements demonstrated successfully!\n";
