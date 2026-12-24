![IBF Muslimah Gym](.github/cover.jpg)

# IBF Muslimah Gym

IBF Muslimah Gym is a women-only training space with Gym and Workout programs. Prospective members pick a package, fill in their details, and upload a transfer receipt right from the website.

The system has four panels. Admins verify payments and set class schedules, members book sessions and manage packages, personal trainers leave feedback after each session, and the owner views reservation, schedule, and payment reports.

**Built with:** Laravel, Filament, Laravel Reverb, Laravel Excel, MySQL

## Running it

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

The commercial website template (CSS, JavaScript, images) is not included because its licence does not allow sharing, so the public pages will appear unstyled.
