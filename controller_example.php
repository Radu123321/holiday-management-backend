<?php

/**
 * CONTROLLER USAGE EXAMPLE
 */

require_once 'vendor/autoload.php';

use App\Controllers\HolidayController;

$controller = new HolidayController();

echo "CONTROLLER USAGE EXAMPLES\n\n";

echo "1. Add Holiday Request\n\n";

$requestData = [
    'employee_id' => 1,
    'date' => '2024-08-01',
    'status' => 'pending',
    'notes' => 'Summer break'
];

echo "Request: POST /api/holidays\n";
echo "Payload: " . json_encode($requestData) . "\n\n";

$response = $controller->addHoliday($requestData);
echo "Response (HTTP {$response['code']}):\n";
echo json_encode($response, JSON_PRETTY_PRINT) . "\n\n";

echo "2. Get Remaining Holidays Request\n\n";

$employeeId = 1;
$asOfDate = '2024-11-07';

echo "Request: GET /api/employees/{$employeeId}/remaining-holidays?as_of_date={$asOfDate}\n\n";

$response = $controller->getRemainingHolidays($employeeId, $asOfDate);
echo "Response (HTTP {$response['code']}):\n";
echo json_encode($response, JSON_PRETTY_PRINT) . "\n\n";

echo "3. List Employees with Holidays Request\n\n";

$startDate = '2024-01-01';
$endDate = '2024-12-31';

echo "Request: GET /api/employees/holidays?start_date={$startDate}&end_date={$endDate}\n\n";

$response = $controller->listEmployeesWithHolidays($startDate, $endDate);

if ($response['success'] && !empty($response['data']['employees'])) {
    $response['data']['employees'] = array_slice($response['data']['employees'], 0, 3);
    $response['data']['note'] = 'Showing first 3 employees only';
}

echo "Response (HTTP {$response['code']}):\n";
echo json_encode($response, JSON_PRETTY_PRINT) . "\n\n";

echo "4. Error Handling Example\n\n";

echo "Request: GET /api/employees/99999/remaining-holidays\n\n";

$response = $controller->getRemainingHolidays(99999, '2024-11-07');
echo "Response (HTTP {$response['code']}):\n";
echo json_encode($response, JSON_PRETTY_PRINT) . "\n\n";

echo "5. Validation Error Example\n\n";

$invalidData = [
    'date' => '2024-08-01',
];

echo "Request: POST /api/holidays\n";
echo "Payload: " . json_encode($invalidData) . "\n\n";

$response = $controller->addHoliday($invalidData);
echo "Response (HTTP {$response['code']}):\n";
echo json_encode($response, JSON_PRETTY_PRINT) . "\n\n";

echo "Controller examples completed!\n";
