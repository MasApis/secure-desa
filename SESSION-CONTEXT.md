# Secure Desa — Session Context

Catatan handoff untuk agent/sesi berikutnya. Terakhir diperbarui: **2026-11-30**.

> Rahasia **tidak** ditulis di sini. Semua kredensial ada di `.env` (lokal) dan `.env` di VPS.

## 1. Ringkasan

Aplikasi Laravel 12 (PHP 8.2) untuk data desa: login multi-role (administrator/operator/warga), CRUD warga, upload dokumen privat, audit log.

Sudah berjalan produksi di:

- **URL:** https://securedesa.my.id (www dialihkan 301 ke apex)
- **Health check:** `/up`
- **Login:** `/login`

## 2. Infrastruktur

| Item | Nilai |
|---|---|
| Provider | vpsmurah.co.id (panel `https://my.vpsmurah.co.id`) |
| IP publik | `103.119.237.122` (IP bersama/NAT) |
| SSH | **port 20143** (bukan 22) |
| OS | Ubuntu 24.04 LTS |
| Spek | 1 vCPU, 1 GB RAM, 20 GB NVMe |
| Direktori | `~/secure-desa` |
| Domain | `securedesa.my.id` + `www` (CNAME) |
| DNS | Dikelola provider (ns1/ns2.vpsmurah.co.id), A `@` → IP VPS |
| Web | 80/443 diteruskan provider ke VPS; **TLS diterminasi di VPS oleh Caddy** |

Catatan panel provider:

- Port yang tidak tersedia: 25, 465, 587, 110, 143, 993, 995, 53, 21, 2082–2096, dan **80/443 lewat IP** (harus lewat domain).
- Port forwarding manual: `20143 → 22` (SSH) dan `30015 → 8080` (sisa deploy awal, tidak dipakai lagi).
- Domain memakai fitur "Domain & Website (80/443)"; SSL dipasang di VPS.

Service Docker Compose:

| Service | Image | Port host |
|---|---|---|
| `nginx` | build `docker/nginx/Dockerfile` | `${BIND_ADDR}:${HTTP_PORT:-8080}:80` |
| `app` | build `docker/php/Dockerfile` | internal 9000 |
| `db` | `mysql:8.4` | internal 3306 |
| `caddy` | `caddy:2-alpine` (profile `https`) | `80`, `443` |

## 3. Perubahan repo pada sesi ini

| File | Perubahan |
|---|---|
| `docker-compose.yml` | Port host jadi `${HTTP_PORT:-8080}`, tambah service `caddy` (profil `https`), `SESSION_SECURE_COOKIE`, `APP_URL` dari env, volume `caddy_data`/`caddy_config`, `cpus` db 1.0 (VPS 1 core) |
| `docker/caddy/Caddyfile` | Reverse proxy ke `nginx:80`; `www` → redirect permanent ke apex |
| `bootstrap/app.php` | `$middleware->trustProxies(at: '*')` agar Laravel tahu request HTTPS dari Caddy |
| `deploy/vps-deploy.sh` | Script deploy VPS: install Docker, swap 2 GB jika RAM < 2 GB, generate `.env`, build & start, migrasi, seed admin, ufw, verifikasi `/up` |
| `.gitignore` | tambah `/ss` (screenshot, belum di-commit) |

Kode **dibake ke dalam image saat build**. Setiap perubahan kode PHP butuh `--build`, bukan sekadar restart.

## 4. Deploy / update

Pertama kali (di VPS):

```bash
git clone <repo> secure-desa && cd secure-desa
bash deploy/vps-deploy.sh
```

Update setelah `git pull`:

```bash
docker compose --profile https up -d --build
```

- `--profile https` wajib agar Caddy ikut jalan (aktif otomatis di script jika `APP_DOMAIN` ada).
- Caddy saja (perubahan Caddyfile): `docker compose --profile https restart caddy`.
- Log: `docker compose logs --tail=100 caddy` / `app`.

## 5. Key `.env` di VPS

```
APP_NAME, APP_ENV=production, APP_DEBUG=false, APP_KEY
APP_URL=https://securedesa.my.id
APP_DOMAIN=securedesa.my.id
BIND_ADDR=0.0.0.0
HTTP_PORT=8080
DB_CONNECTION=mysql, DB_PASSWORD, MYSQL_ROOT_PASSWORD
SESSION_SECURE_COOKIE=true
BOOTSTRAP_ADMIN_USERNAME, BOOTSTRAP_ADMIN_EMAIL, BOOTSTRAP_ADMIN_PASSWORD
```

`BOOTSTRAP_ADMIN_*` dipakai `Database\Seeders\ProductionAdminSeeder`; hanya membuat admin kalau belum ada administrator. Aman dijalankan berulang.

## 6. Verifikasi

```bash
curl -I https://securedesa.my.id/        # 302 -> https://securedesa.my.id/login
curl -I https://securedesa.my.id/login   # 200
curl -I https://www.securedesa.my.id/    # 301 -> apex
```

Sertifikat Let's Encrypt disimpan di volume `secure-desa-caddy-data`, diperpanjang otomatis.

## 7. Jebakan yang sudah ditemui

1. **1 CPU** → `cpus: 1.5` ditolak Docker. Sudah diperbaiki jadi `1.0`.
2. **RAM 1 GB** → build ekstensi PHP OOM. Script membuat swap 2 GB otomatis.
3. **Domain baru** → propagasi DNS 0–24 jam; resolver ISP bisa NXDOMAIN. Cek dengan `dig @1.1.1.1`. Jangan simpulkan server rusak.
4. **Redirect loop** (`ERR_TOO_MANY_REDIRECTS`) → `trustProxies` belum ada di image. Perbaikan butuh rebuild `app`.
5. **`www` TLS error** → Caddy belum punya sertifikat untuk www. Sudah ditambah blok `www`.
6. **Cookie login hilang** → `SESSION_SECURE_COOKIE=true` berarti cookie hanya dikirim via HTTPS. Jangan login lewat `http://IP:8080`.

## 8. Status database

- Skema: 4 migration (`users`, `cache`, `jobs`, `secure_desa`).
- Isi saat ini: **kosong**, hanya 1 user administrator (dibuat bootstrap).
- `/home/masapis/Downloads/securedesa` adalah **clone repo lama** (commit `8ab0134`) — tidak berisi database, dump, atau file upload. Tidak ada data lama yang bisa diimpor dari sana.
- Upload dokumen tersimpan di disk `local` → `storage/app/private`, di volume `secure-desa-storage`. Dump DB saja tidak cukup jika tabel `uploads` berisi data; file fisik harus disalin juga.

## 9. Yang belum selesai

- [ ] Ganti password admin (pernah terekspos di chat sesi ini).
- [ ] Commit perubahan yang masih di working tree: `.gitignore` dan fix ufw di `deploy/vps-deploy.sh` (deteksi port SSH dari `$SSH_CONNECTION`, buka 80/443).
- [ ] Opsional: batasi log Docker (`/etc/docker/daemon.json`, `max-size 10m`, `max-file 3`).
- [ ] Opsional: hapus port forwarding `30015 → 8080` di panel provider (sudah tidak dipakai).
- [ ] Opsional: backup MySQL berkala (`mysqldump` harian + simpan di luar VPS).

## 10. Development lokal

- `.env` lokal memakai `DB_CONNECTION=sqlite` dan compose lokal `127.0.0.1:8080`.
- `bash deploy/vps-deploy.sh` juga aman dijalankan lokal (idempotent), tapi mengubah `APP_URL` di `.env` lokal.
- Test: `php artisan test`. Build aset: `npm run build`.
