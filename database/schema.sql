SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS issue_reports;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS rentals;
DROP TABLE IF EXISTS bicycles;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id       VARCHAR(12)  NOT NULL,
  first_name    VARCHAR(50)  NOT NULL,
  middle_name   VARCHAR(50)  NULL,
  last_name     VARCHAR(50)  NOT NULL,
  birth_date    DATE         NOT NULL,
  email         VARCHAR(120) NOT NULL,
  mobile_no     VARCHAR(20)  NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  id_type       VARCHAR(30)  NOT NULL,
  id_number     VARCHAR(40)  NOT NULL,
  address       VARCHAR(150) NOT NULL,
  role          ENUM('admin','rider') NOT NULL DEFAULT 'rider',
  status        ENUM('active','suspended') NOT NULL DEFAULT 'active',
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  full_name     VARCHAR(160) GENERATED ALWAYS AS (TRIM(CONCAT_WS(' ', first_name, NULLIF(middle_name,''), last_name))) VIRTUAL,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bicycles (
  bike_id           VARCHAR(12) NOT NULL,
  brand             VARCHAR(40) NOT NULL,
  model_name        VARCHAR(50) NOT NULL,
  category          ENUM('Mountain','Hybrid','City') NOT NULL,
  hourly_rate       DECIMAL(8,2) NOT NULL,
  late_fee_per_hour DECIMAL(8,2) NOT NULL,
  color             VARCHAR(20) NOT NULL,
  photo             VARCHAR(60) NULL,
  status            ENUM('available','rented','maintenance') NOT NULL DEFAULT 'available',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  model             VARCHAR(100) GENERATED ALWAYS AS (CONCAT(brand, ' ', model_name)) VIRTUAL,
  PRIMARY KEY (bike_id),
  KEY idx_bikes_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rentals (
  rental_id        VARCHAR(12) NOT NULL,
  user_id          VARCHAR(12) NOT NULL,
  bike_id          VARCHAR(12) NOT NULL,
  start_time       DATETIME NOT NULL,
  due_time         DATETIME NOT NULL,
  end_time         DATETIME NULL,
  hours_booked     TINYINT UNSIGNED NOT NULL,
  rate_applied     DECIMAL(8,2) NOT NULL,
  late_fee         DECIMAL(10,2) NOT NULL DEFAULT 0,
  damage_fee       DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_amount     DECIMAL(10,2) NOT NULL,
  return_condition ENUM('good','minor_damage','major_damage') NULL,
  status           ENUM('active','returned') NOT NULL DEFAULT 'active',
  PRIMARY KEY (rental_id),
  KEY idx_rent_user (user_id),
  KEY idx_rent_bike (bike_id),
  KEY idx_rent_status_due (status, due_time),
  CONSTRAINT fk_rent_user FOREIGN KEY (user_id) REFERENCES users (user_id),
  CONSTRAINT fk_rent_bike FOREIGN KEY (bike_id) REFERENCES bicycles (bike_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE payments (
  payment_id   VARCHAR(12) NOT NULL,
  rental_id    VARCHAR(12) NOT NULL,
  processed_by VARCHAR(12) NOT NULL,
  payment_type ENUM('cash','gcash') NOT NULL,
  reference_no VARCHAR(30) NULL,
  amount       DECIMAL(10,2) NOT NULL,
  paid_at      DATETIME NOT NULL,
  status       ENUM('paid','pending','refunded') NOT NULL DEFAULT 'paid',
  PRIMARY KEY (payment_id),
  UNIQUE KEY uq_pay_rental (rental_id),
  KEY idx_pay_by (processed_by),
  CONSTRAINT fk_pay_rental FOREIGN KEY (rental_id) REFERENCES rentals (rental_id),
  CONSTRAINT fk_pay_by FOREIGN KEY (processed_by) REFERENCES users (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE issue_reports (
  report_id   VARCHAR(12) NOT NULL,
  user_id     VARCHAR(12) NOT NULL,
  bike_id     VARCHAR(12) NOT NULL,
  rental_id   VARCHAR(12) NULL,
  issue_type  ENUM('brake','tire','chain','gears','frame','accessory','other') NOT NULL,
  description VARCHAR(255) NOT NULL,
  severity    ENUM('low','medium','high') NOT NULL DEFAULT 'low',
  reported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME NULL,
  status      ENUM('open','resolved') NOT NULL DEFAULT 'open',
  PRIMARY KEY (report_id),
  KEY idx_issue_bike (bike_id),
  KEY idx_issue_user (user_id),
  KEY idx_issue_rental (rental_id),
  KEY idx_issue_status (status),
  CONSTRAINT fk_issue_user FOREIGN KEY (user_id) REFERENCES users (user_id),
  CONSTRAINT fk_issue_bike FOREIGN KEY (bike_id) REFERENCES bicycles (bike_id),
  CONSTRAINT fk_issue_rental FOREIGN KEY (rental_id) REFERENCES rentals (rental_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
