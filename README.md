# Containerized Notes Application (Docker Midterm Project)

**Course:** Web Programming & Applications (503073) — Topic 4: Containerization (Docker)  
**Advisor:** Dr. Le Van Vang  
**Group Members:**
- Nguyen Gia Huy — `524H0158` (Backend, Database/Redis, Docker & Orchestration)
- Le Anh Tuan — `524H0074` (Frontend, Health Monitor & UI)

## Overview

A four-container full-stack Notes application built to evaluate Docker image optimization (single-stage, layered, and multi-stage builds), Docker Compose orchestration (health checks, dependency startup ordering, named volume persistence), Redis cache-aside caching, and automated crash recovery.

### Architecture & Services

| Service | Container (Local) | Image / Build | Local Port | Role |
| :--- | :--- | :--- | :---: | :--- |
| `frontend` | `webapp_frontend` | `Frontend/Dockerfile.multi` (`node:26` → `nginx:1.31.8-alpine`) | `3000:80` | Serves React 18 (Vite) SPA and reverse-proxies `/api/` to backend with 5s DNS re-resolution |
| `backend` | `webapp_backend` | `Backend/Dockerfile.multi` (`php:8.5` → `php:8.5-cli`) | `8000:8000` | Laravel REST API (Sanctum auth, Notes CRUD, Redis cache-aside, `/api/health`) |
| `db` | `webapp_db` | `mariadb:11` | `3306:3306` | Relational database backed by named volume `webapp_db_data` |
| `redis` | `webapp_redis` | `redis:7-alpine` | Internal only | In-memory cache store (`CACHE_STORE=redis`, 60s TTL on `GET /api/notes`) |

---

## Repository Structure

```text
.
├── Backend/                  # Laravel API + Dockerfile, Dockerfile.layered, Dockerfile.multi
├── Frontend/                 # React (Vite) SPA + nginx.conf.template + 3 Dockerfiles
├── Database/                 # Sample init.sql (migrations & seeding run via Laravel Artisan)
├── docs/API-Collections/     # Bruno API collection for all endpoints
├── .woodpecker/              # CI/CD multi-arch build & webhook deployment pipeline
├── compose.yaml              # Core stack (healthchecks, depends_on, restart policies, volume)
├── compose.override.yaml     # Local dev overrides (ports 3000/8000/3306 + auto db:seed)
├── compose.stage.yaml        # Staging Traefik + Authentik override
├── compose.prod.yaml         # Production Traefik TLS override
└── .env.example              # Environment variable template
```

---

## Quick Start (Local Setup)

### Prerequisites
- Docker Engine (with BuildKit) and Docker Compose v2 (`docker compose version`)

### 1. Clone and Configure Environment
```bash
git clone <repository-url>
cd <repository-folder>
cp .env.example .env
```
> `.env.example` already includes a demo `APP_KEY` and local database credentials so the stack boots immediately. To generate a fresh Laravel key after building, run:
> ```bash
> docker compose run --rm backend php artisan key:generate --show
> ```

### 2. Build and Start the Stack
```bash
docker compose up -d --build
```
`compose.override.yaml` is loaded automatically by Docker Compose for local development. It publishes host ports, runs database migrations (`php artisan migrate --force`), and seeds the demo account and sample notes (`php artisan db:seed --force`).

### 3. Verify Running Services
```bash
docker compose ps
curl http://localhost:8000/api/health
```
All four containers (`webapp_db`, `webapp_redis`, `webapp_backend`, `webapp_frontend`) should report `healthy`, and `/api/health` should return HTTP `200` with `db: "ok"` and `redis: "ok"`.

### 4. Access the Application & Test Credentials
- **Frontend UI:** `http://localhost:3000`
- **System Status & Outage Monitor:** `http://localhost:3000/#status`
- **Backend API Base:** `http://localhost:8000/api`
- **Seeded Demo Account** (created automatically by `DatabaseSeeder`):
  - **Email:** `test@demo.com`
  - **Password:** `test@123`

The demo account comes pre-populated with 3 notes (*Welcome to Notes App*, *Redis Cache Test*, and *Volume Persistence Check*). You can also register a new account from the login screen.

### 5. Stop or Reset the Stack
```bash
# Stop and remove containers (preserves database data in webapp_db_data)
docker compose down

# Stop and wipe the database volume completely
docker compose down -v
```

---

## API Endpoints Overview

All protected routes require `Authorization: Bearer <token>`. A full Bruno collection is available in `docs/API-Collections/`.

| Method | Endpoint | Auth | Notes |
| :--- | :--- | :---: | :--- |
| `GET` | `/api/health` | No | Checks MariaDB (`getPdo()`) & Redis (`ping()`), returns `200` or `503` + `container` & `uptime_s` |
| `POST` | `/api/register` | No | Creates user and returns Sanctum bearer token (`201`) |
| `POST` | `/api/login` | No | Authenticates user and returns Sanctum bearer token (`200`) |
| `POST` | `/api/logout` | Yes | Revokes current access token (`204`) |
| `GET` | `/api/user` | Yes | Returns authenticated user profile (`200`) |
| `GET` | `/api/notes` | Yes | Lists user's notes; uses Redis cache-aside (`X-Cache: MISS` / `HIT`, 60s TTL) |
| `POST` | `/api/notes` | Yes | Creates note and invalidates user's cache (`201`) |
| `GET` | `/api/notes/{id}` | Yes | Returns single note owned by authenticated user (`200`) |
| `PUT` | `/api/notes/{id}` | Yes | Updates note and invalidates user's cache (`200`) |
| `DELETE` | `/api/notes/{id}` | Yes | Deletes note and invalidates user's cache (`204`) |

---

## Reproducing the Experiments

### Experiment 1: Stack Start-up Time
```bash
docker compose down
time docker compose up -d --wait
```

### Experiment 2: Image Size & Build Time (`single` vs. `layered` vs. `multi`)
```bash
# Cold builds (--no-cache)
time docker build --no-cache -f Backend/Dockerfile         -t backend:single   ./Backend
time docker build --no-cache -f Backend/Dockerfile.layered -t backend:layered  ./Backend
time docker build --no-cache -f Backend/Dockerfile.multi   -t backend:multi    ./Backend

time docker build --no-cache -f Frontend/Dockerfile         -t frontend:single  ./Frontend
time docker build --no-cache -f Frontend/Dockerfile.layered -t frontend:layered ./Frontend
time docker build --no-cache -f Frontend/Dockerfile.multi   -t frontend:multi   ./Frontend

# Inspect image sizes and layer breakdowns
docker image ls backend frontend
docker history frontend:single
docker history frontend:multi
```
For cached rebuild timing, edit one comment line in `Backend/routes/api.php` or `Frontend/src/api/client.js` and run the same `docker build` command without `--no-cache`.

### Experiment 3: Crash Recovery & Data Persistence
Open `http://localhost:3000/#status` in the browser, then kill any service abruptly:
```bash
docker compose kill backend   # or db, redis, frontend
docker compose ps
docker compose logs --tail=30 backend
```
Observe the reboot banner (`ATTENTION: SERVER's REBOOTING, please wait shortly.`), the `Outage timeline`, automatic recovery via `restart: unless-stopped`, and verify existing notes remain intact after killing `db`.