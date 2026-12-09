# Deploying Hotel Miranda

It runs on the shared VPS as its own stack in `/opt/miranda`: the app (PHP 8.4 on FrankenPHP, port 8080 inside the
container only) and its MariaDB, on a private network. The server's proxy (nicro-app-api's `deploy/proxy`, in
`/opt/proxy`) reaches the app through the `edge_miranda` network and serves it with HTTPS on its hostname. Nothing
here publishes a port.

```
/opt/miranda/
├── .env           the settings and secrets (from deploy/.env.example), never in git
├── compose.yaml   the server's copy of deploy/compose.yaml: what actually runs
├── deploy.sh      the server's copy of deploy/server-deploy.sh
└── source/        a clone of this repository, at the deployed commit
```

## Every change deploys itself

`.github/workflows/deploy.yml` runs on every push and pull request: it installs everything, checks the dependencies
for known vulnerabilities (`composer audit`, `npm audit`), builds the assets and runs the tests against MariaDB. A push
to `main` that passes is then deployed:

1. The workflow connects as `deploy` with a key that can only run `/opt/miranda/deploy.sh` (its line in
   `~deploy/.ssh/authorized_keys` starts with `restrict,command="/opt/miranda/deploy.sh"`), and sends the commit id.
2. The script checks the commit is on `main`, checks it out, builds `miranda-app:<commit>`, and restarts the app with
   `/opt/miranda/compose.yaml`. The app's start runs the migrations and rebuilds Laravel's caches.
3. The workflow checks `/up` answers.

A failed build changes nothing: the running container stays. Repository secrets: `SSH_HOST`, `SSH_KNOWN_HOSTS` (the
server's host key, from `ssh-keyscan -t ed25519 <host>` checked against a known fingerprint) and `SSH_KEY` (the
private half of the restricted key). The optional repository variable `APP_URL` tells the final check where the site
is once it has a domain.

By hand, on the server: `/opt/miranda/deploy.sh` (newest `main`) or `/opt/miranda/deploy.sh <commit>`.

### What a push can't change

The server runs its own `compose.yaml` and `deploy.sh`, so a commit changes the app, not how it runs on the machine
(which volumes, networks or ports). When `deploy/compose.yaml` or `deploy/server-deploy.sh` change, the deploy log says
so; copy them over by hand:

```bash
cp /opt/miranda/source/deploy/compose.yaml /opt/miranda/compose.yaml
cp /opt/miranda/source/deploy/server-deploy.sh /opt/miranda/deploy.sh
cd /opt/miranda && docker compose --env-file .env -f compose.yaml up -d
```

## Rolling back

The last three builds stay as `miranda-app:<commit>`. To go back to one:

```bash
docker image ls miranda-app
docker tag miranda-app:<commit> miranda-app:latest
cd /opt/miranda && docker compose --env-file .env -f compose.yaml up -d
```

A migration that already ran stays applied; undo it with `docker compose -p miranda exec app php artisan migrate:rollback`
first if the older code can't work with it.

## First time on a new server

```bash
docker network create edge_miranda            # skip if the proxy's setup already made it
git clone https://github.com/JulianKings/hotel-miranda-laravel.git /opt/miranda/source
cp /opt/miranda/source/deploy/.env.example /opt/miranda/.env
cp /opt/miranda/source/deploy/compose.yaml /opt/miranda/compose.yaml
install -m 755 /opt/miranda/source/deploy/server-deploy.sh /opt/miranda/deploy.sh
docker build -t miranda-app:latest /opt/miranda/source
docker run --rm --entrypoint php miranda-app:latest artisan key:generate --show   # → APP_KEY
openssl rand -hex 24                                                              # → DB_PASSWORD
chmod 600 /opt/miranda/.env && nano /opt/miranda/.env   # APP_KEY, DB_PASSWORD, APP_URL, UNSPLASH_API_KEY
cd /opt/miranda && docker compose --env-file .env -f compose.yaml up -d
```

Then the deploy key: `ssh-keygen -t ed25519 -N "" -f miranda-deploy`, add
`restrict,command="/opt/miranda/deploy.sh" <contents of miranda-deploy.pub>` to `~deploy/.ssh/authorized_keys`, store
the private half as the `SSH_KEY` secret and delete it locally.

On its first start the app creates the tables and seeds the demo data: 50 rooms with bookings, amenities, and three
demo customers to sign in with, `test@test.com`, `julian@example.com` and `woah@test.com`, all with the password
`test1234`. Anyone can use them, so they hold nothing real. Later starts only run new migrations. Keep `APP_KEY` and
`DB_PASSWORD` somewhere safe outside the server: changing `APP_KEY` logs everyone out and makes encrypted values
unreadable.

After changing only `/opt/miranda/.env`: `cd /opt/miranda && docker compose --env-file .env -f compose.yaml up -d`.
Logs: `docker compose -p miranda logs -f app`. A shell: `docker compose -p miranda exec app sh`.

## Starting over with fresh demo data

This deletes every booking, user and contact:

```bash
cd /opt/miranda && docker compose -p miranda down -v && docker compose --env-file .env -f compose.yaml up -d
```

## Backups

The database lives in the `miranda_database` volume; payment records (no card data, only the last four digits) in
`miranda_storage`. A dump:

```bash
docker compose -p miranda exec -T db sh -c 'mariadb-dump -umiranda -p"$MARIADB_PASSWORD" miranda' > miranda-$(date +%F).sql
```

## Moving to a real domain

Point the domain's `A` record at the server and change the hostname in the proxy's Caddyfile (its README explains
both), set `APP_URL=https://<domain>` in `/opt/miranda/.env` and apply it with `up -d`, and set the repository variable
`APP_URL` to the same address for the workflow's final check.
