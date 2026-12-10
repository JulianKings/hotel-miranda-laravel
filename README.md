# Hotel Miranda — Website and API

Public website and booking flow for **Hotel Miranda**, a fictional hotel. Built with **Laravel 13**, it lets guests browse rooms, check availability for their dates, book and pay online. The same app also serves the **JSON API** used by the admin dashboard.

**Live demo:** https://miranda.julianreyeslahoz.es/
**Admin dashboard (separate repo):** [hotel-miranda-dashboard](https://github.com/JulianKings/hotel-miranda-dashboard)

![Hotel Miranda home page](docs/screenshot-home.png)

![Room details with the availability form](docs/screenshot-room.png)

## Features

- **Room search by dates**: lists only rooms with no booking overlapping the chosen check-in and check-out.
- **Room details and booking**: book a room and pay in the same step.
- **Swappable payment gateway**: payments go through a `PaymentService` interface, and a service provider picks the implementation from `PAYMENT_PROVIDER`: a demo gateway that charges nothing and records the payment (the default), or **Stripe**. Controllers don't change when the gateway does.
- **Offers page**: rooms with a discount above 10%, best offers first.
- **Contact form** stored in the database.
- **User accounts**: registration, login, password reset, email verification and profile management (Laravel Breeze).
- **Activities management** for logged-in users (create, edit, delete) and a list of their bookings.
- **Dashboard API** under `/api`: REST endpoints for rooms, bookings, staff, contact messages, amenities and guests. Staff sign in at `POST /api/login` and get a **Sanctum** token. Includes rate limiting and CORS.
- **Seeded demo data**: rooms with bookings, amenities, contact messages and test users, generated with factories.

## Tech stack

| Area | Technology |
| --- | --- |
| Back-end | PHP 8.4, Laravel 13, Eloquent ORM |
| API auth | Laravel Sanctum (token-based) |
| Front-end | Blade templates, Tailwind CSS, Alpine.js |
| Payments | Stripe (`stripe/stripe-php`) or a demo gateway |
| Database | MariaDB in production, SQLite locally |
| Testing | Pest (feature tests for auth, booking, the dashboard API and security) |
| CI/CD | GitHub Actions: dependency audit, build and tests on every push; deploys `main` to a VPS with Docker |

## Running it locally

Requirements: PHP 8.4, Composer and Node.js.

```bash
git clone https://github.com/JulianKings/hotel-miranda-laravel.git
cd hotel-miranda-laravel
cp .env.example .env          # SQLite by default

composer install
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed

npm install
npm run build
php artisan serve
```

The site is then available at http://localhost:8000, and the API at http://localhost:8000/api.

Payments use the demo gateway by default. To test Stripe, set `PAYMENT_PROVIDER=stripe` with Stripe's test keys in `STRIPE_KEY` and `STRIPE_SECRET`, and use a [test card](https://docs.stripe.com/testing) such as `4242 4242 4242 4242`.

Run the tests with:

```bash
php artisan test
```

## Project structure

```
app/
├── Http/Controllers/       # Index, Rooms, Booking, Contact, Activity, About, Profile
│   └── Api/                # dashboard API: Login, Room, Booking, Staff, Contact, Amenity, Client
├── Interfaces/             # PaymentService
├── Services/               # StripePaymentService, CSVPaymentService (demo)
├── Providers/              # PaymentProvider (binds the payment gateway)
├── Models/                 # Room, Booking, Amenity, Payment, Activity, Contact, User, Admin
└── Utils/RoomUtils.php     # availability query between two dates
database/                   # migrations, factories, seeders
resources/views/            # Blade views (hotel pages, auth, bookings, activities)
routes/api.php              # dashboard API routes
tests/Feature/              # Pest feature tests
deploy/                     # production Docker setup and deploy script
```

## Author

**Julián Reyes Lahoz**: [julianreyeslahoz.es](https://www.julianreyeslahoz.es/) · [LinkedIn](https://www.linkedin.com/in/juli%C3%A1n-reyes-lahoz-05702a266/)
