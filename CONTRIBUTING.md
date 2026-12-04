# Contributing

Thank you for helping improve **Clean Architecture Service for Laravel**. The project is founded, developed and maintained by the **[IT#Pro Software Development](https://itsharppro.com)** team, led by its author **Andrii Voznesenskyi** ([SaintAngeLs](https://github.com/SaintAngeLs)).

On GitHub: [itsharppro](https://github.com/itsharppro) and [DevITSharpPRO](https://github.com/DevITSharpPRO) (IT#Pro), [SaintAngeLs](https://github.com/SaintAngeLs) (Andrii Voznesenskyi).

## Before you start

- **Bugs and feature requests:** open an issue on [GitHub Issues](https://github.com/itsharppro/clean_architecture_service_laravel/issues).
- **Questions, larger changes or commercial work:** write to [info@itsharppro.com](mailto:info@itsharppro.com) or [voznesenskijandrej5@gmail.com](mailto:voznesenskijandrej5@gmail.com) (Andrii Voznesenskyi).
- **Security issues:** do not open a public issue. Send the details to [info@itsharppro.com](mailto:info@itsharppro.com).

## Development

```bash
cd src/clean_architecture_service_laravel
composer install
cp .env.example .env && php artisan key:generate
php artisan test
vendor/bin/pint --test
```

## Rules for code

- Follow the layers in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). Domain is plain PHP; Application depends only on Domain. `tests/Architecture` checks this.
- One use case = one command or query + one handler.
- New behaviour comes with tests: unit tests for Domain and Application, a feature test for HTTP.
- Code style is Laravel Pint (`vendor/bin/pint`).

## Pull requests

1. Fork the repository and branch from `main`.
2. Keep one change per pull request.
3. Make sure `php artisan test` and `vendor/bin/pint --test` pass. CI runs both.
4. Describe what changed and why, and link the issue.

By contributing, you agree that your contribution is licensed under the [MIT License](LICENSE).
