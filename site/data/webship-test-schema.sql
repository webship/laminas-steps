-- The tables of the test app of webship/laminas-steps: the accounts of the
-- login form (created by bin/webship-test-users.php, never by a feature) and
-- the albums of the tutorial, twelve of them, so the list has three pages.
CREATE TABLE IF NOT EXISTS users (
    username VARCHAR(64) NOT NULL PRIMARY KEY,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    display_name VARCHAR(255) NOT NULL,
    role VARCHAR(32) NOT NULL
) DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS album (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    artist VARCHAR(100) NOT NULL,
    title VARCHAR(100) NOT NULL
) DEFAULT CHARSET=utf8mb4;

DELETE FROM album;
ALTER TABLE album AUTO_INCREMENT = 1;
INSERT INTO album (artist, title) VALUES
    ('The Military Wives', 'In My Dreams'),
    ('Adele', '21'),
    ('Bruce Springsteen', 'Wrecking Ball (Deluxe)'),
    ('Lana Del Rey', 'Born To Die'),
    ('Gotye', 'Making Mirrors'),
    ('The Northern Lights', 'Harbour Songs'),
    ('Cedar Quartet', 'Morning Strings'),
    ('Delta Avenue', 'City Lights'),
    ('Echo Valley', 'Distant Hills'),
    ('Juniper Road', 'Open Fields'),
    ('Maple Street Band', 'Back Porch Stories'),
    ('Silver Harbour', 'Tide and Time');
