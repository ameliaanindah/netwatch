-- Created by GitHub Copilot in SSMS - review carefully before executing

-- ============================================
-- Konversi Database Monitoring Switch (MySQL → SQL Server)
-- ============================================

-- 1. CREATE LOCATIONS TABLE
CREATE TABLE [dbo].[locations] (
    [id] BIGINT PRIMARY KEY IDENTITY(1,1),
    [building] NVARCHAR(255) NOT NULL,
    [floor] NVARCHAR(255) NULL,
    [room] NVARCHAR(255) NULL,
    [description] NVARCHAR(MAX) NULL,
    [created_at] DATETIME2 NULL,
    [updated_at] DATETIME2 NULL
);

-- 2. CREATE SWITCHES TABLE
CREATE TABLE [dbo].[switches] (
    [id] BIGINT PRIMARY KEY IDENTITY(1,1),
    [code] CHAR(36) NOT NULL UNIQUE,
    [name] NVARCHAR(255) NOT NULL,
    [ip_address] NVARCHAR(255) NOT NULL,
    [location_id] BIGINT NOT NULL,
    [created_at] DATETIME2 NULL,
    [updated_at] DATETIME2 NULL,
    [status] NVARCHAR(255) NOT NULL DEFAULT 'unknown',
    [latency] INT NULL,
    CONSTRAINT FK_switches_locations FOREIGN KEY ([location_id]) 
        REFERENCES [dbo].[locations]([id]) ON DELETE CASCADE
);

-- 3. CREATE MONITORINGS TABLE
CREATE TABLE [dbo].[monitorings] (
    [id] BIGINT PRIMARY KEY IDENTITY(1,1),
    [switch_id] BIGINT NOT NULL,
    [ping_status] BIT NOT NULL,
    [response_status] BIT NOT NULL,
    [final_status] NVARCHAR(20) NOT NULL 
        CHECK ([final_status] IN ('NORMAL', 'ABNORMAL', 'ERROR')),
    [checked_at] DATETIME2 NOT NULL,
    CONSTRAINT FK_monitorings_switches FOREIGN KEY ([switch_id]) 
        REFERENCES [dbo].[switches]([id]) ON DELETE CASCADE
);

-- 4. CREATE SWITCH_LOGS TABLE
CREATE TABLE [dbo].[switch_logs] (
    [id] BIGINT PRIMARY KEY IDENTITY(1,1),
    [switch_id] BIGINT NOT NULL,
    [status] NVARCHAR(255) NOT NULL,
    [latency] INT NULL,
    [checked_at] DATETIME2 NOT NULL,
    [created_at] DATETIME2 NULL,
    [updated_at] DATETIME2 NULL,
    CONSTRAINT FK_switch_logs_switches FOREIGN KEY ([switch_id]) 
        REFERENCES [dbo].[switches]([id]) ON DELETE CASCADE
);

-- 5. CREATE USERS TABLE
CREATE TABLE [dbo].[users] (
    [id] BIGINT PRIMARY KEY IDENTITY(1,1),
    [name] NVARCHAR(255) NOT NULL,
    [email] NVARCHAR(255) NOT NULL UNIQUE,
    [email_verified_at] DATETIME2 NULL,
    [password] NVARCHAR(255) NOT NULL,
    [role] NVARCHAR(20) NOT NULL DEFAULT 'viewer' 
        CHECK ([role] IN ('admin', 'viewer')),
    [remember_token] NVARCHAR(100) NULL,
    [created_at] DATETIME2 NULL,
    [updated_at] DATETIME2 NULL
);

-- 6. INSERT DATA KE LOCATIONS
INSERT INTO [dbo].[locations] ([id], [building], [floor], [room], [description], [created_at], [updated_at])
VALUES 
(1, 'Head Office PT SMART Tbk', 'Lantai 1', 'Ruang Network', 'Switch Distribusi Kantor Pusat', NULL, NULL),
(2, 'Head Office PT SMART Tbk', 'Lantai 2', 'Ruang Server', 'Core Switch Data Center', NULL, NULL),
(3, 'Pabrik Produksi', 'Lantai 1', 'Control Room', 'Switch Monitoring Produksi', NULL, NULL),
(4, 'Pabrik Produksi', 'Lantai 2', 'Ruang IT', 'Switch Jaringan Internal Pabrik', NULL, NULL),
(5, 'Gudang Logistik', 'Lantai 1', 'Ruang Server', 'Switch Sistem Logistik & Inventori', NULL, NULL),
(6, 'Data Center', 'Lantai 1', 'Server Room A', 'Core Network Switch', NULL, NULL),
(10, 'Tes ABC', 'Lantai 6', 'IT Server', NULL, '2026-02-12 16:32:14', '2026-02-12 16:32:14');

-- 7. INSERT DATA KE SWITCHES
INSERT INTO [dbo].[switches] ([id], [code], [name], [ip_address], [location_id], [created_at], [updated_at], [status], [latency])
VALUES 
(2, '03da82c9-3e55-4f29-8f57-73f9a3179410', 'Google', '8.8.8.8', 1, '2026-02-10 15:13:55', '2026-03-30 09:05:43', 'up', 46),
(3, 'dc0f8288-f135-4254-b83b-8fe8fc6d5b19', 'Cloudfare', '1.1.1.1', 6, '2026-02-10 15:14:17', '2026-03-30 10:10:18', 'up', 51),
(14, 'e9572956-12b2-4a40-8998-9a1f4899bfa7', 'Quad9', '9.9.9.9', 6, '2026-03-02 13:59:18', '2026-03-30 09:05:43', 'up', NULL),
(15, 'd0a2fa52-a786-4ce5-9361-09cdbd1aab43', 'OpenDNS', '208.67.222.222', 1, '2026-03-02 14:00:26', '2026-03-30 09:05:43', 'up', NULL),
(16, '67c80021-5af6-4d66-82ca-97f9c1bae1d9', 'CleanBrowsing', '185.228.168.9', 4, '2026-03-02 14:00:50', '2026-03-30 09:05:43', 'up', NULL),
(17, '4fc323b3-3b33-45fb-9d14-3987893b36e9', 'Lumen', '4.2.2.2', 5, '2026-03-02 14:02:28', '2026-03-13 11:01:03', 'up', NULL),
(18, 'cc6a7806-61d4-492b-bf68-e09a84917020', 'SwitchA', '1.2.1.2', 5, '2026-03-06 11:24:59', '2026-03-13 11:01:03', 'down', NULL);

-- 8. INSERT DATA KE USERS
INSERT INTO [dbo].[users] ([id], [name], [email], [email_verified_at], [password], [role], [remember_token], [created_at], [updated_at])
VALUES 
(1, 'Admin', 'admin@example.com', NULL, '$2y$12$WJ0yXz9gqvKoKN7ZH/Ry.uyE07dtrsbzBXIzJ53IzwiYJSKXfX5A.', 'admin', NULL, '2026-02-10 15:10:19', '2026-02-10 15:10:19'),
(2, 'Viewer', 'viewer@example.com', NULL, '$2y$12$jpmsxGThLX4TBBbTiE5WrOZr1CuZgAMq1LmE23Eu/rfWFcMmbXPP.', 'viewer', NULL, '2026-02-10 15:10:19', '2026-02-10 15:10:19');

-- Untuk switch_logs dan monitorings, gunakan data dari dump file Anda
-- Script di atas mencakup struktur lengkap
