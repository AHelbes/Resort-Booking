-- ============================================================
--  PARAISO RESORT — Supabase Database Setup (v2)
--  Run this in your Supabase SQL Editor (safe to re-run)
-- ============================================================

-- 1. Create bookings table
CREATE TABLE IF NOT EXISTS bookings (
    id               BIGSERIAL PRIMARY KEY,
    name             TEXT NOT NULL,
    email            TEXT NOT NULL,
    phone            TEXT NOT NULL,
    category         TEXT NOT NULL DEFAULT 'booking',
    room_type        TEXT NOT NULL,
    room_id          TEXT,
    check_in_date    DATE,
    check_out_date   DATE,
    number_of_days   INTEGER NOT NULL DEFAULT 1,
    status           TEXT NOT NULL DEFAULT 'pending'
                     CHECK (status IN ('pending', 'approved', 'rejected')),
    created_at       TIMESTAMPTZ DEFAULT NOW(),
    updated_at       TIMESTAMPTZ DEFAULT NOW()
);

-- 2. Add new columns if upgrading from v1
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS room_id        TEXT;
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS check_out_date DATE;

-- 3. Auto-update updated_at timestamp
CREATE OR REPLACE FUNCTION update_updated_at_column()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS bookings_updated_at ON bookings;
CREATE TRIGGER bookings_updated_at
    BEFORE UPDATE ON bookings
    FOR EACH ROW
    EXECUTE FUNCTION update_updated_at_column();

-- 4. Row Level Security (RLS)
ALTER TABLE bookings ENABLE ROW LEVEL SECURITY;

DROP POLICY IF EXISTS "Allow public inserts"           ON bookings;
DROP POLICY IF EXISTS "Allow service role full access" ON bookings;
DROP POLICY IF EXISTS "Allow anon insert"              ON bookings;
DROP POLICY IF EXISTS "Allow service role select"      ON bookings;
DROP POLICY IF EXISTS "Allow service role update"      ON bookings;
DROP POLICY IF EXISTS "Allow anon availability check"  ON bookings;
DROP POLICY IF EXISTS "Allow service role insert"      ON bookings;

CREATE POLICY "Allow anon insert" ON bookings
    FOR INSERT TO anon WITH CHECK (true);

CREATE POLICY "Allow anon availability check" ON bookings
    FOR SELECT TO anon USING (true);

CREATE POLICY "Allow service role select" ON bookings
    FOR SELECT TO service_role USING (true);

CREATE POLICY "Allow service role update" ON bookings
    FOR UPDATE TO service_role USING (true) WITH CHECK (true);

CREATE POLICY "Allow service role insert" ON bookings
    FOR INSERT TO service_role WITH CHECK (true);

-- 5. Indexes
CREATE INDEX IF NOT EXISTS idx_bookings_status        ON bookings (status);
CREATE INDEX IF NOT EXISTS idx_bookings_created_at    ON bookings (created_at DESC);
CREATE INDEX IF NOT EXISTS idx_bookings_email         ON bookings (email);
CREATE INDEX IF NOT EXISTS idx_bookings_room_type     ON bookings (room_type);
CREATE INDEX IF NOT EXISTS idx_bookings_check_in_date ON bookings (check_in_date);
CREATE INDEX IF NOT EXISTS idx_bookings_room_id       ON bookings (room_id);

-- ============================================================
--  ROOM INVENTORY (enforced in PHP)
--  famroom1..4        (4 Family Rooms)
--  kubohouse1         (1 Kubo House)
--  bunkroom1..3       (3 Standard Bunk Bed)
--  singleroom1        (1 Standard 1 Bed)
--  trianglehouse1     (1 Triangle House)
--  poolsidekubo1..4   (4 Poolside Kubo)
--  beachsidekubo1..2  (2 Beach Side Kubo)
-- ============================================================