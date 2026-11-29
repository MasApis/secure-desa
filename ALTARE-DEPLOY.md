# Deploying Secure Desa on Altare

The GitHub App Hosting runtimes do not include PHP. This repository publishes a
single Apache/PHP image to GitHub Container Registry (GHCR), which Altare can
run as a Docker App.

## Publish the image

Push a commit to `main` or run **Publish Secure Desa container** from the
repository's Actions tab. The workflow publishes:

- `ghcr.io/vincere04/secure-desa:latest`
- A short-SHA tag for the same commit

The package is private by default. In Altare, enable **Private registry** and
provide the GitHub username and a GitHub token with `read:packages`, or make
the GHCR package public in GitHub package settings.

## Create the Altare app

1. In Altare, choose **Apps → New app → Docker image**.
2. Enter `ghcr.io/vincere04/secure-desa:latest`, check the image, and set its
   web port to `80`.
3. Set the data folder to `/var/www/html/storage/app/private` so uploaded
   private documents survive image updates.
4. Create an Altare managed MySQL database and download its CA certificate.
5. Add the database's CA certificate as the multiline `MYSQL_CA_CERT` app
   variable. The container writes it to a temporary file and enables TLS for
   PDO MySQL.
6. Add the app variables below, then create the Docker app.
7. Connect the MySQL database to the app. This supplies `MYSQL_HOST`,
   `MYSQL_PORT`, `MYSQL_DATABASE`, `MYSQL_USER`, and `MYSQL_PASSWORD` and
   restarts the container so it can migrate the database and create the
   initial administrator.

Required app variables:

| Variable | Value |
| --- | --- |
| `APP_KEY` | A fresh Laravel key in `base64:` format |
| `APP_URL` | The HTTPS URL Altare assigns to the app |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `DB_CONNECTION` | `mysql` |
| `SESSION_DRIVER` | `file` |
| `CACHE_STORE` | `file` |
| `LOG_CHANNEL` | `stderr` |
| `SESSION_SECURE_COOKIE` | `true` |

For the first deployment only, also set `BOOTSTRAP_ADMIN=true`,
`BOOTSTRAP_ADMIN_USERNAME`, `BOOTSTRAP_ADMIN_EMAIL`, and
`BOOTSTRAP_ADMIN_PASSWORD`. The startup script runs database migrations and
creates an administrator only if one does not already exist. It removes these
bootstrap variables from the web-server process after seeding. Remove the
bootstrap variables from the Altare app settings after the first successful
start.

Generate a key locally in PowerShell; enter the result directly into Altare
and do not commit or share it:

```powershell
$bytes = New-Object byte[] 32
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($bytes)
"base64:" + [Convert]::ToBase64String($bytes)
$rng.Dispose()
```

The image listens on port `80` and serves Laravel's `public` directory. Before
MySQL is connected, it starts Apache and logs that setup is incomplete; after
the database variables and CA certificate are available, it runs pending
migrations and creates the initial administrator. Uploaded private documents
are stored in Altare's persistent data folder.
