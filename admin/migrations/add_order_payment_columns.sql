-- Migration: add payment columns to orders table
ALTER TABLE orders
ADD COLUMN payment_method VARCHAR(50) DEFAULT NULL,
ADD COLUMN payment_status VARCHAR(20) DEFAULT 'pending',
ADD COLUMN payment_reference VARCHAR(255) DEFAULT NULL;