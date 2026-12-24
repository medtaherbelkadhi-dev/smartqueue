# SmartQueue

A queue management web application built with **Symfony 7.4**, Doctrine and Twig. Clients take a ticket online, agents call and close tickets, and administrators manage the platform.

Academic project by **Mohamed Taher Belkadhi** and **Iheb Bani Hamad**. The interface is in French.

## Features

- **Client:** account, service list with filters, one active ticket per service, notifications
- **Agent:** call and finish tickets, one ticket in progress per service, call and end times recorded
- **Admin:** manage services, categories, tickets, users and roles, with statistics

## Security

- Role-based access control (client, agent, admin) and hashed passwords
- CSRF protection on sensitive actions
- Login attempts limited to 5 per minute
- HTTP security headers and validated image uploads

## Installation

Requires PHP 8.2 or later, Composer, and MySQL or MariaDB.

```bash
composer install
# Set DATABASE_URL and APP_SECRET in .env.local
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
php -S 127.0.0.1:8000 -t public
```
