<?php

/*
    -- 1. Users Table
    CREATE TABLE Users (
        Id BIGINT IDENTITY(100001,1) PRIMARY KEY, -- Serial User ID
        FullName NVARCHAR(100) NOT NULL,
        Username NVARCHAR(50) NOT NULL UNIQUE,
        PasswordHash NVARCHAR(255) NOT NULL,
        Phone NVARCHAR(20) NOT NULL,
        BloodGroup NVARCHAR(5) NOT NULL,
        Division NVARCHAR(50),
        District NVARCHAR(50),
        Upazila NVARCHAR(50),
        LastDonationDate DATE NULL,
        ProfilePicture NVARCHAR(255) NULL, -- Path to image
        IsAvailable BIT DEFAULT 1, -- 1 = Available, 0 = Not
        Role NVARCHAR(20) DEFAULT 'User', -- 'User' or 'Admin'
        CreatedAt DATETIME DEFAULT GETDATE(),
        BannedUntil DATETIME NULL
    );

    -- 2. Complaints Table
    CREATE TABLE Complaints (
        Id BIGINT IDENTITY(1,1) PRIMARY KEY,
        ComplainerId BIGINT,
        AccusedId BIGINT,
        Description NVARCHAR(MAX),
        Status NVARCHAR(20) DEFAULT 'Pending',
        CreatedAt DATETIME DEFAULT GETDATE()
    );
*/

require_once dirname(__DIR__) . '/includes/db.php';
?>
