-- Active: 1750086339056@@127.0.0.1@3306@mysql
-- მონაცემთა ბაზის შექმნა
CREATE DATABASE IF NOT EXISTS library_db 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE library_db;

-- ავტორების ცხრილი
CREATE TABLE IF NOT EXISTS authors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB 
  DEFAULT CHARSET=utf8mb4 
  COLLATE=utf8mb4_unicode_ci;

-- წიგნების ცხრილი
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    publication_year INT NOT NULL,
    status ENUM('თავისუფალი', 'დაკავებული') 
        CHARACTER SET utf8mb4 
        COLLATE utf8mb4_unicode_ci 
        DEFAULT 'თავისუფალი',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP 
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB 
  DEFAULT CHARSET=utf8mb4 
  COLLATE=utf8mb4_unicode_ci;

-- წიგნებისა და ავტორების კავშირის ცხრილი (many-to-many)
CREATE TABLE IF NOT EXISTS book_authors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    author_id INT NOT NULL,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES authors(id) ON DELETE CASCADE,
    UNIQUE KEY unique_book_author (book_id, author_id)
) ENGINE=InnoDB 
  DEFAULT CHARSET=utf8mb4 
  COLLATE=utf8mb4_unicode_ci;
