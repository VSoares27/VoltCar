CREATE TABLE IF NOT EXISTS lap_setups (
    id SERIAL PRIMARY KEY,
    track_name VARCHAR(100) NOT NULL,
    car_model VARCHAR(100) NOT NULL,
    lap_time VARCHAR(20) NOT NULL,
    lap_time_ms INTEGER NOT NULL,
    tire_compound VARCHAR(30) NOT NULL,
    setup_notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO lap_setups (track_name, car_model, lap_time, lap_time_ms, tire_compound, setup_notes)
VALUES
    ('Interlagos', 'Porsche 911 GT3 R', '01:31.420', 91420, 'Soft', 'Asa traseira 6, pressão 26.5 psi'),
    ('Spa-Francorchamps', 'Ferrari 296 GT3', '02:16.850', 136850, 'Medium', 'Asa 4, balanço de freio 56.2%'),
    ('Monza', 'BMW M4 GT3', '01:47.110', 107110, 'Hard', 'Asa mínima 1, suspensão rígida');