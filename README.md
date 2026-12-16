# Garimpo Licitação

Laravel 8 com PHP 8.0-FPM, Nginx, MySQL 8 e Redis via Docker Compose. O Sail permanece no `composer.json` apenas como dependência de desenvolvimento; o ambiente oficial deste repositório é a stack na raiz (`Dockerfile`, `docker-compose.yml`, `Makefile`).

## Subir do zero

Pré-requisitos: Docker Engine + Docker Compose v2 e GNU Make.

```bash
cp .env.example .env   # o make setup também faz isso se .env não existir
make setup
```

`make setup` copia o `.env` se faltar, constrói a imagem PHP 8.0-FPM, sobe `app` / `nginx` / `db` / `redis`, espera o MySQL ficar saudável, roda `composer install`, gera `APP_KEY` (sem sobrescrever se já existir) e executa `php artisan migrate`.

Aplicação: [http://localhost:8000](http://localhost:8000)

```bash
make up          # sobe o núcleo (app, nginx, db, redis)
make up-tools    # + phpMyAdmin (:8081) e Mailhog (:8025)
make up-queue    # + worker e scheduler (comando garimpo:pncp)
make up-all      # tudo
make down        # para os containers (mantém o volume do MySQL)
```

## Makefile

```bash
make help                 # lista os alvos
make bash                 # shell no container app
make artisan cmd="route:list"
make composer cmd="update"
make migrate              # make fresh / make seed / make rollback
make test
make clear
make logs s=app
make build                # make build NC=1  → sem cache
```

Fila assíncrona: em `.env` defina `QUEUE_CONNECTION=redis` e rode `make up-queue`. Com `QUEUE_CONNECTION=sync` (padrão) os jobs rodam inline, sem worker.

## Banco e Redis (alinhar com o compose)

O `docker-compose.yml` interpola o `.env`. Estes valores precisam coincidir:

```dotenv
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=garimpo_licitacao
DB_USERNAME=garimpo
DB_PASSWORD=secret
DB_ROOT_PASSWORD=secret

REDIS_CLIENT=phpredis
REDIS_HOST=redis
REDIS_PORT=6379

CACHE_DRIVER=redis
SESSION_DRIVER=redis
QUEUE_CONNECTION=sync

MAIL_HOST=mailhog
MAIL_PORT=1025
APP_URL=http://localhost:8000
APP_PORT=8000
```

`DB_HOST` é o nome do serviço (`db`), não `127.0.0.1`. Os dados do MySQL ficam no volume nomeado `garimpo-mysql`. `make down` não apaga esse volume; `make down-v` / `make destroy` apagam.

Acesso ao MySQL no host: `127.0.0.1:${FORWARD_DB_PORT:-3306}` com o mesmo usuário/senha. phpMyAdmin: `make up-tools` → [http://localhost:8081](http://localhost:8081). Mailhog UI: [http://localhost:8025](http://localhost:8025).

## Permissões (`storage` e `bootstrap/cache`)

A imagem mapeia `www-data` para o UID/GID do host (`id -u` / `id -g`) na build, para evitar arquivos root no bind mount. O entrypoint cria os diretórios do Laravel e ajusta dono quando o processo inicia como root (PHP-FPM).

Se aparecer `The stream or file could not be opened in append mode` ou erro 500 em cache:

```bash
make permissions
```

Isso faz `chown www-data` + `chmod ug+rwx` em `storage` e `bootstrap/cache` dentro do container.

## Compatibilidade Laravel 8 / PHP 8.0

- Imagem `php:8.0.30-fpm-bullseye` (última 8.0 patch). PHP 8.0 está EOL; use só em desenvolvimento alinhado ao `composer.json` (`^7.3|^8.0` + `laravel/framework: ^8.75`).
- Extensões: `pdo_mysql`, `mbstring`, `exif`, `pcntl`, `bcmath`, `gd`, `zip`, `intl`, `opcache`, `sockets`, `soap`, `redis` (phpredis 6.0.2). Composer 2.6.6 (última linha que roda em PHP 8.0; Composer ≥ 2.7 exige PHP 8.1).
- MySQL 8 com `mysql_native_password` para o PDO do PHP 8.0.
- Worker/scheduler usam o mesmo Dockerfile. O scheduler dispara `garimpo:pncp` (8h e 14h) quando o perfil `queue` está ativo.

Portas ocupadas no host: altere `APP_PORT`, `FORWARD_DB_PORT`, etc. no `.env`, ou copie `docker-compose.override.yml.example` para `docker-compose.override.yml`.

---

<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400"></a></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
