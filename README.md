# Easy EV Charging

Easy EV Charging is a PHP and MySQL web application for managing electric vehicle charging locations, user check-ins, live availability, and charging history. It includes separate user and admin dashboards so customers can find stations while administrators can monitor usage and manage locations.

![PHP](https://img.shields.io/badge/PHP-8%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Status](https://img.shields.io/badge/Status-Academic%20Project-3b3b98?style=for-the-badge)

## Application Preview

### Login

Clean authentication entry point with email and password login, plus a registration link for new users.

![Login screen](docs/screenshots/login.png)

### User Dashboard

Users can search charging locations, view hourly rates, see live station availability, and check in to available charging locations.

![User dashboard](docs/screenshots/user-dashboard.png)

### Charging History

Completed charging sessions are stored with start time, end time, location, and calculated total cost.

![Charging history](docs/screenshots/user-history.png)

The history view supports a longer record of previous sessions so users can review past charging activity over time.

![Extended charging history](docs/screenshots/user-checkout-history.png)

### Checkout Flow

When a user checks out, the app calculates the session cost and moves the record into the user's charging history.

![Charging complete](docs/screenshots/charging-complete.png)

### Admin Dashboard

Administrators can view every charging location, total station capacity, active usage, available station count, and search locations by ID or description.

![Admin dashboard](docs/screenshots/admin-dashboard.png)

### Admin Monitoring

The admin view separates available locations, full locations, registered users, and users currently checked in.

![Admin monitoring](docs/screenshots/admin-monitoring.png)

### Location Management

Admins can add new charging locations, update existing locations, set station counts, and configure hourly charging rates.

![Location management](docs/screenshots/location-management.png)

## Features

- User registration with role selection for `user` or `admin`
- Secure password storage using PHP `password_hash`
- Login flow that redirects users to the correct dashboard by role
- User search for charging locations by ID or description
- Live availability calculation based on active charging sessions
- Check-in and check-out workflow for charging sessions
- Automatic cost calculation using hourly station rates
- User charging history with completed session records
- Admin overview of all charging locations and station usage
- Admin lists for available locations, full locations, all users, and active check-ins
- Admin add/edit workflow for charging locations

## Tech Stack

- PHP
- MySQL
- MySQLi prepared statements
- HTML and CSS
- Browser sessions with PHP `$_SESSION`

## Project Structure

```text
Easy EV Charging/
+-- classes/
|   +-- DB.php
+-- database/
|   +-- easy_ev_charging.sql
+-- docs/
|   +-- screenshots/
+-- dashboard_admin.php
+-- dashboard_user.php
+-- index.php
+-- location_edit.php
+-- logout.php
+-- register.php
+-- README.md
```

## Local Setup

### 1. Install prerequisites

Install a local PHP and MySQL environment. Any of these will work:

- XAMPP
- MAMP
- WAMP
- Native PHP plus MySQL

### 2. Clone the repository

```bash
git clone https://github.com/RusiraLiyanage/Easy-EV-Charging.git
cd Easy-EV-Charging
```

### 3. Create the database

Import the included SQL file into MySQL:

```bash
mysql -u root -p < database/easy_ev_charging.sql
```

If you are using phpMyAdmin:

1. Open phpMyAdmin.
2. Create or select a database named `easy_ev_charging`.
3. Open the Import tab.
4. Select `database/easy_ev_charging.sql`.
5. Run the import.

### 4. Configure the database connection

The database connection is stored in `classes/DB.php`.

```php
return new mysqli("localhost", "root", "", "easy_ev_charging");
```

Update the username, password, host, or database name if your local MySQL setup is different.

### 5. Run the project locally

If using XAMPP, MAMP, or WAMP, place the project folder inside your web server document root, then open:

```text
http://localhost/Easy-EV-Charging/index.php
```

You can also run it with PHP's built-in development server from the project folder:

```bash
php -S localhost:8000
```

Then open:

```text
http://localhost:8000/index.php
```

### 6. Create test accounts

Open the registration page and create accounts as needed:

```text
http://localhost:8000/register.php
```

Choose `user` for a customer account or `admin` for an administrator account.

## Main Workflows

### User workflow

1. Register or log in as a user.
2. Search for a charging location.
3. Check station availability.
4. Check in to begin charging.
5. Check out to finish charging.
6. Review the completed session in charging history.

### Admin workflow

1. Register or log in as an admin.
2. Review all charging locations.
3. Monitor active station usage and availability.
4. View full locations and available locations.
5. Review registered users and users currently checked in.
6. Add or edit charging locations from the location management page.

## Notes

- The app uses the `Australia/Sydney` timezone in the PHP pages.
- The included SQL file creates the required database tables and starter charging locations.
- Charging cost is calculated in whole-hour blocks using the location's hourly rate.
