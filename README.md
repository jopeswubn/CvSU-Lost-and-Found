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

## Local setup with XAMPP

### 1. Get the project

Clone the repository into XAMPP's document root.

OR

Download the ZIP file of this repository and extract all to `C:\xampp\htdocs`. 

### 2. Start Apache and MySQL

Open the XAMPP Control Panel and start **Apache** and **MySQL**.

### 3. Create and import the database

The import is for a **new, empty database**. 
Create a database named `lostfound_db` using the `utf8mb4_general_ci` collation, select it, and import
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

With the folder at `C:\xampp\htdocs`, open:

```text
http://localhost/CvSU-Lost-and-Found-main/
```

`BASE_URL` and the upload paths are derived from the project location under

Apache's document root. If you put the project in a different folder, use that
folder name in the URL.

## Authors | BSIT 2-5

| Name | github Username |
| --- | --- |
| Adriel Luis H. Roncal | Ramen Nagi |
| Aeithan Artim P. Feliciano | tan |
| Erastus Arnon Brethren C. Catapang | Schii | 
| John Raymond E. Selpo | jopeswubn |
| Kenth Gladwin C. Gamayon | kenth1234 |
| Paul Gabriel B. Pagdanganan | Kuraa |
| Quirksten B. Fajutagana | Kurtt |
| Ralph Laurence Q. Valenzuela | ralarp213 |
