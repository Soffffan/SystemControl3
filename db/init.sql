-- Basic schema

CREATE TABLE IF NOT EXISTS iss_fetch_log (
    id BIGSERIAL PRIMARY KEY,
    fetched_at TIMESTAMP NOT NULL DEFAULT NOW(),
    source_url TEXT NOT NULL,
    payload JSONB NOT NULL
);

CREATE TABLE IF NOT EXISTS telemetry_legacy (
    id BIGSERIAL PRIMARY KEY,
    recorded_at TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    
    -- 1. Время и даты timestamp (согласно ТЗ)
    timestamp TIMESTAMP NOT NULL,
    timestamp_str VARCHAR(30),
    
    -- 2. Логические блоки: ИСТИНА и ЛОЖЬ (согласно ТЗ)
    is_active VARCHAR(10) NOT NULL,
    is_calibrated VARCHAR(10) NOT NULL,
    
    -- 3. Числа - числовой формат (согласно ТЗ)
    voltage NUMERIC(6,2) NOT NULL,
    temp NUMERIC(6,2) NOT NULL,
    pressure NUMERIC(8,2),
    humidity NUMERIC(5,2),
    
    -- 4. Строки - текст (согласно ТЗ)
    sensor_id VARCHAR(20) NOT NULL,
    sensor_type VARCHAR(20) NOT NULL,
    location TEXT,
    status_message VARCHAR(50),
    record_id VARCHAR(20),
    source_file TEXT NOT NULL
);

-- Индексы для производительности
CREATE INDEX IF NOT EXISTS idx_telemetry_timestamp ON telemetry_legacy(timestamp DESC);
CREATE INDEX IF NOT EXISTS idx_telemetry_sensor ON telemetry_legacy(sensor_id, timestamp DESC);
CREATE UNIQUE INDEX IF NOT EXISTS ux_telemetry_record_id ON telemetry_legacy(record_id);

CREATE TABLE IF NOT EXISTS cms_pages (
    id BIGSERIAL PRIMARY KEY,
    slug TEXT UNIQUE NOT NULL,
    title TEXT NOT NULL,
    body TEXT NOT NULL
);

-- Seed with deliberately unsafe content for XSS practice
INSERT INTO cms_pages(slug, title, body)
VALUES
('welcome', 'Добро пожаловать', '<h3>Демо контент</h3><p>Этот текст хранится в БД</p>'),
('unsafe', 'Небезопасный пример', '<script>console.log("XSS training")
</script><p>Если вы видите всплывашку значит защита не работает</p>')
ON CONFLICT DO NOTHING;