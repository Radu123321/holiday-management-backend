

-- Drop existing tables if they exist
DROP TABLE IF EXISTS employee_holiday_audit;
DROP TABLE IF EXISTS employee_holidays;
DROP TABLE IF EXISTS public_holidays;
DROP TABLE IF EXISTS employees;
DROP TABLE IF EXISTS countries;

-- Countries table
CREATE TABLE countries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(3) NOT NULL UNIQUE,  
    annual_holiday_entitlement INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Employees table
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    country_id INT NOT NULL,
    first_name VARCHAR(255) NOT NULL,
    last_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    employment_start_date DATE NOT NULL,  
    employment_end_date DATE NULL,        
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,  
    FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE RESTRICT,
    INDEX idx_country_id (country_id),
    INDEX idx_employment_dates (employment_start_date, employment_end_date) 
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--public holidays table
CREATE TABLE public_holidays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    country_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    date DATE NOT NULL,
    year INT GENERATED ALWAYS AS (YEAR(date)) STORED,  -- Moved after date definition
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,  
    FOREIGN KEY (country_id) REFERENCES countries(id) ON DELETE CASCADE,  
    UNIQUE KEY unique_country_holiday (country_id, date),
    INDEX idx_country_id (country_id),
    INDEX idx_holiday_date (date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--employee holidays table
CREATE TABLE employee_holidays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_date (employee_id, date),
    INDEX idx_employee_date (employee_id, date),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--employee holiday audit table
CREATE TABLE employee_holiday_audit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_holiday_id INT NOT NULL,
    employee_id INT NOT NULL,
    old_status VARCHAR(20),
    new_status VARCHAR(20),
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_employee_holiday (employee_holiday_id)
 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


--insert countries
INSERT INTO countries (name, code, annual_holiday_entitlement) VALUES
('United Kingdom', 'GBR', 28),
('United States', 'USA', 20),
('Germany', 'DEU', 30),
('Kenya', 'KEN', 21),
('Romania', 'ROU', 20),
('France', 'FRA', 25),
('Italy', 'ITA', 28),
('Spain', 'ESP', 22),
('Portugal', 'PRT', 23),
('Greece', 'GRC', 25),
('Turkey', 'TUR', 22),
('Egypt', 'EGY', 21),
('Nigeria', 'NGA', 20),
('Uganda', 'UGA', 20),
('Zambia', 'ZMB', 20),
('Zimbabwe', 'ZWE', 20);

--insert employees
INSERT INTO employees (country_id, first_name, last_name, email, employment_start_date, employment_end_date) VALUES
(1, 'John', 'Doe', 'john.doe@example.com', '2020-01-15', NULL),
(1, 'Jane', 'Smith', 'jane.smith@example.com', '2021-06-01', NULL),
(2, 'Mike', 'Johnson', 'mike.johnson@example.com', '2019-03-20', '2023-12-31'),
(3, 'Anna', 'Mueller', 'anna.mueller@example.com', '2022-09-01', NULL),
(4, 'Peter', 'Parker', 'peter.parker@example.com', '2023-01-01', NULL),
(5, 'Mary', 'Jane', 'mary.jane@example.com', '2023-02-01', NULL),
(6, 'Pierre', 'Dubois', 'pierre.dubois@example.com', '2020-01-15', NULL),
(7, 'Sofia', 'Garcia', 'sofia.garcia@example.com', '2021-06-01', NULL),
(8, 'Marco', 'Rossi', 'marco.rossi@example.com', '2019-03-20', '2023-12-31'),
(9, 'Elena', 'Papadopoulos', 'elena.papadopoulos@example.com', '2022-09-01', NULL),
(10, 'Mehmet', 'Yilmaz', 'mehmet.yilmaz@example.com', '2023-01-01', NULL),
(11, 'Ahmed', 'Hassan', 'ahmed.hassan@example.com', '2023-02-01', NULL),
(12, 'Chidi', 'Okafor', 'chidi.okafor@example.com', '2020-01-15', NULL),
(13, 'Grace', 'Kamau', 'grace.kamau@example.com', '2021-06-01', NULL),
(5, 'Tanasa', 'Radu', 'tanasa.radu@example.com', '2023-01-01', NULL),
(5, 'Maria', 'Popescu', 'maria.popescu@example.com', '2023-02-01', NULL),
(5, 'Ion', 'Ionescu', 'ion.ionescu@example.com', '2020-01-15', NULL),
(5, 'Ana', 'Andreescu', 'ana.andreescu@example.com', '2021-06-01', NULL),
(5, 'Mihai', 'Dumitrescu', 'mihai.dumitrescu@example.com', '2019-03-20', '2023-12-31'),
(5, 'Elena', 'Constantin', 'elena.constantin@example.com', '2022-09-01', NULL),
(5, 'George', 'Stoica', 'george.stoica@example.com', '2023-01-01', NULL),
(5, 'Andrei', 'Georgescu', 'andrei.georgescu@example.com', '2023-02-01', NULL);



--validate employment dates when booking holidays
DELIMITER $$
CREATE TRIGGER before_employee_holiday_insert
BEFORE INSERT ON employee_holidays
FOR EACH ROW
BEGIN
    DECLARE emp_start_date DATE;
    DECLARE emp_end_date DATE;
    DECLARE emp_country_id INT;
    
    -- Get employee employment dates and country
    SELECT employment_start_date, employment_end_date, country_id
    INTO emp_start_date, emp_end_date, emp_country_id
    FROM employees
    WHERE id = NEW.employee_id;
    
    -- Check if employee exists
    IF emp_start_date IS NULL THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Employee not found';
    END IF;
    
    -- Check if holiday date is before employment start date
    IF NEW.date < emp_start_date THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Cannot book holiday before employment start date';
    END IF;
    
    -- Check if holiday date is after employment end date (for terminated employees)
    IF emp_end_date IS NOT NULL AND NEW.date > emp_end_date THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Cannot book holiday after employment end date';
    END IF;
END$$

-- Validate employment dates when updating holidays
CREATE TRIGGER before_employee_holiday_update
BEFORE UPDATE ON employee_holidays
FOR EACH ROW
BEGIN
    DECLARE emp_start_date DATE;
    DECLARE emp_end_date DATE;
    
    -- Only validate if the date is being changed
    IF NEW.date != OLD.date THEN
        SELECT employment_start_date, employment_end_date
        INTO emp_start_date, emp_end_date
        FROM employees
        WHERE id = NEW.employee_id;
        
        IF NEW.date < emp_start_date THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cannot book holiday before employment start date';
        END IF;
        
        IF emp_end_date IS NOT NULL AND NEW.date > emp_end_date THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Cannot book holiday after employment end date';
        END IF;
    END IF;
END$$

-- Check for public holiday conflicts
CREATE TRIGGER check_public_holiday_conflict
BEFORE INSERT ON employee_holidays
FOR EACH ROW
BEGIN
    DECLARE is_public_holiday INT;
    DECLARE emp_country_id INT;
    DECLARE holiday_name VARCHAR(255);
    
    -- Get employee's country
    SELECT country_id INTO emp_country_id
    FROM employees
    WHERE id = NEW.employee_id;
    
    -- Check if this date is a public holiday
    SELECT COUNT(*), MAX(name)
    INTO is_public_holiday, holiday_name
    FROM public_holidays
    WHERE country_id = emp_country_id
    AND date = NEW.date;
    
    -- Add warning note if it's a public holiday
    IF is_public_holiday > 0 THEN
        IF NEW.notes IS NULL THEN
            SET NEW.notes = CONCAT('Warning: ', holiday_name, ' is a public holiday');
        ELSE
            SET NEW.notes = CONCAT(NEW.notes, ' [Warning: ', holiday_name, ' is a public holiday]');
        END IF;
    END IF;
END$$

-- Validate holiday entitlement when approving
CREATE TRIGGER validate_holiday_entitlement
BEFORE UPDATE ON employee_holidays
FOR EACH ROW
BEGIN
    DECLARE annual_entitlement INT;
    DECLARE emp_start_date DATE;
    DECLARE emp_country_id INT;
    DECLARE holidays_used INT;
    DECLARE year_start DATE;
    DECLARE year_end DATE;
    DECLARE days_employed INT;
    DECLARE prorated_entitlement DECIMAL(10,2);
    
    -- Only check when status changes to 'approved'
    IF NEW.status = 'approved' AND OLD.status != 'approved' THEN
        -- Get employee details
        SELECT e.country_id, e.employment_start_date, c.annual_holiday_entitlement
        INTO emp_country_id, emp_start_date, annual_entitlement
        FROM employees e
        JOIN countries c ON e.country_id = c.id
        WHERE e.id = NEW.employee_id;
        
        -- Calculate the holiday year boundaries
        SET year_start = DATE(CONCAT(YEAR(NEW.date), '-01-01'));
        SET year_end = DATE(CONCAT(YEAR(NEW.date), '-12-31'));
        
        -- Adjust year_start if employee started mid-year
        IF emp_start_date > year_start THEN
            SET year_start = emp_start_date;
        END IF;
        
        -- Calculate prorated entitlement
        SET days_employed = DATEDIFF(year_end, year_start) + 1;
        SET prorated_entitlement = (annual_entitlement * days_employed) / 365.0;
        
        -- Count already approved holidays in the same year
        SELECT COUNT(*)
        INTO holidays_used
        FROM employee_holidays
        WHERE employee_id = NEW.employee_id
        AND status = 'approved'
        AND YEAR(date) = YEAR(NEW.date)
        AND id != NEW.id;
        
        -- Check if approving would exceed entitlement
        IF (holidays_used + 1) > CEIL(prorated_entitlement) THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Holiday entitlement exceeded for this year';
        END IF;
    END IF;
END$$

--Audit trail for status changes
CREATE TRIGGER audit_holiday_status_change
AFTER UPDATE ON employee_holidays
FOR EACH ROW
BEGIN
    IF NEW.status != OLD.status THEN
        INSERT INTO employee_holiday_audit (employee_holiday_id, employee_id, old_status, new_status)
        VALUES (NEW.id, NEW.employee_id, OLD.status, NEW.status);
    END IF;
END$$

DELIMITER ;

-- Add some public holidays for testing
INSERT INTO public_holidays (country_id, name, date) VALUES
(1, 'New Year''s Day', '2024-01-01'),
(1, 'Good Friday', '2024-03-29'),
(1, 'Easter Monday', '2024-04-01'),
(1, 'Early May Bank Holiday', '2024-05-06'),
(1, 'Spring Bank Holiday', '2024-05-27'),
(1, 'Summer Bank Holiday', '2024-08-26'),
(1, 'Christmas Day', '2024-12-25'),
(1, 'Boxing Day', '2024-12-26'),
(5, 'Anul Nou', '2024-01-01'),
(5, 'Ziua de după Anul Nou', '2024-01-02'),
(5, 'Unirea Principatelor Române', '2024-01-24'),
(5, 'Vinerea Mare', '2024-05-03'),
(5, 'Paștele', '2024-05-05'),
(5, 'Lunea Paștelor', '2024-05-06'),
(5, 'Ziua Muncii', '2024-05-01'),
(5, 'Ziua Copilului', '2024-06-01'),
(5, 'Rusaliile', '2024-06-23'),
(5, 'Adormirea Maicii Domnului', '2024-08-15'),
(5, 'Sfântul Andrei', '2024-11-30'),
(5, 'Ziua Națională', '2024-12-01'),
(5, 'Crăciunul', '2024-12-25'),
(5, 'Crăciunul', '2024-12-26');

SELECT 'Database schema created successfully!' AS message;

