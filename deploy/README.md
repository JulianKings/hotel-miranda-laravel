# Deploying Hotel Miranda

It runs on the shared VPS as its own stack in `/opt/miranda`: the app (PHP 8.3 on FrankenPHP, port 8080 inside the
container only) and its MariaDB, on a private network. The server's proxy (nicro-app-api's `deploy/proxy`, in
`/opt/proxy`) reaches the app through the `edge_miranda` network and serves it with HTTPS on its hostname. Nothing
here publishes a port.

```
/opt/miranda/
├── .env        the settings and secrets (from deploy/.env.example), never in git
└── source/     a clone of this repository
```

## First time

```bash
docker network create edge_miranda            # skip if the proxy's setup already made it
git clone https://github.com/JulianKings/hotel-miranda-laravel.git /opt/miranda/source
cp /opt/miranda/source/deploy/.env.example /opt/miranda/.env
docker build -t miranda-app:latest /opt/miranda/source
docker run --rm --entrypoint php miranda-app:latest artisan key:generate --show   # → APP_KEY
openssl rand -hex 24                                                              # → DB_PASSWORD
nano /opt/miranda/.env                         # APP_KEY, DB_PASSWORD, APP_URL, UNSPLASH_API_KEY
cd /opt/miranda/source && docker compose --env-file /opt/miranda/.env -f deploy/compose.yaml up -d --build
```

On its first start the app creates the tables and seeds the demo data (50 rooms with bookings, amenities, test
users). Later starts only run new migrations. Keep `APP_KEY` and `DB_PASSWORD` somewhere safe outside the server:
changing `APP_KEY` logs everyone out and makes encrypted values unreadable.

## Redeploying

```bash
cd /opt/miranda/source && git pull
docker compose --env-file /opt/miranda/.env -f deploy/compose.yaml up -d --build
```

The image builds while the old container keeps serving; the swap takes a few seconds. Every start runs
`migrate --force` and rebuilds Laravel's config, route and view caches. After changing only `/opt/miranda/.env`, the
same `up -d` command (without a pull) applies it.

Logs: `docker compose -p miranda logs -f app`. A shell: `docker compose -p miranda exec app sh`.

## Starting over with fresh demo data

This deletes every booking, user and contact:

```bash
cd /opt/miranda/source && docker compose -p miranda down -v
docker compose --env-file /opt/miranda/.env -f deploy/compose.yaml up -d
```

## Backups

The database lives in the `miranda_database` volume, uploads and CSV payments in `miranda_storage`. A dump:

```bash
docker compose -p miranda exec -T db sh -c 'mariadb-dump -umiranda -p"$MARIADB_PASSWORD" miranda' > miranda-$(date +%F).sql
```

## Moving to a real domain

Point the domain's `A` record at the server and change the hostname in the proxy's Caddyfile (its README explains
both), then set `APP_URL=https://<domain>` in `/opt/miranda/.env` and apply it with `up -d`.
