-- Sample database initialization script
-- This will be executed when the PostgreSQL container starts for the first time

CREATE TABLE IF NOT EXISTS employees (
    id SERIAL PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(200),
    department VARCHAR(100),
    salary DECIMAL(10, 2),
    hire_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample data
INSERT INTO employees (first_name, last_name, email, department, salary, hire_date) VALUES
    ('John', 'Doe', 'john.doe@example.com', 'Engineering', 75000.00, '2022-01-15'),
    ('Jane', 'Smith', 'jane.smith@example.com', 'Marketing', 65000.00, '2021-06-01'),
    ('Bob', 'Johnson', 'bob.johnson@example.com', 'Engineering', 80000.00, '2020-03-10'),
    ('Alice', 'Williams', 'alice.williams@example.com', 'HR', 55000.00, '2023-02-20'),
    ('Charlie', 'Brown', 'charlie.brown@example.com', 'Sales', 70000.00, '2022-08-05');

CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    category VARCHAR(100),
    price DECIMAL(10, 2),
    stock_quantity INTEGER,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO products (name, category, price, stock_quantity) VALUES
    ('Laptop Pro', 'Electronics', 1299.99, 50),
    ('Wireless Mouse', 'Electronics', 29.99, 200),
    ('Office Chair', 'Furniture', 249.99, 75),
    ('Desk Lamp', 'Furniture', 45.99, 150),
    ('Notebook Pack', 'Stationery', 12.99, 500);
