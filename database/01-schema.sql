SET NAMES utf8mb4;

CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(100) NOT NULL,
    email         VARCHAR(190) NOT NULL,
    company       VARCHAR(150) NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- The "product type / % saved" table that drives the calculator.
CREATE TABLE product_types (
    id             SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(80) NOT NULL,
    description    VARCHAR(160) NOT NULL DEFAULT '',
    saving_percent DECIMAL(5,2) NOT NULL,
    sort_order     SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_product_types_name (name),
    CONSTRAINT chk_product_types_percent CHECK (saving_percent > 0 AND saving_percent <= 100)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Every calculation belongs to one user. The yearly results are stored together
-- with the percentage used, so changing product_types later does not silently
-- rewrite calculations people have already saved.
CREATE TABLE calculations (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id            INT UNSIGNED NOT NULL,
    product_type_id    SMALLINT UNSIGNED NOT NULL,
    label              VARCHAR(100) NOT NULL,
    weekly_litres      DECIMAL(9,2) NOT NULL,
    price_per_litre    DECIMAL(7,2) NOT NULL,
    saving_percent     DECIMAL(5,2) NOT NULL,
    litres_saved       DECIMAL(12,2) NOT NULL COMMENT 'per year',
    money_saved        DECIMAL(14,2) NOT NULL COMMENT 'per year, EUR',
    co2_saved_kg       DECIMAL(12,2) NOT NULL COMMENT 'per year',
    device_price       DECIMAL(9,2) NULL COMMENT 'optional, EUR, for payback time',
    yearly_filter_cost DECIMAL(9,2) NULL COMMENT 'optional, EUR, for payback time',
    created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_calculations_user (user_id, created_at),
    CONSTRAINT fk_calculations_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_calculations_product_type
        FOREIGN KEY (product_type_id) REFERENCES product_types (id)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Reference list of VITO models, shown on the products page.
CREATE TABLE products (
    id              SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(80) NOT NULL,
    category        ENUM('Portable filter', 'Mobile filter', 'Testing device', 'Accessory') NOT NULL,
    description     VARCHAR(255) NOT NULL,
    filtration_lpm  SMALLINT UNSIGNED NULL COMMENT 'published maximum, litres per minute',
    suits           VARCHAR(160) NOT NULL DEFAULT '',
    sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_products_name (name)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
