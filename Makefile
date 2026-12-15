DC := docker compose
APP := $(DC) exec app

.DEFAULT_GOAL := help
.PHONY: help setup up down restart build logs shell artisan migrate fresh test pint tinker

help: ## List available commands
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-10s\033[0m %s\n", $$1, $$2}'

setup: ## First run: create .env, build images, start the stack
	@test -f .env || cp .env.example .env
	$(DC) up -d --build
	@echo "API: http://localhost:$${APP_PORT:-8000}/api  |  Mailpit: http://localhost:8025"

up: ## Start the stack
	$(DC) up -d

down: ## Stop the stack
	$(DC) down

restart: ## Restart the stack
	$(DC) restart

build: ## Rebuild the images
	$(DC) build

logs: ## Follow logs (app + nginx)
	$(DC) logs -f app nginx

shell: ## Shell inside the app container
	$(APP) sh

artisan: ## Run artisan: make artisan c="route:list --path=api"
	$(APP) php artisan $(c)

migrate: ## Run migrations
	$(APP) php artisan migrate

fresh: ## Drop everything and re-run migrations
	$(APP) php artisan migrate:fresh

test: ## Run the test suite (uses the ign_map_testing database)
	$(APP) php artisan test

pint: ## Format code with Pint
	$(APP) ./vendor/bin/pint

tinker: ## Open tinker
	$(APP) php artisan tinker
