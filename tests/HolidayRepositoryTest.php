<?php

namespace App\Tests;

use App\Models\EmployeeHoliday;
use App\Repositories\HolidayRepository;
use PDOException;

class HolidayRepositoryTest extends DatabaseTestCase
{
    private HolidayRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = new HolidayRepository($this->pdo);
        $this->seedBaselineData();
    }

    public function testAddHolidayCreatesRecord(): void
    {
        $holiday = $this->repository->addHoliday(
            employeeId: 1,
            date: '2024-07-01',
            status: EmployeeHoliday::STATUS_APPROVED,
            notes: 'Summer break'
        );

        $this->assertSame(1, $holiday->employeeId);
        $this->assertSame('2024-07-01', $holiday->date);
        $this->assertSame(EmployeeHoliday::STATUS_APPROVED, $holiday->status);
    }

    public function testAddHolidayPreventsDuplicates(): void
    {
        $this->repository->addHoliday(1, '2024-08-15');

        $this->expectException(PDOException::class);
        $this->repository->addHoliday(1, '2024-08-15');
    }

    public function testComputeRemainingHolidaysProratesCorrectly(): void
    {
        $result = $this->repository->computeRemainingHolidays(1, '2024-11-07');

        $this->assertSame(2024, $result['year']);
        $this->assertGreaterThan(0, $result['total_entitlement']);
        $this->assertSame(0, $result['used_holidays']);
        $this->assertEqualsWithDelta($result['total_entitlement'], $result['remaining_holidays'], 0.01);
    }

    public function testComputeRemainingHolidaysDeductsApprovedDays(): void
    {
        $this->repository->addHoliday(1, '2024-07-02', EmployeeHoliday::STATUS_APPROVED);
        $this->repository->addHoliday(1, '2024-07-03', EmployeeHoliday::STATUS_APPROVED);

        $result = $this->repository->computeRemainingHolidays(1, '2024-12-31');

        $this->assertSame(2, $result['used_holidays']);
        $this->assertEqualsWithDelta($result['total_entitlement'] - 2, $result['remaining_holidays'], 0.01);
    }

    public function testListEmployeesWithHolidaysIncludesTotals(): void
    {
        $this->repository->addHoliday(1, '2024-07-04', EmployeeHoliday::STATUS_APPROVED);

        $employees = $this->repository->listEmployeesWithHolidays('2024-01-01', '2024-12-31');

        $this->assertNotEmpty($employees);

        $john = array_filter($employees, fn ($row) => $row['email'] === 'john.doe@example.com');
        $john = array_values($john)[0] ?? null;

        $this->assertNotNull($john);
        $this->assertArrayHasKey('total_holidays_taken', $john);
        $this->assertArrayHasKey('total_public_holidays', $john);
        $this->assertGreaterThanOrEqual(1, $john['total_holidays_taken']);
    }

    private function seedBaselineData(): void
    {
        // Ensure John Doe exists (imported schema inserts sample data already).
        $exists = $this->pdo->query("SELECT COUNT(*) FROM employees WHERE id = 1")->fetchColumn();

        if ((int) $exists === 0) {
            $this->pdo->exec("INSERT INTO countries (id, name, code, annual_holiday_entitlement) VALUES (1, 'United Kingdom', 'GBR', 28)");
            $this->pdo->exec("INSERT INTO employees (id, country_id, first_name, last_name, email, employment_start_date) VALUES (1, 1, 'John', 'Doe', 'john.doe@example.com', '2020-01-15')");
        }

        $this->pdo->exec('DELETE FROM employee_holidays');
        $this->pdo->exec('DELETE FROM employee_holiday_audit');
    }
}

