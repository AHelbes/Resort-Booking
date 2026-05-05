-- ============================================================
--  PARAISO RESORT — Supabase Database Setup
--  Run this SQL in your Supabase SQL Editor
-- ============================================================

-- 1. Create bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id               BIGSERIAL PRIMARY KEY,
    name             TEXT NOT NULL,
    email            TEXT NOT NULL,
    phone            TEXT NOT NULL,
    category         TEXT NOT NULL DEFAULT 'booking',
    room_type        TEXT NOT NULL,
    check_in_date    DATE,
    number_of_days   INTEGER NOT NULL DEFAULT 1,
    status           TEXT NOT NULL DEFAULT 'pending'
                     CHECK (status IN ('pending', 'approved', 'rejected')),
    created_at       TIMESTAMPTZ DEFAULT NOW(),
    updated_at       TIMESTAMPTZ DEFAULT NOW()
);

-- 2. Auto-update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER bookings_updated_at
    BEFORE UPDATE ON bookings
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

-- 3. Row Level Security (RLS)
ALTER TABLE bookings ENABLE ROW LEVEL SECURITY;

-- DROP old policies if re-running this script
DROP POLICY IF EXISTS "Allow public inserts"        ON bookings;
DROP POLICY IF EXISTS "Allow service role full access" ON bookings;
DROP POLICY IF EXISTS "Allow anon insert"           ON bookings;
DROP POLICY IF EXISTS "Allow service role select"   ON bookings;
DROP POLICY IF EXISTS "Allow service role update"   ON bookings;

-- ✅ Allow ANY visitor (anon key) to INSERT a booking
CREATE POLICY "Allow anon insert" ON bookings
    FOR INSERT
    TO anon
    WITH CHECK (true);

-- ✅ Allow service role (admin backend) to SELECT all bookings
CREATE POLICY "Allow service role select" ON bookings
    FOR SELECT
    TO service_role
    USING (true);

-- ✅ Allow service role (admin backend) to UPDATE status
CREATE POLICY "Allow service role update" ON bookings
    FOR UPDATE
    TO service_role
    USING (true)
    WITH CHECK (true);

-- 4. Indexes for faster filtering
CREATE INDEX IF NOT EXISTS idx_bookings_status     ON bookings (status);
CREATE INDEX IF NOT EXISTS idx_bookings_created_at ON bookings (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_bookings_email      ON bookings (email);

-- ============================================================
--  DONE! Your bookings table is ready.
--  Remember to update config.php with your credentials:
--    SUPABASE_URL      = https://zzxbwyquszhglpwdgoiy.supabase.co
--    SUPABASE_ANON_KEY = eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Inp6eGJ3eXF1c3poZ2xwd2Rnb2l5Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3NzI3MTU3NDksImV4cCI6MjA4ODI5MTc0OX0.uxIs26ZDSy0Odubtse5VJW-aaq8WvdqBJfheQjNtr9Q
--    SUPABASE_SERVICE_KEY = eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6Inp6eGJ3eXF1c3poZ2xwd2Rnb2l5Iiwicm9sZSI6InNlcnZpY2Vfcm9sZSIsImlhdCI6MTc3MjcxNTc0OSwiZXhwIjoyMDg4MjkxNzQ5fQ.RVmGiHY2RrdhuTuzfmLFZY5lB4Vh7RTRWXYpGJJ1JqQ
-- ============================================================