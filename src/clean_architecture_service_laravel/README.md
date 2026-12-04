# Clean Architecture Service for Laravel (application)

This folder is the Laravel 11 application of **Clean Architecture Service for Laravel**, by [IT#Pro Software Development](https://itsharppro.com) and Andrii Voznesenskyi ([SaintAngeLs](https://github.com/SaintAngeLs)).

Documentation is at the repository root:

- [README](../../README.md): overview, installation, API, testing
- [docs/ARCHITECTURE.md](../../docs/ARCHITECTURE.md): the layers and the dependency rule
- [docs/API.md](../../docs/API.md): REST API reference
- [docs/ADDING_A_MODULE.md](../../docs/ADDING_A_MODULE.md): adding a module

Quick start:

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
npm install && npm run build
php artisan serve
```

Contact: [info@itsharppro.com](mailto:info@itsharppro.com) · [voznesenskijandrej5@gmail.com](mailto:voznesenskijandrej5@gmail.com)
