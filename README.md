# Himalaya Trekking Dreams

A trekking-operations platform for Nepal: curated treks, peaks and
activities with a Laravel API backend, an admin panel for content, bookings,
blog, gallery and a JavaScript storefront.

## Platform

- Laravel backend with API controllers for treks, regions, peaks, activities,
  bookings, blog, gallery, FAQs and homepage settings
- Admin panel controllers for every content type
- Booking, auth and external API integration

## Operations services (this release)

- **Weather** (`backend/app/Services/WeatherService.php`) — Open-Meteo
  current and 5-day forecasts for Everest, Annapurna, Langtang, Mustang and
  Manaslu trailheads, cached three hours, with trekking-season advisories
- **Booking flow** (`backend/app/Services/BookingFlow.php`) — a state
  machine (pending, confirmed, in_progress, completed) with permit checks
  and tiered cancellation refunds before the 7-day deadline

## Running

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

## License

MIT — see [LICENSE](LICENSE).
