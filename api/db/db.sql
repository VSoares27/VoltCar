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
    ('Interlagos', 'Porsche 911 GT3 R', '01:31.420', 91420, 'Soft', 'Asa traseira 6, pressão 26.5 psi, freio 54%'),
    ('Spa-Francorchamps', 'Ferrari 296 GT3', '02:16.890', 136890, 'Medium', 'Asa baixa para Eau Rouge, suspensão rígida'),
    ('Monza', 'McLaren 720S GT3', '01:47.115', 107115, 'Soft', 'Downforce mínimo, difusor aberto');