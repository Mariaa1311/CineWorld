# CineWorld 🎬

A cinema booking website built with **Laravel 13** and **MySQL** (midterm project).
Browse movies, pick a showtime, choose your seats on an interactive seat map and manage your bookings.

## Features

**Customers**
- Browse and search movies (by title or genre)
- Movie page with upcoming showtimes, grouped by day, with seats left
- Register / log in / log out
- Interactive seat map (max 8 seats per booking), live total price
- Ten-minute pending seat reservations with expiry and safe seat release
- Demo payment methods (ABA Pay, ACLEDA, Wing, card and cash); no real money is transferred
- One successful payment record per confirmed booking
- Printable admission ticket with a ticket-only QR code
- Booking history analytics: bookings, confirmed tickets, total demo spend and six-month spending chart

**Admin** (`/admin`)
- Dashboard: movie / showtime / booking counts, revenue, recent bookings and payment method summaries
- Add, edit and delete movies
- Add and delete showtimes (blocks double-booking a hall at the same time)
- Search and filter bookings by status and date range
- Export booking reports and successful payment revenue as CSV
- Scan ticket QR codes or search booking references for staff check-in

## Requirements

- PHP 8.3+ (with `pdo_mysql`, `mbstring`, `xml`)
- Composer
- MySQL 8 / MariaDB

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty database called `cineworld` (e.g. in phpMyAdmin or
`mysql -u root -e "CREATE DATABASE cineworld"`), then check the `DB_*` values in `.env`.
Also set `APP_TIMEZONE` to your local timezone so showtimes match your clock. The supplied `.env.example` uses `Asia/Phnom_Penh` as the default. This project archive intentionally does not include a real `.env`; create your own from `.env.example`.

```bash
php artisan migrate --seed
php artisan serve
```

Open http://localhost:8000

The UI uses Bootstrap 5 from a CDN, so there is **no `npm install` / build step**.

## Demo accounts (password: `password`)

| Role  | Email                  |
|-------|------------------------|
| Admin | admin@cineworld.test   |
| User  | user@cineworld.test    |

## Database design

| Table           | Purpose                                                      |
|-----------------|--------------------------------------------------------------|
| `users`         | Accounts (`is_admin` flag marks admins)                      |
| `movies`        | Title, genre, duration, rating, description, poster          |
| `halls`         | Name + seat grid (`seat_rows` × `seats_per_row`)             |
| `showtimes`     | A movie in a hall at a date/time with a ticket price         |
| `bookings`      | A user's booking for a showtime (reference, total, status, expiry, check-in) |
| `booking_seats` | One row per booked seat, e.g. `B7`                           |
| `payments`      | One payment record per booking, including method, amount, status and transaction reference |
| `movie_reviews` | Customer movie ratings and reviews                           |

`booking_seats` has a **unique key on `(showtime_id, seat)`**, so two people can never
book the same seat – the database rejects the second attempt and the user is asked to pick again. `payments.booking_id` is also unique so a booking cannot receive duplicate payment records.

## QR code behavior

- The payment-page QR is a **demo payment reference only**. It does not connect to ABA, ACLEDA, Wing or any bank.
- The printed ticket QR uses a `CINEWORLD-TICKET:` booking reference. Staff scan it on `/admin/tickets/verify` to look up and check in a confirmed booking.
- Camera access requires HTTPS on a hosted site (localhost is allowed for development).

## Deployment

See [DEPLOYMENT.md](DEPLOYMENT.md) for production environment variables, HTTPS, database backup and error logging guidance. Do not upload `.env` or production credentials to GitHub.

## Project structure

```
app/Http/Controllers/
    MovieController.php       list + movie details
    AuthController.php        register / login / logout
    BookingController.php     seat map, booking, my bookings, cancel
    Admin/                    Dashboard, Movie, Showtime controllers
app/Http/Middleware/EnsureUserIsAdmin.php   the `admin` route middleware
app/Models/                   User, Movie, Hall, Showtime, Booking, BookingSeat
database/migrations/          schema
database/seeders/DatabaseSeeder.php   demo users, halls, movies, 7 days of showtimes
resources/views/              Blade templates (layouts, auth, movies, bookings, admin)
routes/web.php                all routes
```
