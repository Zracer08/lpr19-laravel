# ЛПР 19 · Авиакомпания

Laravel 12 · PHP 8.3+ · MySQL 8 или MariaDB 10.6+ · Composer 2

[Отчёт и результаты проверок](REPORT.md) · [История Git](git-log-lpr19.txt) · [Листинги](docs/code.md)

## Запуск

1. Включите расширения PHP mbstring, pdo_mysql, openssl, fileinfo. Установите зависимости командой `composer install`.
2. Скопируйте `.env.example` в `.env`. Укажите реквизиты MySQL, порт и `LAB_CODE=L4-GBDA`. Создайте пустую базу `lpr_temirbek` в utf8mb4 или разрешите Laravel создать её при миграции.
3. Выполните команды в каталоге проекта.

```sh
php artisan key:generate
php artisan config:clear
php artisan migrate --seed
php artisan serve --port=8118
```

Откройте [рейсы](http://127.0.0.1:8118/flights) или [аэропорты](http://127.0.0.1:8118/airports). Сидер рассчитан на пустые таблицы. Для тестов используйте `php artisan test` с расширением pdo_sqlite. Тесты работают в памяти.

![Расписание рейсов](docs/list.png)
