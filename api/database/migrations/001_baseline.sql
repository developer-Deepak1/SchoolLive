CREATE TABLE IF NOT EXISTS Tm_Schools (
    SchoolID INT PRIMARY KEY AUTO_INCREMENT,
    SchoolName VARCHAR(100) NOT NULL,
    SchoolCode VARCHAR(20) UNIQUE NOT NULL,
    Address TEXT,
    ContactNumber VARCHAR(15),
    Email VARCHAR(100),
    PrincipalName VARCHAR(100),
    Status VARCHAR(20) DEFAULT 'Active',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100) DEFAULT 'Super Admin',
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    
    INDEX idx_school_code (SchoolCode),
    INDEX idx_status (Status)
);

CREATE TABLE IF NOT EXISTS Tm_AcademicYears (
    AcademicYearID INT PRIMARY KEY AUTO_INCREMENT,
    AcademicYearName VARCHAR(20) NOT NULL, -- e.g. '2025-2026'
    StartDate DATE NOT NULL,
    EndDate DATE NOT NULL,
    SchoolID INT NOT NULL,
    IsCurrent BOOLEAN DEFAULT FALSE,
    Status VARCHAR(20) DEFAULT 'Active',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    UNIQUE KEY unique_academic_year (AcademicYearName, SchoolID, IsActive),
    INDEX idx_school_academic_year (SchoolID, AcademicYearName, IsActive),
    INDEX idx_status (Status)
);

CREATE TABLE IF NOT EXISTS Tx_WeeklyOffs (
    WeeklyOffID INT AUTO_INCREMENT PRIMARY KEY,
    AcademicYearID INT NOT NULL,
    DayOfWeek TINYINT NOT NULL, -- 1=Monday, 2=Tuesday, ... 7=Sunday
    SchoolID INT NOT NULL,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID),
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID),
    CONSTRAINT chk_weekday CHECK (DayOfWeek BETWEEN 1 AND 7),
    UNIQUE KEY ux_weeklyoff_ay_day (AcademicYearID, DayOfWeek),
    INDEX idx_weeklyoff_ay_day (AcademicYearID, DayOfWeek),
    -- Audit fields (created/updated) expected by application
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100)
);

CREATE TABLE IF NOT EXISTS Tx_Holidays (
    HolidayID INT AUTO_INCREMENT PRIMARY KEY,
    AcademicYearID INT NOT NULL,
    Date DATE NOT NULL,
    Title VARCHAR(100),
    SchoolID INT NOT NULL,
    Type ENUM('Holiday', 'WorkingDay') DEFAULT 'Holiday',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID),
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID),
    -- Audit fields (created/updated) expected by application
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    UNIQUE KEY ux_holidays_ay_date (AcademicYearID, Date,IsActive),
    INDEX idx_holidays_ay_date (AcademicYearID, Date,IsActive)
);

CREATE TABLE IF NOT EXISTS Tx_WorkingDays (
    WorkingDaysID BIGINT AUTO_INCREMENT PRIMARY KEY,
    AcademicYearID INT NOT NULL,
    SchoolID INT NOT NULL,
    Month VARCHAR(7) NOT NULL, -- YYYY-MM
    WorkingDays INT NOT NULL DEFAULT 0,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    UNIQUE KEY ux_workingdays_ay_school_month (AcademicYearID, SchoolID, Month)
);

CREATE TABLE IF NOT EXISTS Tm_Roles (
    RoleID INT PRIMARY KEY AUTO_INCREMENT,
    RoleName VARCHAR(50) UNIQUE NOT NULL,
    RoleDisplayName VARCHAR(100) UNIQUE NOT NULL,
    RoleCode CHAR(3),
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    
    INDEX idx_role_name (RoleName),
    INDEX idx_role_code (RoleCode)
);

CREATE TABLE IF NOT EXISTS Tx_RoleRoleMapping (
    MappingID BIGINT AUTO_INCREMENT PRIMARY KEY,
    RoleID INT NOT NULL,
    AllowedRoleID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    
    FOREIGN KEY (RoleID) REFERENCES Tm_Roles(RoleID) ON DELETE CASCADE,
    FOREIGN KEY (AllowedRoleID) REFERENCES Tm_Roles(RoleID) ON DELETE CASCADE,
    UNIQUE KEY unique_role_mapping (RoleID, AllowedRoleID)
);

CREATE TABLE IF NOT EXISTS Tx_Users (
    UserID BIGINT PRIMARY KEY AUTO_INCREMENT,
    Username VARCHAR(50) UNIQUE NOT NULL, 
    PasswordHash VARCHAR(255) NOT NULL,
    FirstName VARCHAR(100) NOT NULL,
    MiddleName VARCHAR(100) NULL,
    LastName VARCHAR(100) NULL,
    ContactNumber VARCHAR(15) NULL,
    EmailID VARCHAR(100),
    RoleID INT,
    SchoolID INT,
    IsActive BOOLEAN DEFAULT TRUE,
    IsFirstLogin BOOLEAN DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    
    FOREIGN KEY (RoleID) REFERENCES Tm_Roles(RoleID) ON DELETE SET NULL,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE SET NULL,
    INDEX idx_username (Username),
    INDEX idx_email (EmailID),
    INDEX idx_role (RoleID),
    INDEX idx_school (SchoolID)
);

CREATE TABLE IF NOT EXISTS Tx_Classes (
    ClassID BIGINT AUTO_INCREMENT PRIMARY KEY,
    ClassName VARCHAR(50) NOT NULL,
    ClassCode VARCHAR(20) NULL,
    Stream VARCHAR(50) NULL,
    MaxStrength INT DEFAULT NULL,
    SchoolID INT NOT NULL,
    AcademicYearID INT NOT NULL,
    Status VARCHAR(20) DEFAULT 'Active',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    INDEX idx_school_class (SchoolID, ClassName),
    INDEX idx_class_academicyear (AcademicYearID),
    INDEX idx_status (Status)
);

CREATE TABLE IF NOT EXISTS Tx_Sections (
    SectionID BIGINT AUTO_INCREMENT PRIMARY KEY,
    ClassID BIGINT NOT NULL,              -- Linked to class
    SectionName VARCHAR(50) NOT NULL,     -- e.g. "A", "B"
    MaxStrength INT DEFAULT NULL,
    Status VARCHAR(20) DEFAULT 'Active',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    SchoolID INT NOT NULL,
    AcademicYearID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    
    FOREIGN KEY (ClassID) REFERENCES Tx_Classes(ClassID) ON DELETE CASCADE,
    INDEX idx_class_section (ClassID, SectionName),
    INDEX idx_class_academicyear (AcademicYearID),
    INDEX idx_status (Status)
);

CREATE TABLE IF NOT EXISTS Tx_Employees (
    EmployeeID BIGINT AUTO_INCREMENT PRIMARY KEY,
    FirstName VARCHAR(100) NOT NULL DEFAULT '',
    MiddleName VARCHAR(100) NULL,
    LastName VARCHAR(100) NULL,
    ContactNumber VARCHAR(15) NULL, -- direct contact (was FatherContactNumber earlier for students, keeping both where relevant)
    EmailID VARCHAR(100) NULL,
    UserID BIGINT NOT NULL,
    SchoolID INT NOT NULL,
    RoleID INT,
    AcademicYearID INT NOT NULL,
    DOB DATE NOT NULL,
    Gender CHAR(1) CHECK (Gender IN ('M','F','O')),
    JoiningDate DATE DEFAULT (CURRENT_DATE),
    FatherName VARCHAR(150),
    FatherContactNumber VARCHAR(15),
    MotherName VARCHAR(150),
    MotherContactNumber VARCHAR(15),
    Salary DECIMAL(10,2) DEFAULT 0.00,
    Subjects VARCHAR(200),
    BloodGroup VARCHAR(3) NULL,
    Status VARCHAR(20) DEFAULT 'Active',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),

    FOREIGN KEY (UserID) REFERENCES Tx_Users(UserID) ON DELETE CASCADE,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (RoleID) REFERENCES Tm_Roles(RoleID) ON DELETE SET NULL,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    INDEX idx_employee_school (SchoolID),
    INDEX idx_employee_role (RoleID),
    INDEX idx_employee_academicyear (AcademicYearID),
    INDEX idx_status (Status)
);

CREATE TABLE IF NOT EXISTS Tx_ClassTeachers (
    ClassTeacherID BIGINT AUTO_INCREMENT PRIMARY KEY,
    ClassID BIGINT NOT NULL,
    EmployeeID BIGINT NOT NULL,
    SchoolID INT NOT NULL,
    AcademicYearID INT NOT NULL,
    StartDate DATE DEFAULT (CURRENT_DATE),
    EndDate DATE NULL,
    IsActive BOOLEAN DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),

    FOREIGN KEY (ClassID) REFERENCES Tx_Classes(ClassID) ON DELETE CASCADE,
    FOREIGN KEY (EmployeeID) REFERENCES Tx_Employees(EmployeeID) ON DELETE CASCADE,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    UNIQUE KEY unique_class_teacher (ClassID, EmployeeID, SchoolID, IsActive)
    ,INDEX idx_classteacher_academicyear (AcademicYearID)
);

CREATE TABLE IF NOT EXISTS Tx_Students (
    StudentID BIGINT PRIMARY KEY AUTO_INCREMENT,
    StudentName VARCHAR(300), -- legacy full name
    FirstName VARCHAR(100) NOT NULL DEFAULT '',
    MiddleName VARCHAR(100) NULL,
    LastName VARCHAR(100) NULL,
    ContactNumber VARCHAR(15) NULL,
    EmailID VARCHAR(100) NULL,
    Gender CHAR(1) CHECK (Gender IN ('M','F','O')),
    DOB DATE NOT NULL,
    SchoolID INT NOT NULL,  
    SectionID BIGINT,
    ClassID BIGINT,
    UserID BIGINT NOT NULL,
    AcademicYearID INT NOT NULL,
    FatherName VARCHAR(150),
    FatherContactNumber VARCHAR(15),
    MotherName VARCHAR(150),
    MotherContactNumber VARCHAR(15),
    AdmissionDate DATETIME DEFAULT CURRENT_TIMESTAMP,
    Status VARCHAR(20) DEFAULT 'Active',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    
    FOREIGN KEY (UserID) REFERENCES Tx_Users(UserID) ON DELETE CASCADE,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (SectionID) REFERENCES Tx_Sections(SectionID) ON DELETE SET NULL,
    FOREIGN KEY (ClassID) REFERENCES Tx_Classes(ClassID) ON DELETE SET NULL,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    INDEX idx_student_school (SchoolID),
    INDEX idx_student_section (SectionID),
    INDEX idx_student_class (ClassID),
    INDEX idx_student_academicyear (AcademicYearID),
    INDEX idx_status (Status)
);

CREATE TABLE IF NOT EXISTS Tx_Employee_Attendance (
    EmployeeAttendanceID BIGINT AUTO_INCREMENT PRIMARY KEY,
    EmployeeID BIGINT NOT NULL,
    SchoolID INT NOT NULL,
    AcademicYearID INT NOT NULL,
    Date DATE NOT NULL,
    SignIn DATETIME DEFAULT NULL,
    SignOut DATETIME DEFAULT NULL,
    TotalHours DECIMAL(5,2) DEFAULT NULL,
    Status ENUM('Present','Leave','HalfDay') NOT NULL DEFAULT 'Leave',
    Remarks TEXT,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),

    FOREIGN KEY (EmployeeID) REFERENCES Tx_Employees(EmployeeID) ON DELETE CASCADE,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_date (EmployeeID, Date),
    INDEX idx_employee_date (EmployeeID, Date),
    INDEX idx_school_date (SchoolID, Date)
    ,INDEX idx_empatt_academicyear (AcademicYearID)
);

CREATE TABLE IF NOT EXISTS Tx_Employee_AttendanceRequests (
    AttendanceRequestID BIGINT AUTO_INCREMENT PRIMARY KEY,
    EmployeeID BIGINT NOT NULL,
    Date DATE NOT NULL,
    RequestType ENUM('Leave','Attendance') NOT NULL,
    Reason VARCHAR(255) NULL,
    Status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    SchoolID INT NOT NULL,
    AcademicYearID INT NOT NULL,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    FOREIGN KEY (EmployeeID) REFERENCES Tx_Employees(EmployeeID) ON DELETE CASCADE,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    UNIQUE KEY unique_employee_leave (EmployeeID, Date)
    ,INDEX idx_empleave_academicyear (AcademicYearID)
    ,INDEX idx_empleave_status (Status)
);

CREATE TABLE IF NOT EXISTS Tx_Students_Attendance (
    StudentAttendanceID BIGINT AUTO_INCREMENT PRIMARY KEY,
    Date DATE NOT NULL,
    Status ENUM('Present','Absent','Leave','HalfDay') NOT NULL,
    StudentID BIGINT NOT NULL,
    SectionID BIGINT NOT NULL,
    ClassID BIGINT NOT NULL,
    SchoolID INT NOT NULL,
    AcademicYearID INT NOT NULL,
    Remarks TEXT,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(100),
    
    FOREIGN KEY (StudentID) REFERENCES Tx_Students(StudentID) ON DELETE CASCADE,
    FOREIGN KEY (SectionID) REFERENCES Tx_Sections(SectionID) ON DELETE CASCADE,
    FOREIGN KEY (ClassID) REFERENCES Tx_Classes(ClassID) ON DELETE CASCADE,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    UNIQUE KEY unique_student_date (StudentID, Date),
    INDEX idx_student_date (StudentID, Date),
    INDEX idx_section_date (SectionID, Date),
    INDEX idx_school_date (SchoolID, Date)
    ,INDEX idx_stuatt_academicyear (AcademicYearID)
);

CREATE TABLE IF NOT EXISTS Tx_Events (
    EventID BIGINT AUTO_INCREMENT PRIMARY KEY,
    SchoolID INT NOT NULL,
    AcademicYearID INT NULL,
    Title VARCHAR(200) NOT NULL,
    EventDate DATE NOT NULL,
    StartTime TIME NULL,
    EndTime TIME NULL,
    Location VARCHAR(150) NULL,
    Type VARCHAR(50) NULL,
    Priority VARCHAR(10) DEFAULT 'medium',
    Status VARCHAR(20) DEFAULT 'Active',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE SET NULL,
    INDEX idx_event_school_date (SchoolID, EventDate)
);

CREATE TABLE IF NOT EXISTS Tx_ActivityLog (
    ActivityID BIGINT AUTO_INCREMENT PRIMARY KEY,
    SchoolID INT NOT NULL,
    AcademicYearID INT NULL,
    ActivityType VARCHAR(50) NOT NULL,
    Message VARCHAR(400) NOT NULL,
    Severity VARCHAR(20) DEFAULT 'info',
    Icon VARCHAR(50) DEFAULT 'pi pi-info-circle',
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE SET NULL,
    INDEX idx_activity_school_created (SchoolID, CreatedAt)
);

CREATE TABLE IF NOT EXISTS Tx_StudentGrades (
    GradeID BIGINT AUTO_INCREMENT PRIMARY KEY,
    StudentID BIGINT NOT NULL,
    AcademicYearID INT NOT NULL,
    Subject VARCHAR(100) NOT NULL,
    GradeLetter VARCHAR(3) NOT NULL,
    Marks DECIMAL(5,2) NULL,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(100),
    FOREIGN KEY (StudentID) REFERENCES Tx_Students(StudentID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    INDEX idx_grade_student (StudentID),
    INDEX idx_grade_ac_year (AcademicYearID)
);

CREATE TABLE IF NOT EXISTS Tx_fees (
    FeeID BIGINT PRIMARY KEY AUTO_INCREMENT,
    FeeName VARCHAR(100) NOT NULL,
    IsActive TINYINT(1) NOT NULL DEFAULT 1,
    SchoolID INT NOT NULL DEFAULT 1,
    AcademicYearID INT NOT NULL DEFAULT 0,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(50) NOT NULL DEFAULT 'System',
    UpdatedAt DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(50) NULL,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Tx_fee_class_section_mapping (
    MappingID BIGINT PRIMARY KEY AUTO_INCREMENT,
    FeeID BIGINT NOT NULL,
    ClassID BIGINT NOT NULL,
    SectionID BIGINT NOT NULL,
    Amount DECIMAL(10,2) NULL,
    IsActive TINYINT(1) NOT NULL DEFAULT 1,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(50) NOT NULL DEFAULT 'System',
    UpdatedAt DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(50) NULL,
    CONSTRAINT UK_Fee_Class_Section UNIQUE (FeeID, ClassID, SectionID),
    CONSTRAINT FK_FeeMapping_Fee FOREIGN KEY (FeeID) REFERENCES Tx_fees(FeeID) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Tx_fees_schedules (
    ScheduleID BIGINT PRIMARY KEY AUTO_INCREMENT,
    FeeID BIGINT NOT NULL,
    ScheduleType ENUM('OneTime','OnDemand','Recurring') NOT NULL,
    IntervalMonths INT NULL,   -- 1=Monthly,3=Quarterly,6=HalfYearly,12=Yearly
    DayOfMonth INT NULL,       -- day of month for recurring
    StartDate DATE NULL,
    EndDate DATE NULL,
    NextDueDate DATE NULL,
    ReminderDaysBefore INT NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(50) NOT NULL DEFAULT 'System',
    UpdatedAt DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(50) NULL,
    CONSTRAINT FK_FeeSchedule_Fee FOREIGN KEY (FeeID) REFERENCES Tx_fees(FeeID) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Tx_student_fees (
    StudentFeeID BIGINT PRIMARY KEY AUTO_INCREMENT,
    SchoolID INT NOT NULL,
    StudentID BIGINT NOT NULL,
    FeeID BIGINT NOT NULL,
    MappingID BIGINT NULL,
    Amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    FineAmount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    DiscountAmount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    AmountPaid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    DueDate DATE NULL,
    Status ENUM('Pending','Partial','Paid','Overdue') NOT NULL DEFAULT 'Pending',
    InvoiceRef VARCHAR(100) NULL,
    Remarks VARCHAR(255) NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(50) NOT NULL DEFAULT 'System',
    UpdatedAt DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(50) NULL,
    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (StudentID) REFERENCES Tx_Students(StudentID) ON DELETE CASCADE,
    CONSTRAINT FK_StudentFees_Fee FOREIGN KEY (FeeID) REFERENCES Tx_fees(FeeID) ON DELETE CASCADE,
    CONSTRAINT FK_StudentFees_Mapping FOREIGN KEY (MappingID) REFERENCES Tx_fee_class_section_mapping(MappingID) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS Tx_student_fee_payments (
    PaymentID BIGINT PRIMARY KEY AUTO_INCREMENT,
    StudentFeeID BIGINT NOT NULL,
    PaymentDate DATE NOT NULL,
    PaidAmount DECIMAL(10,2) NOT NULL,
    Mode ENUM('Cash','Online','Cheque','UPI') NOT NULL,
    TransactionRef VARCHAR(100) NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(50) NOT NULL DEFAULT 'System',
    CONSTRAINT FK_StudentFeePayments_Fee FOREIGN KEY (StudentFeeID) REFERENCES Tx_student_fees(StudentFeeID) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Tx_fine_policies (
    FinePolicyID BIGINT PRIMARY KEY AUTO_INCREMENT,
    SchoolID INT NOT NULL,
    AcademicYearID INT NOT NULL DEFAULT 0,
    FeeID BIGINT NULL,    -- if NULL = apply to all fees, else specific fee
    ApplyType ENUM('Fixed','PerDay','Percentage') NOT NULL,
    Amount DECIMAL(10,2) NOT NULL DEFAULT 0.00, -- fixed amount OR per-day amount OR percentage
    GraceDays INT NOT NULL DEFAULT 0,           -- no fine if within grace days after DueDate
    MaxAmount DECIMAL(10,2) NULL,               -- optional cap (e.g., max ₹500 fine)
    IsActive TINYINT(1) NOT NULL DEFAULT 1,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CreatedBy VARCHAR(50) NOT NULL DEFAULT 'System',
    UpdatedAt DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    UpdatedBy VARCHAR(50) NULL,

    FOREIGN KEY (SchoolID) REFERENCES Tm_Schools(SchoolID) ON DELETE CASCADE,
    FOREIGN KEY (AcademicYearID) REFERENCES Tm_AcademicYears(AcademicYearID) ON DELETE CASCADE,
    FOREIGN KEY (FeeID) REFERENCES Tx_fees(FeeID) ON DELETE SET NULL
);

INSERT INTO Tm_Roles (RoleName, RoleDisplayName, RoleCode) SELECT 'super_admin','Super Admin','SA' WHERE NOT EXISTS (SELECT 1 FROM Tm_Roles WHERE RoleName='super_admin');

INSERT INTO Tm_Roles (RoleName, RoleDisplayName, RoleCode) SELECT 'client_admin','School Admin','CA' WHERE NOT EXISTS (SELECT 1 FROM Tm_Roles WHERE RoleName='client_admin');

INSERT INTO Tm_Roles (RoleName, RoleDisplayName, RoleCode) SELECT 'teacher','Teacher','T' WHERE NOT EXISTS (SELECT 1 FROM Tm_Roles WHERE RoleName='teacher');

INSERT INTO Tm_Roles (RoleName, RoleDisplayName, RoleCode) SELECT 'student','Student','S' WHERE NOT EXISTS (SELECT 1 FROM Tm_Roles WHERE RoleName='student');

INSERT INTO Tx_RoleRoleMapping (RoleID,AllowedRoleID) SELECT r.RoleID,t.RoleID FROM Tm_Roles r CROSS JOIN Tm_Roles t WHERE r.RoleName='super_admin' AND t.RoleName='super_admin' AND NOT EXISTS (SELECT 1 FROM Tx_RoleRoleMapping m WHERE m.RoleID=r.RoleID AND m.AllowedRoleID=t.RoleID);

INSERT INTO Tx_RoleRoleMapping (RoleID,AllowedRoleID) SELECT r.RoleID,t.RoleID FROM Tm_Roles r CROSS JOIN Tm_Roles t WHERE r.RoleName='super_admin' AND t.RoleName='client_admin' AND NOT EXISTS (SELECT 1 FROM Tx_RoleRoleMapping m WHERE m.RoleID=r.RoleID AND m.AllowedRoleID=t.RoleID);

INSERT INTO Tx_RoleRoleMapping (RoleID,AllowedRoleID) SELECT r.RoleID,t.RoleID FROM Tm_Roles r CROSS JOIN Tm_Roles t WHERE r.RoleName='client_admin' AND t.RoleName='client_admin' AND NOT EXISTS (SELECT 1 FROM Tx_RoleRoleMapping m WHERE m.RoleID=r.RoleID AND m.AllowedRoleID=t.RoleID);

INSERT INTO Tx_RoleRoleMapping (RoleID,AllowedRoleID) SELECT r.RoleID,t.RoleID FROM Tm_Roles r CROSS JOIN Tm_Roles t WHERE r.RoleName='client_admin' AND t.RoleName='teacher' AND NOT EXISTS (SELECT 1 FROM Tx_RoleRoleMapping m WHERE m.RoleID=r.RoleID AND m.AllowedRoleID=t.RoleID);

INSERT INTO Tx_RoleRoleMapping (RoleID,AllowedRoleID) SELECT r.RoleID,t.RoleID FROM Tm_Roles r CROSS JOIN Tm_Roles t WHERE r.RoleName='client_admin' AND t.RoleName='student' AND NOT EXISTS (SELECT 1 FROM Tx_RoleRoleMapping m WHERE m.RoleID=r.RoleID AND m.AllowedRoleID=t.RoleID);

INSERT INTO Tx_RoleRoleMapping (RoleID,AllowedRoleID) SELECT r.RoleID,t.RoleID FROM Tm_Roles r CROSS JOIN Tm_Roles t WHERE r.RoleName='teacher' AND t.RoleName='student' AND NOT EXISTS (SELECT 1 FROM Tx_RoleRoleMapping m WHERE m.RoleID=r.RoleID AND m.AllowedRoleID=t.RoleID);
