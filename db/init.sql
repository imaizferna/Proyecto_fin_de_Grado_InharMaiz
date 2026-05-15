CREATE TABLE IF NOT EXISTS locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    city VARCHAR(100) NOT NULL,
    lat DECIMAL(10,8),
    lon DECIMAL(11,8)
);

CREATE TABLE IF NOT EXISTS weather_data (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_id INT,
    temperature DECIMAL(5,2),
    humidity INT,
    pressure INT,
    wind_speed DECIMAL(5,2),
    wind_deg INT,
    fetched_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (location_id) REFERENCES locations(id)
);

CREATE TABLE IF NOT EXISTS alert_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    location_id INT,
    tipo VARCHAR(50),
    operador VARCHAR(10),
    valor DECIMAL(5,2),
    email VARCHAR(255),
    activo TINYINT(1) DEFAULT 1,
    FOREIGN KEY (location_id) REFERENCES locations(id)
);

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    password VARCHAR(255),
    password_hash VARCHAR(255)
);

INSERT IGNORE INTO users (username, password) VALUES ('admin', 'admin');

INSERT INTO locations (city, lat, lon) VALUES ('Pamplona', 42.8125, -1.6458);