.DEFAULT_GOAL := help

COMPOSE       ?= docker compose
APP           ?= app
USER          ?= www-data
DOCKER_UID    ?= $(shell id -u)
DOCKER_GID    ?= $(shell id -g)

export DOCKER_UID
export DOCKER_GID

EXEC           = $(COMPOSE) exec -u $(USER) $(APP)
EXEC_ROOT      = $(COMPOSE) exec -u root $(APP)
ARTISAN        = $(EXEC) php artisan
COMPOSER       = $(EXEC) composer

.PHONY: help up up-tools up-queue up-all down down-v restart ps logs logs-app \
	build build-nc setup install bash shell artisan composer migrate rollback \
	status fresh seed test tinker clear cache permissions storage-link key \
	wait-db db-shell redis-cli npm destroy prune

##@ Ambiente

help: ## Lista todos os alvos disponíveis
	@awk 'BEGIN {FS = ":.*##"; printf "\n\033[1mGarimpo Licitação — Makefile\033[0m\n"} \
		/^##@/ { printf "\n\033[1m%s\033[0m\n", substr($$0, 5) } \
		/^[a-zA-Z0-9_-]+:.*?##/ { printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2 }' $(MAKEFILE_LIST)
	@printf "\nExemplos:\n"
	@printf "  make artisan cmd=\"route:list\"\n"
	@printf "  make composer cmd=\"require vendor/pacote\"\n"
	@printf "  make logs s=app\n"
	@printf "  make build NC=1\n\n"

up: ## Sobe app, nginx, MySQL e Redis
	$(COMPOSE) up -d --remove-orphans
	@$(MAKE) --no-print-directory ps

up-tools: ## Sobe o núcleo + phpMyAdmin e Mailhog (perfil tools)
	$(COMPOSE) --profile tools up -d --remove-orphans
	@$(MAKE) --no-print-directory ps

up-queue: ## Sobe o núcleo + worker e scheduler (perfil queue)
	$(COMPOSE) --profile queue up -d --remove-orphans
	@$(MAKE) --no-print-directory ps

up-all: ## Sobe todos os serviços (núcleo + tools + queue)
	$(COMPOSE) --profile tools --profile queue up -d --remove-orphans
	@$(MAKE) --no-print-directory ps

down: ## Para e remove os containers (mantém volumes)
	$(COMPOSE) --profile tools --profile queue down --remove-orphans

down-v: ## Para containers e APAGA volumes (dados do MySQL/Redis)
	$(COMPOSE) --profile tools --profile queue down --remove-orphans -v

restart: ## Reinicia os containers em execução
	$(COMPOSE) restart

ps: ## Lista o status dos containers
	$(COMPOSE) ps

logs: ## Segue logs (use s=app|nginx|db|redis|worker)
	$(COMPOSE) logs -f --tail=100 $(s)

logs-app: ## Segue logs do PHP-FPM
	$(COMPOSE) logs -f --tail=100 app

##@ Imagens

build: ## Rebuild das imagens (NC=1 para --no-cache)
	$(COMPOSE) build $(if $(NC),--no-cache,)

build-nc: ## Rebuild das imagens sem cache
	$(COMPOSE) build --no-cache

##@ Bootstrap

setup: install ## Alias de install

install: ## Copia .env, sobe containers, composer, APP_KEY, migrate
	@if [ ! -f .env ]; then \
		cp .env.example .env; \
		echo "Arquivo .env criado a partir de .env.example"; \
	else \
		echo "Arquivo .env já existe — mantido"; \
	fi
	$(COMPOSE) up -d --build --remove-orphans
	@$(MAKE) --no-print-directory wait-db
	$(COMPOSER) install --no-interaction --prefer-dist
	$(ARTISAN) key:generate --ansi
	@$(MAKE) --no-print-directory permissions
	$(ARTISAN) migrate --force
	$(ARTISAN) storage:link || true
	@echo ""
	@echo "Ambiente pronto."
	@echo "  App:        http://localhost:$${APP_PORT:-8000}"
	@echo "  phpMyAdmin: make up-tools  →  http://localhost:$${FORWARD_PHPMYADMIN_PORT:-8081}"
	@echo "  Mailhog:    make up-tools  →  http://localhost:$${FORWARD_MAILHOG_PORT:-8025}"
	@echo "  Fila/cron:  make up-queue"
	@echo ""

wait-db: ## Aguarda o healthcheck do MySQL
	@echo "Aguardando MySQL saudável..."
	@i=0; \
	until $(COMPOSE) exec -T db bash -c 'mysqladmin ping -h 127.0.0.1 -uroot -p"$$MYSQL_ROOT_PASSWORD" --silent' >/dev/null 2>&1; do \
		i=$$((i+1)); \
		if [ $$i -ge 60 ]; then echo "MySQL não ficou pronto a tempo."; exit 1; fi; \
		sleep 2; \
	done
	@echo "MySQL pronto."

##@ Shell

bash: ## Shell bash no container app (www-data)
	$(EXEC) bash

shell: bash ## Alias de bash

db-shell: ## Cliente MySQL no container db
	$(COMPOSE) exec db bash -c 'mysql -uroot -p"$$MYSQL_ROOT_PASSWORD" "$$MYSQL_DATABASE"'

redis-cli: ## redis-cli no container redis
	$(COMPOSE) exec redis redis-cli

##@ Laravel / Composer

artisan: ## Roda artisan (ex.: make artisan cmd="route:list")
	$(ARTISAN) $(cmd)

composer: ## Roda composer (ex.: make composer cmd="update")
	$(COMPOSER) $(cmd)

migrate: ## php artisan migrate
	$(ARTISAN) migrate

rollback: ## php artisan migrate:rollback
	$(ARTISAN) migrate:rollback

status: ## php artisan migrate:status
	$(ARTISAN) migrate:status

fresh: ## migrate:fresh --seed (APAGA os dados)
	$(ARTISAN) migrate:fresh --seed

seed: ## php artisan db:seed
	$(ARTISAN) db:seed

test: ## php artisan test
	$(ARTISAN) test $(cmd)

tinker: ## php artisan tinker
	$(ARTISAN) tinker

clear: ## Limpa caches de config, route, view e application
	$(ARTISAN) optimize:clear

cache: ## Cacheia config, rotas e views
	$(ARTISAN) config:cache
	$(ARTISAN) route:cache
	$(ARTISAN) view:cache

key: ## Gera APP_KEY (não sobrescreve se já existir)
	$(ARTISAN) key:generate --ansi

storage-link: ## php artisan storage:link
	$(ARTISAN) storage:link

permissions: ## Ajusta dono/permissão de storage e bootstrap/cache
	$(EXEC_ROOT) chown -R www-data:www-data storage bootstrap/cache
	$(EXEC_ROOT) chmod -R ug+rwx storage bootstrap/cache

npm: ## npm no host (Laravel Mix). Ex.: make npm cmd="run dev"
	npm $(cmd)

##@ Limpeza

destroy: ## Equivale a down-v (apaga volumes)
	@$(MAKE) --no-print-directory down-v

prune: ## Remove imagens/volumes Docker não usados no host
	docker system prune -f
