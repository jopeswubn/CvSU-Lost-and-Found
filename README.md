# CvSU Lost & Found

A PHP and MySQL web application for reporting, browsing, and claiming
lost and found items at CvSU.

## Technology stack

- PHP 8.2.12
- MySQL database
- Apache HTTP Server (the version bundled with XAMPP)
- No PHP framework, Composer packages, Node.js packages, or JavaScript framework
  are required. The interface uses PHP, HTML, CSS, and JavaScript.

PHP 8.2.12 is the local version verified for this project. The MySQL server
version is not specified here.

## Prerequisites

- Windows with XAMPP installed, including Apache, PHP, and MySQL.
- Git, or a downloaded copy of this repository.
- A browser.
- PHP extensions enabled: `mysqli`, `PDO`, `pdo_mysql`, and `fileinfo`.
  `mysqli` must use `mysqlnd` for prepared-statement result fetching.
- PHP file uploads enabled. The application accepts JPG, PNG, WEBP, and GIF
  images up to 2 MiB each. Set `upload_max_filesize=2M` and
  `post_max_size=8M` in `php.ini` if needed.
- Apache must be able to write to the project's `uploads` directory.

Check PHP and its required extensions from Command Prompt:

```bat
D:\xampp\php\php.exe -v
D:\xampp\php\php.exe -m | findstr /I "mysqli PDO pdo_mysql fileinfo"
```

## Local setup with XAMPP

### 1. Get the project

Clone the repository into XAMPP's document root:

```bat
cd /d "D:\xampp\htdocs\DCIT 24"
git clone https://github.com/jopeswubn/CvSU-Lost-and-Found.git Lost-and-Found-Management-System
cd /d "D:\xampp\htdocs\DCIT 24\Lost-and-Found-Management-System"
```

If you already have the project files, place the project folder under
`D:\xampp\htdocs` and open Command Prompt in that folder instead. Replace
`D:\xampp` in the commands if XAMPP is installed elsewhere.

### 2. Start Apache and MySQL

Open the XAMPP Control Panel and start **Apache** and **MySQL**.

### 3. Create and import the database

The import is for a **new, empty database**. From the project folder, run these
commands in Command Prompt:

```bat
D:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE lostfound_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"
D:\xampp\mysql\bin\mysql.exe -u root lostfound_db < database\lostfound_db.sql
```

XAMPP's default MySQL `root` account has no password. If you have set one, add
`-p` after `-u root` in both commands; MySQL will prompt for it.

Alternatively, open `http://localhost/phpmyadmin`, create a database named
`lostfound_db` using the `utf8mb4_general_ci` collation, select it, and import
`database/lostfound_db.sql`.

### 4. Set the database connection

The default connection is configured in `config/db.php`:

| Parameter | Default |
| --- | --- |
| Database host | `localhost` |
| Database name | `lostfound_db` |
| Database user | `root` |
| Database password | Empty |
| Character set | `utf8mb4` |

Change `$DB_HOST`, `$DB_NAME`, `$DB_USER`, and `$DB_PASS` in `config/db.php` if
your local database uses different credentials. The current configuration uses
the database server's default port.

### 5. Open the application

With the folder at `D:\xampp\htdocs\DCIT 24\Lost-and-Found-Management-System`, open:

```text
http://localhost/DCIT%2024/Lost-and-Found-Management-System/
```

`BASE_URL` and the upload paths are derived from the project location under
Apache's document root. If you put the project in a different folder, use that
folder name in the URL.

For a local setup check, open
`http://localhost/DCIT%2024/Lost-and-Found-Management-System/_project_test.php`. It checks
the database connection and required tables. Do not leave this diagnostic page
publicly accessible on a production server.