CREATE TABLE ContactRequests (
    Id BIGINT IDENTITY(1,1) PRIMARY KEY,
    RequesterId BIGINT NOT NULL,
    DonorId BIGINT NOT NULL,
    Status NVARCHAR(20) DEFAULT 'Pending', -- 'Pending', 'Approved', 'Rejected', 'Expired'
    RequestDate DATETIME DEFAULT GETDATE(),
    ApprovedUntil DATETIME NULL, -- Populated when Approved
    FOREIGN KEY (RequesterId) REFERENCES Users(Id),
    FOREIGN KEY (DonorId) REFERENCES Users(Id)
);
