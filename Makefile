SHELL := /bin/sh
COMPOSE ?= docker compose
HEALTH_URL ?= http://localhost:8080/health

.PHONY: help up env test seed logs down reset kind-up

help:
	@echo "Buyruqlar: up, env, test, seed, logs, down, reset, kind-up"

# .env bo'lmasa .env.example dan yasaydi va sirlarni openssl rand bilan to'ldiradi; mavjud .env ga tegmaydi.
env:
	@if [ -f .env ]; then \
		echo ".env mavjud, o'zgartirilmadi"; \
	else \
		cp .env.example .env; \
		sed -i.bak "s|^APP_KEY=.*|APP_KEY=base64:$$(openssl rand -base64 32)|" .env; \
		sed -i.bak "s|^DB_PASSWORD=.*|DB_PASSWORD=$$(openssl rand -hex 16)|" .env; \
		sed -i.bak "s|^API_TOKEN=.*|API_TOKEN=$$(openssl rand -hex 24)|" .env; \
		rm -f .env.bak; \
		echo ".env yaratildi (sirlar tasodifiy qiymatlar bilan to'ldirildi)"; \
	fi

up: env
	$(COMPOSE) up -d --build
	@echo "Ilova tayyor bo'lishi kutilmoqda..."
	@i=0; \
	until curl -fsS $(HEALTH_URL) >/dev/null 2>&1; do \
		i=$$((i+1)); \
		if [ $$i -ge 60 ]; then echo "Vaqt tugadi: $(HEALTH_URL) javob bermadi. Loglar: make logs"; exit 1; fi; \
		sleep 2; \
	done; \
	echo "Tayyor: $(HEALTH_URL)"; \
	curl -fsS $(HEALTH_URL); echo

test: env
	$(COMPOSE) up -d --wait db
	@$(COMPOSE) exec -T db sh -c 'psql -U "$$POSTGRES_USER" -d postgres -tc "SELECT 1 FROM pg_database WHERE datname = '"'"'library_test'"'"'" | grep -q 1 || psql -U "$$POSTGRES_USER" -d postgres -c "CREATE DATABASE library_test"'
	$(COMPOSE) --profile test run --rm --build test

seed:
	$(COMPOSE) run --rm migrate php artisan db:seed --force

logs:
	$(COMPOSE) logs -f --tail=100

# Ma'lumot saqlanadi (db_data volume o'chirilmaydi).
down:
	$(COMPOSE) down

# Bazani o'chiradi (down -v): oldin tasdiq so'raydi.
reset:
	@printf "Barcha ma'lumot (db_data volume) o'chiriladi. Davom etasizmi? [y/N] "; \
	read answer; \
	if [ "$$answer" = "y" ] || [ "$$answer" = "Y" ]; then \
		$(COMPOSE) down -v; \
	else \
		echo "Bekor qilindi"; \
	fi

kind-up:
	@echo "kind-up Kubernetes bosqichida (PR-07) qo'shiladi"
	@exit 1
