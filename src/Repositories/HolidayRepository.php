<?php

namespace App\Repositories;

use App\Database\Connection;
use App\Models\EmployeeHoliday;
use App\ValueObjects\Entitlement;
use App\ValueObjects\HolidayDate;
use PDO;
use PDOException;
use PDOStatement;

/**
 * Holiday Repository
 */
class HolidayRepository
{
    private PDO $db;
    private ?PDOStatement $listEmployeesStmt = null;
    private ?PDOStatement $holidayUsageStmt = null;
    private ?PDOStatement $employeeDetailsStmt = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Connection::getInstance();
    }

    /**
     *  Add holiday for an employee at a given date
     * 
     * This method books a holiday for an employee.
     * The database triggers will automatically:
     * - Validate employment dates
     * - Check for public holiday conflicts
     * - Prevent duplicate bookings
     * 
     * @param int $employeeId The employee ID
     * @param string $date The holiday date in Y-m-d format (e.g., '2024-12-25')
     * @param string $status The status: 'pending', 'approved', 'rejected', or 'cancelled'
     * @param string|null $notes Optional notes for the holiday request
     * 
     * @return EmployeeHoliday The created holiday object
     * @throws PDOException If the operation fails (e.g., invalid date, employee not found)
     */
    public function addHoliday(
        int $employeeId,
        string $date,
        string $status = EmployeeHoliday::STATUS_PENDING,
        ?string $notes = null
    ): EmployeeHoliday {
        try {
            $sql = "INSERT INTO employee_holidays (employee_id, date, status, notes) 
                    VALUES (:employee_id, :date, :status, :notes)";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                'employee_id' => $employeeId,
                'date' => $date,
                'status' => $status,
                'notes' => $notes,
            ]);

            // Get the ID of the newly inserted holiday
            $holidayId = (int)$this->db->lastInsertId();

            // Return the full holiday object
            return $this->findById($holidayId);

        } catch (PDOException $e) {
            // Re-throw with more context
            throw new PDOException("Failed to add holiday: " . $e->getMessage(), (int)$e->getCode());
        }
    }

    /**
     * Find a holiday by its ID
     */
    public function findById(int $id): ?EmployeeHoliday
    {
        $sql = "SELECT * FROM employee_holidays WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return new EmployeeHoliday(
            id: $row['id'],
            employeeId: $row['employee_id'],
            date: $row['date'],
            status: $row['status'],
            notes: $row['notes'],
            createdAt: $row['created_at'],
            updatedAt: $row['updated_at']
        );
    }

    // TODO: Implement these methods for requirements C and D
    
    /**
     * Compute remaining holidays for an employee
     * 
     * This method calculates:
     * - Total annual entitlement (prorated if employee started mid-year)
     * - Total holidays used (approved holidays)
     * - Remaining holidays available
     * 
     * @param int $employeeId
     * @param string $asOfDate Date in Y-m-d format
     * @return array{year: int, total_entitlement: float, used_holidays: int, remaining_holidays: float}
     * @throws PDOException
     */
    public function computeRemainingHolidays(int $employeeId, string $asOfDate): array
    {
        $asOf = HolidayDate::fromString($asOfDate);
        $year = $asOf->year();

        $stmt = $this->getEmployeeDetailsStatement();
        $stmt->execute(['employee_id' => $employeeId]);
        $employee = $stmt->fetch();

        if (!$employee) {
            throw new PDOException("Employee with ID {$employeeId} not found");
        }

        $yearStart = new \DateTimeImmutable("{$year}-01-01");
        $yearEnd = new \DateTimeImmutable("{$year}-12-31");
        $employmentStart = new \DateTimeImmutable($employee['employment_start_date']);
        $employmentEnd = $employee['employment_end_date']
            ? new \DateTimeImmutable($employee['employment_end_date'])
            : null;

        if ($employmentStart > $yearStart) {
            $yearStart = $employmentStart;
        }

        if ($employmentEnd && $employmentEnd < $yearEnd) {
            $yearEnd = $employmentEnd;
        }

        if ($asOf->isBefore($yearEnd)) {
            $yearEnd = $asOf->toDateTime();
        }

        $entitlement = new Entitlement((float) $employee['annual_holiday_entitlement']);
        $proratedEntitlement = $entitlement->prorate($yearStart, $yearEnd);

        $stmt = $this->getHolidayUsageStatement();
        $stmt->execute([
            'employee_id' => $employeeId,
            'year' => $year,
            'as_of_date' => $asOf->toString(),
        ]);
        $result = $stmt->fetch();
        $usedHolidays = (int)$result['used_holidays'];

        $remainingHolidays = $entitlement->remaining($proratedEntitlement, $usedHolidays);

        return [
            'year' => $year,
            'total_entitlement' => round($proratedEntitlement, 2),
            'used_holidays' => $usedHolidays,
            'remaining_holidays' => round($remainingHolidays, 2),
        ];
    }

    /**
     *  List all employees with their holidays for a period
     * 
     * Returns all employees (active during the period) with:
     * - Employee information (id, name, email, country)
     * - Total holidays taken in the period
     * - Total public holidays in their country for the period
     * 
     * @param string $startDate Start date in Y-m-d format
     * @param string $endDate End date in Y-m-d format
     * @return array Array of employee data with holiday statistics
     */
    public function listEmployeesWithHolidays(string $startDate, string $endDate): array
    {
        $sql = "SELECT 
                    e.id,
                    e.first_name,
                    e.last_name,
                    e.email,
                    e.employment_start_date,
                    e.employment_end_date,
                    c.name as country_name,
                    c.code as country_code,
                    c.annual_holiday_entitlement,
                    COUNT(DISTINCT CASE 
                        WHEN eh.status = 'approved' 
                        AND eh.date BETWEEN :start_date AND :end_date 
                        THEN eh.id 
                    END) as total_holidays_taken,
                    COUNT(DISTINCT CASE 
                        WHEN ph.date BETWEEN :start_date2 AND :end_date2 
                        THEN ph.id 
                    END) as total_public_holidays
                FROM employees e
                JOIN countries c ON e.country_id = c.id
                LEFT JOIN employee_holidays eh ON e.id = eh.employee_id
                LEFT JOIN public_holidays ph ON c.id = ph.country_id
                WHERE (e.employment_end_date IS NULL OR e.employment_end_date >= :start_date3)
                AND e.employment_start_date <= :end_date3
                GROUP BY e.id, e.first_name, e.last_name, e.email, 
                         e.employment_start_date, e.employment_end_date,
                         c.name, c.code, c.annual_holiday_entitlement
                ORDER BY e.last_name, e.first_name";

        $stmt = $this->getListEmployeesStatement();
        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'start_date2' => $startDate,
            'end_date2' => $endDate,
            'start_date3' => $startDate,
            'end_date3' => $endDate,
        ]);

        return $stmt->fetchAll();
    }

    private function getListEmployeesStatement(): PDOStatement
    {
        if ($this->listEmployeesStmt === null) {
            $sql = "SELECT 
                    e.id,
                    e.first_name,
                    e.last_name,
                    e.email,
                    e.employment_start_date,
                    e.employment_end_date,
                    c.name as country_name,
                    c.code as country_code,
                    c.annual_holiday_entitlement,
                    COUNT(DISTINCT CASE 
                        WHEN eh.status = 'approved' 
                        AND eh.date BETWEEN :start_date AND :end_date 
                        THEN eh.id 
                    END) as total_holidays_taken,
                    COUNT(DISTINCT CASE 
                        WHEN ph.date BETWEEN :start_date2 AND :end_date2 
                        THEN ph.id 
                    END) as total_public_holidays
                FROM employees e
                JOIN countries c ON e.country_id = c.id
                LEFT JOIN employee_holidays eh ON e.id = eh.employee_id
                LEFT JOIN public_holidays ph ON c.id = ph.country_id
                WHERE (e.employment_end_date IS NULL OR e.employment_end_date >= :start_date3)
                AND e.employment_start_date <= :end_date3
                GROUP BY e.id, e.first_name, e.last_name, e.email, 
                         e.employment_start_date, e.employment_end_date,
                         c.name, c.code, c.annual_holiday_entitlement
                ORDER BY e.last_name, e.first_name";

            $this->listEmployeesStmt = $this->db->prepare($sql);
        }

        return $this->listEmployeesStmt;
    }

    private function getHolidayUsageStatement(): PDOStatement
    {
        if ($this->holidayUsageStmt === null) {
            $sql = "SELECT COUNT(*) as used_holidays
                FROM employee_holidays
                WHERE employee_id = :employee_id
                AND status = 'approved'
                AND YEAR(date) = :year
                AND date <= :as_of_date";

            $this->holidayUsageStmt = $this->db->prepare($sql);
        }

        return $this->holidayUsageStmt;
    }

    private function getEmployeeDetailsStatement(): PDOStatement
    {
        if ($this->employeeDetailsStmt === null) {
            $sql = "SELECT 
                    e.employment_start_date,
                    e.employment_end_date,
                    c.annual_holiday_entitlement
                FROM employees e
                JOIN countries c ON e.country_id = c.id
                WHERE e.id = :employee_id";

            $this->employeeDetailsStmt = $this->db->prepare($sql);
        }

        return $this->employeeDetailsStmt;
    }
}

