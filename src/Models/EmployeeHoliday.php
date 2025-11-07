<?php

namespace App\Models;

/**
 * Employee Holiday Model
 * Represents a holiday booking for an employee
 */
class EmployeeHoliday
{
    // Status constants
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    public function __construct(
        public ?int $id = null,
        public ?int $employeeId = null,
        public ?string $date = null,
        public string $status = self::STATUS_PENDING,
        public ?string $notes = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null
    ) {
    }

    /**
     * Convert to array format
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employeeId,
            'date' => $this->date,
            'status' => $this->status,
            'notes' => $this->notes,
        ];
    }
}
