# CineWorld Upgrade Notes

This version builds on the existing Laravel CineWorld project.

## Included improvements

1. **Ticket QR verification**
   - Customer ticket QR encodes the booking reference.
   - Admin can scan the QR using a camera or enter the reference manually.
   - Only confirmed bookings with successful payment records can be checked in.
   - A ticket can only be checked in once.

2. **Admin analytics**
   - Added pending payment and checked-in ticket totals.
   - Added successful payment totals grouped by payment method.
   - Preserved the existing revenue, daily performance and popular movie summaries.

3. **Automatic unpaid reservation expiry**
   - New seat reservations expire after 10 minutes.
   - The payment page shows a countdown.
   - Expired reservations release their seats.
   - The scheduler runs `bookings:expire-pending` every minute.
   - Expired reservations are also cleaned during a new booking attempt, so seats do not rely only on the scheduler.

4. **Customer profile**
   - Update name and email.
   - Change password after entering the current password.

5. **Movie reviews**
   - Customers with a confirmed booking for a movie can submit or update one review.
   - Reviews include a 1–5 rating and optional comment.

6. **Email confirmation**
   - Sends a booking confirmation email after successful demo payment.
   - Email includes movie, showtime, seats, booking reference and a ticket link.
   - Configure a working mail transport in `.env` to deliver email. If mail is not configured, booking confirmation still completes; inspect Laravel logs for mail errors.

7. **Advanced movie search**
   - Search by title.
   - Filter by genre and release year.
   - Sort by title, newest release or number of upcoming showtimes.

## Installation

1. Back up your current project folder and database.
2. Extract this ZIP.
3. Copy your existing `.env` into the extracted project (this ZIP intentionally does not include private environment credentials).
4. Open a terminal in the Laravel project folder.
5. Run:

```bash
composer install
php artisan migrate
php artisan optimize:clear
php artisan serve
```

Do **not** run `php artisan migrate:fresh`; it deletes existing database records.

## Enable automatic expiry on local Windows development

Keep the Laravel development server running in one terminal:

```bash
php artisan serve
```

Open a second terminal in the same project folder and run:

```bash
php artisan schedule:work
```

The scheduler will run the unpaid booking expiry command every minute. On production hosting, configure Laravel's scheduler to run `php artisan schedule:run` every minute.

You can also run the expiry command manually:

```bash
php artisan bookings:expire-pending
```

## Email setup

Configure your SMTP values in `.env` (use your own provider credentials; do not share them publicly), then clear cached configuration:

```bash
php artisan config:clear
```

## Suggested test checklist

- Register/login as a customer.
- Search by title, genre, year and sort option.
- Book seats and confirm the 10-minute payment countdown appears.
- Complete a demo payment and confirm the booking.
- Confirm the ticket QR appears and can be scanned from the admin ticket verification page.
- Check in once; scan the same QR again and confirm it is rejected as already used.
- Create a movie review after a confirmed booking.
- Update the customer profile and password.
- Log in as admin and inspect analytics and payment method totals.
- Create a pending reservation and let it expire, or manually run the expiry command; confirm its seats become available again.

## Important limitations

- Payments remain **simulated**. The QR codes are not ABA KHQR or bank payment requests and do not move real money.
- Email delivery requires valid SMTP configuration.
- Camera QR scanning requires browser camera permission and HTTPS (localhost is usually allowed for local testing).
