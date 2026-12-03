CREATE DATABASE IF NOT EXISTS todo_app;
USE todo_app;

CREATE TABLE IF NOT EXISTS users (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    nama     VARCHAR(100) NOT NULL,
    email    VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    dibuat   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS tasks (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    user_id   INT NOT NULL DEFAULT 0,
    judul     VARCHAR(150) NOT NULL,
    deskripsi TEXT NULL,
    tanggal   DATE NULL,
    status    ENUM('todo', 'progress', 'done') DEFAULT 'todo'
);