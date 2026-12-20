SHELL := /bin/sh
COMPOSE ?= docker compose
HEALTH_URL ?= http://localhost:8080/health
KIND_CLUSTER ?= flux
KIND_HEALTH_URL ?= http://localhost:8080/health
# kind'ni konteynerdan ishlatganda: KIND_EXPORT_FLAGS=--internal
KIND_EXPORT_FLAGS ?=

.PHONY: help up env test seed logs down reset kind-up kind-down ms-kind-up ms-kind-down frontend-up frontend-down frontend-test

help:
	@echo "Buyruqlar: up, env, test, seed, logs, down, reset, kind-up, kind-down, ms-kind-up, ms-kind-down, frontend-up, frontend-down, frontend-test"

# .env bo'lmasa .env.example dan yasaydi va sirlarni openssl rand bilan to'ldiradi; mavjud .env ga tegmaydi.
env:
	@if [ -f .env ]; then \
		echo ".env mavjud, o'zgartirilmadi"; \
	else \
		cp .env.example .env; \
		sed -i.bak "s|^APP_KEY=.*|APP_KEY=base64:$$(openssl rand -base64 32)|" .env; \
		sed -i.bak "s|^DB_PASSWORD=.*|DB_PASSWORD=$$(openssl rand -hex 16)|" .env; \
		sed -i.bak "s|^API_TOKEN=.*|API_TOKEN=$$(openssl rand -hex 24)|" .env; \
		sed -i.bak "s|^REDIS_PASSWORD=.*|REDIS_PASSWORD=$$(openssl rand -hex 16)|" .env; \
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

# kind klasterini yaratadi, image'ni yuklaydi, tasodifiy sirlar bilan Secret yaratadi va deploy qiladi.
kind-up:
	@kind get clusters 2>/dev/null | grep -qx "$(KIND_CLUSTER)" || kind create cluster --name $(KIND_CLUSTER) --config k8s/kind-config.yaml
	kind export kubeconfig --name $(KIND_CLUSTER) $(KIND_EXPORT_FLAGS)
	docker build --target production -t flux-library:local .
	kind load docker-image flux-library:local --name $(KIND_CLUSTER)
	kubectl apply -f k8s/base/namespace.yaml
	@kubectl -n library get secret library-secrets >/dev/null 2>&1 || kubectl -n library create secret generic library-secrets \
		--from-literal=DB_USERNAME=library \
		--from-literal=DB_PASSWORD="$$(openssl rand -hex 16)" \
		--from-literal=APP_KEY="base64:$$(openssl rand -base64 32)" \
		--from-literal=API_TOKEN="$$(openssl rand -hex 24)"
	kubectl apply -k k8s/overlays/local
	kubectl -n library wait --for=condition=complete job/library-migrate --timeout=180s
	kubectl -n library rollout status deployment/library-app --timeout=180s
	@i=0; \
	until curl -fsS $(KIND_HEALTH_URL) >/dev/null 2>&1; do \
		i=$$((i+1)); \
		if [ $$i -ge 30 ]; then echo "Vaqt tugadi: $(KIND_HEALTH_URL) javob bermadi"; exit 1; fi; \
		sleep 2; \
	done; \
	echo "Tayyor: $(KIND_HEALTH_URL)"; \
	curl -fsS $(KIND_HEALTH_URL); echo

kind-down:
	kind delete cluster --name $(KIND_CLUSTER)

# Mikroservislar kind'da (namespace library-ms): books, members va loans image'larini quradi, sirlar yaratadi, deploy va smoke test.
ms-kind-up:
	@kind get clusters 2>/dev/null | grep -qx "$(KIND_CLUSTER)" || kind create cluster --name $(KIND_CLUSTER) --config k8s/kind-config.yaml
	kind export kubeconfig --name $(KIND_CLUSTER) $(KIND_EXPORT_FLAGS)
	docker build --target production -t flux-books:local services/books
	docker build --target production -t flux-members:local services/members
	docker build --target production -t flux-loans:local services/loans
	kind load docker-image flux-books:local flux-members:local flux-loans:local --name $(KIND_CLUSTER)
	kubectl apply -f k8s/ms/base/namespace.yaml
	@kubectl -n library-ms get secret library-secrets >/dev/null 2>&1 || kubectl -n library-ms create secret generic library-secrets \
		--from-literal=DB_USERNAME=library \
		--from-literal=DB_PASSWORD="$$(openssl rand -hex 16)" \
		--from-literal=APP_KEY="base64:$$(openssl rand -base64 32)" \
		--from-literal=API_TOKEN="$$(openssl rand -hex 24)" \
		--from-literal=REDIS_PASSWORD="$$(openssl rand -hex 16)"
	kubectl apply -k k8s/ms/overlays/local
	kubectl -n library-ms wait --for=condition=complete job/books-migrate job/members-migrate job/loans-migrate --timeout=180s
	kubectl -n library-ms rollout status deployment/redis deployment/books deployment/members deployment/loans deployment/gateway --timeout=180s
	PORT=18082 scripts/smoke-ms.sh
	PORT=18083 scripts/redis-ms.sh

ms-kind-down:
	kubectl delete namespace library-ms --ignore-not-found

# React veb-interfeysi (docker-compose.frontend.yml): http://localhost:3000. Backend manzili: API_UPSTREAM
# (standart http://host.docker.internal:8080; mikroservislar uchun http://host.docker.internal:18090).
frontend-up:
	$(COMPOSE) -f docker-compose.frontend.yml up -d --build
	@echo "Frontend: http://localhost:$${FRONTEND_PORT:-3000}"

frontend-down:
	$(COMPOSE) -f docker-compose.frontend.yml down

# Tur tekshiruvi, build, ESLint va Vitest Docker ichida (Node o'rnatish shart emas).
frontend-test:
	docker build --target test --tag flux-frontend:test frontend
