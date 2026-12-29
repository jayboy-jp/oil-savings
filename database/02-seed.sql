SET NAMES utf8mb4;

-- Percentages used by the public calculator on vito.ag.
INSERT INTO product_types (id, name, description, saving_percent, sort_order) VALUES
    (1, 'Potato products', 'Mostly fries and other potato items', 50.00, 1),
    (2, 'Fish & meat', 'Mostly fish, poultry or meat', 30.00, 2);

-- Model data as published on vito.ag, December 2026.
INSERT INTO products (name, category, description, filtration_lpm, suits, sort_order) VALUES
    ('VITO VS', 'Portable filter', 'Compact in-fryer filter for small kitchens with light sediment.', 40, '1–3 fryers up to 12 L', 10),
    ('VITO VM', 'Portable filter', 'Mid-size in-fryer filter that logs its use through VITOconnect.', 60, '1–4 fryers up to 20 L', 20),
    ('VITO VM battery', 'Portable filter', 'Cordless version of the VM that moves from fryer to fryer.', 60, '1–3 fryers up to 20 L', 30),
    ('VITO VL', 'Portable filter', 'Largest in-fryer filter, for heavy frying with a lot of sediment.', 100, 'Fryers from 20 L, heavy duty', 40),
    ('VITO XS', 'Mobile filter', 'Mobile vacuum filter with its own tank.', 30, 'Larger fryers, high volume · 40 L tank', 50),
    ('VITO XM', 'Mobile filter', 'Mobile vacuum filter for large kitchens and bakeries.', 30, 'Larger fryers, high volume · 100 L tank', 60),
    ('VITO XL', 'Mobile filter', 'Mobile vacuum filter with the biggest tank, for high-volume frying.', 30, 'Larger fryers, high volume · 120 L tank', 70),
    ('VITO FT 440', 'Testing device', 'Handheld probe that reads total polar materials (TPM) and oil temperature.', NULL, 'Oil from 50 to 200 °C', 80),
    ('VITO FT Connect', 'Testing device', 'Rechargeable Bluetooth tester that can record readings for HACCP logs.', NULL, 'Oil from 50 to 200 °C', 90),
    ('VITO tabs', 'Accessory', 'Boil-out cleaning tablets for commercial deep fryers. Corrosive: not for aluminium or household fryers.', NULL, '1 tab for 6–15 L, 2 tabs for 15–25 L', 100),
    ('VITO particle filters', 'Accessory', 'Disposable cellulose inserts that catch crumbs and suspended solids.', NULL, 'Up to 10 filtration cycles each', 110),
    ('VITO cart', 'Accessory', 'Stainless-steel trolley for storing and moving a portable filter.', NULL, 'Loads up to 50 kg', 120);

-- Dummy data. Every account uses the password demo1234 (local development only).
INSERT INTO users (id, name, email, company, password_hash, created_at) VALUES
    (1, 'Demo Chef',       'demo@example.com',     'Demo Diner',       '$2y$12$u8/bx.xGcct3vWnKLUSAIOZurG6yZxn/SomkNZFY1eLAmx9yeT6NO', '2026-11-28 09:00:00'),
    (2, 'Hotel Kitchen',   'hotel@example.com',    'Seaside Hotel',    '$2y$12$8RGnEQYXFGnFtihQWoCamOMJ5h3v35lA/PzrYIDaVuPp88Hubs79y', '2026-11-29 10:00:00'),
    (3, 'Snack Bar Owner', 'snackbar@example.com', 'Corner Snack Bar', '$2y$12$SS8/BEeNtzqJNtmlCHD7BOOZ.oDboTmwKL.b45cP67PBWddtAi0HS', '2026-11-30 11:00:00');

-- Yearly results match calculate_savings() in src/calculator.php. Purchase prices
-- and filter costs are example figures, not a VITO price list.
INSERT INTO calculations
    (user_id, product_type_id, label, weekly_litres, price_per_litre, saving_percent,
     litres_saved, money_saved, co2_saved_kg, device_price, yearly_filter_cost, created_at, updated_at)
VALUES
    (1, 1, 'Main kitchen fryers', 80.00, 2.00, 50.00, 2080.00, 4160.00, 520.00,    NULL,   NULL, '2026-12-01 09:00:00', '2026-12-01 09:00:00'),
    (1, 2, 'Fish counter',        40.00, 2.20, 30.00,  624.00, 1372.80, 156.00,    NULL,   NULL, '2026-12-03 11:30:00', '2026-12-03 11:30:00'),
    (1, 1, 'Lunch line fries',    60.00, 1.85, 50.00, 1560.00, 2886.00, 390.00, 2500.00, 200.00, '2026-12-10 14:15:00', '2026-12-10 14:15:00'),
    (1, 2, 'Weekend grill',       30.00, 1.90, 30.00,  468.00,  889.20, 117.00,    NULL,   NULL, '2026-12-18 16:45:00', '2026-12-18 16:45:00'),
    (2, 1, 'Banquet kitchen',    150.00, 1.75, 50.00, 3900.00, 6825.00, 975.00, 3500.00, 300.00, '2026-12-05 08:20:00', '2026-12-05 08:20:00'),
    (2, 1, 'Poolside bar',        40.00, 1.95, 50.00, 1040.00, 2028.00, 260.00,    NULL,   NULL, '2026-12-12 12:00:00', '2026-12-12 12:00:00'),
    (2, 2, 'Seafood station',     70.00, 2.10, 30.00, 1092.00, 2293.20, 273.00,    NULL,   NULL, '2026-12-15 17:40:00', '2026-12-15 17:40:00'),
    (3, 1, 'Counter fryer',       30.00, 1.60, 50.00,  780.00, 1248.00, 195.00, 2000.00, 100.00, '2026-12-08 13:05:00', '2026-12-08 13:05:00'),
    (3, 2, 'Chicken wings',       20.00, 1.80, 30.00,  312.00,  561.60,  78.00,    NULL,   NULL, '2026-12-20 19:30:00', '2026-12-20 19:30:00');
