-- ============================================================
-- Employee Attendance System - Database Schema for Supabase
-- ============================================================
-- Run this SQL in Supabase SQL Editor (Dashboard > SQL Editor)
-- This creates all tables needed for the application.
-- ============================================================

-- -----------------------------------------------
-- TABLE 1: employes
-- Stores employee profile information.
-- Links to Supabase Auth via user_id.
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS employes (
    id UUID DEFAULT gen_random_uuid() PRIMARY KEY,   -- Unique ID (auto-generated)
    user_id UUID REFERENCES auth.users(id),          -- Links to Supabase Auth user
    nom VARCHAR(100) NOT NULL,                        -- Last name
    prenom VARCHAR(100) NOT NULL,                     -- First name
    poste VARCHAR(100) DEFAULT '',                    -- Job title/position
    role VARCHAR(20) DEFAULT 'employe'                -- 'admin' or 'employe'
        CHECK (role IN ('admin', 'employe')),
    actif BOOLEAN DEFAULT TRUE,                       -- Active/inactive toggle
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW() -- When the record was created
);

-- -----------------------------------------------
-- TABLE 2: pointages
-- Stores daily attendance records.
-- Each row = one workday for one employee.
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS pointages (
    id UUID DEFAULT gen_random_uuid() PRIMARY KEY,   -- Unique ID
    employe_id UUID REFERENCES employes(id)          -- Which employee
        ON DELETE CASCADE,
    date DATE NOT NULL DEFAULT CURRENT_DATE,          -- The work date
    heure_entree TIME,                                -- Clock-in time
    heure_sortie TIME,                                -- Clock-out time
    duree_minutes INTEGER DEFAULT 0,                  -- Duration in minutes (auto-calculated)
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW(),

    -- IMPORTANT: One entry per employee per day
    UNIQUE(employe_id, date)
);

-- -----------------------------------------------
-- TABLE 3: contacts
-- Stores messages from the public contact form.
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS contacts (
    id UUID DEFAULT gen_random_uuid() PRIMARY KEY,   -- Unique ID
    nom VARCHAR(100) NOT NULL,                        -- Sender's name
    email VARCHAR(255) NOT NULL,                      -- Sender's email
    message TEXT NOT NULL,                             -- The message content
    created_at TIMESTAMP WITH TIME ZONE DEFAULT NOW() -- When it was sent
);

-- -----------------------------------------------
-- ROW LEVEL SECURITY (RLS) Policies
-- These control who can read/write data.
-- We use the service_role key in PHP, so RLS
-- is bypassed server-side. But we still enable
-- it for security best practices.
-- -----------------------------------------------

-- Enable RLS on all tables
ALTER TABLE employes ENABLE ROW LEVEL SECURITY;
ALTER TABLE pointages ENABLE ROW LEVEL SECURITY;
ALTER TABLE contacts ENABLE ROW LEVEL SECURITY;

-- Policy: Allow service role full access (our PHP backend uses this)
-- The service_role key bypasses RLS automatically in Supabase,
-- so these policies are mainly for direct client access if needed.

-- Employes: users can read their own profile
CREATE POLICY "Users can view own profile" ON employes
    FOR SELECT USING (auth.uid() = user_id);

-- Pointages: users can view their own attendance
CREATE POLICY "Users can view own attendance" ON pointages
    FOR SELECT USING (
        employe_id IN (
            SELECT id FROM employes WHERE user_id = auth.uid()
        )
    );

-- Contacts: anyone can insert (public contact form)
CREATE POLICY "Anyone can submit contact" ON contacts
    FOR INSERT WITH CHECK (true);

-- -----------------------------------------------
-- INDEX for faster queries
-- -----------------------------------------------
CREATE INDEX IF NOT EXISTS idx_pointages_date ON pointages(date);
CREATE INDEX IF NOT EXISTS idx_pointages_employe ON pointages(employe_id);
CREATE INDEX IF NOT EXISTS idx_employes_user_id ON employes(user_id);

-- -----------------------------------------------
-- SAMPLE DATA (Optional - for testing)
-- You need to first create users in Supabase Auth,
-- then insert matching records here.
-- -----------------------------------------------
-- Example (replace UUIDs with real auth user IDs):
--
-- INSERT INTO employes (user_id, nom, prenom, poste, role, actif)
-- VALUES
--   ('your-admin-auth-uuid', 'Admin', 'Super', 'Manager', 'admin', true),
--   ('your-employee-auth-uuid', 'Dupont', 'Jean', 'Developer', 'employe', true);
