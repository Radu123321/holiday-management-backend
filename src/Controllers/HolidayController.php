<?php

namespace App\Controllers;

use App\Repositories\HolidayRepository;
use App\Models\EmployeeHoliday;
use PDOException;

/**
 * Holiday Controller
 * 
 * Example controller showing how to use the HolidayRepository
 * in a typical web application context (REST API or MVC)
 */
class HolidayController
{
    private HolidayRepository $holidayRepo;

    public function __construct(?HolidayRepository $holidayRepo = null)
    {
        $this->holidayRepo = $holidayRepo ?? new HolidayRepository();
    }

    /**
     * REQUIREMENT B: Add holiday for an employee
     * 
     * Example endpoint: POST /api/holidays
     * 
     * @param array $data Request data: ['employee_id', 'date', 'status', 'notes']
     * @return array Response with success/error message
     */
    public function addHoliday(array $data): array
    {
        try {
            // Validate input
            if (empty($data['employee_id']) || empty($data['date'])) {
                return [
                    'success' => false,
                    'message' => 'employee_id and date are required',
                    'code' => 400
                ];
            }

            // Add holiday
            $holiday = $this->holidayRepo->addHoliday(
                employeeId: (int)$data['employee_id'],
                date: $data['date'],
                status: $data['status'] ?? EmployeeHoliday::STATUS_PENDING,
                notes: $data['notes'] ?? null
            );

            return [
                'success' => true,
                'message' => 'Holiday added successfully',
                'data' => $holiday->toArray(),
                'code' => 201
            ];

        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => 'Failed to add holiday: ' . $e->getMessage(),
                'code' => 400
            ];
        }
    }

    /**
     * REQUIREMENT C: Compute remaining holidays
     * 
     * Example endpoint: GET /api/employees/{id}/remaining-holidays?as_of_date=2024-11-07
     * 
     * @param int $employeeId
     * @param string|null $asOfDate
     * @return array Response with remaining holidays data
     */
    public function getRemainingHolidays(int $employeeId, ?string $asOfDate = null): array
    {
        try {
            // Use current date if not specified
            $asOfDate = $asOfDate ?? date('Y-m-d');

            $result = $this->holidayRepo->computeRemainingHolidays($employeeId, $asOfDate);

            return [
                'success' => true,
                'data' => [
                    'employee_id' => $employeeId,
                    'as_of_date' => $asOfDate,
                    'year' => $result['year'],
                    'total_entitlement' => $result['total_entitlement'],
                    'used_holidays' => $result['used_holidays'],
                    'remaining_holidays' => $result['remaining_holidays'],
                ],
                'code' => 200
            ];

        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'code' => 404
            ];
        }
    }

    /**
     * REQUIREMENT D: List all employees with holidays
     * 
     * Example endpoint: GET /api/employees/holidays?start_date=2024-01-01&end_date=2024-12-31
     * 
     * @param string|null $startDate
     * @param string|null $endDate
     * @return array Response with employees list
     */
    public function listEmployeesWithHolidays(?string $startDate = null, ?string $endDate = null): array
    {
        try {
            // Default to current year if not specified
            $startDate = $startDate ?? date('Y') . '-01-01';
            $endDate = $endDate ?? date('Y') . '-12-31';

            $employees = $this->holidayRepo->listEmployeesWithHolidays($startDate, $endDate);

            return [
                'success' => true,
                'data' => [
                    'period' => [
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                    ],
                    'employees' => $employees,
                    'total_count' => count($employees),
                ],
                'code' => 200
            ];

        } catch (PDOException $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'code' => 500
            ];
        }
    }

    /**
     * Helper method to send JSON response (for API usage)
     * 
     * @param array $response
     * @return void
     */
    public function sendJsonResponse(array $response): void
    {
        http_response_code($response['code'] ?? 200);
        header('Content-Type: application/json');
        echo json_encode($response, JSON_PRETTY_PRINT);
    }
}

