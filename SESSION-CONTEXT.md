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

## 8. Status database & data lama

- Skema: 4 migration (`users`, `cache`, `jobs`, `secure_desa`).
- Sumber data lama: `secure_desa_backup.sql` di root project (UTF-16LE, git-ignored). Isi: 3 users (admin/operator/warga), 1 warga, 3 uploads, 306 audit_logs, 3 migrations.
- File import yang dipakai: `ss/import-legacy.sql` (UTF-8, data-only, kolom eksplisit, git-ignored karena berisi PII). **Jangan import dump mentah**: urutan kolom `users` dump berbeda dari skema sekarang, dan dump tidak punya foreign key.
- Sudah dites di DB lokal Docker: 3 users / 1 warga / 3 uploads / 306 audit_logs, tanpa orphan, `/login` 200.
- Di VPS: **belum diimpor** per 2026-11-30.
- File fisik upload (2× ktp.png 1,3 MB + 1× jpg 541 KB) **tidak ditemukan** di mesin ini → tombol download akan 404 sampai file disalin ke `storage/app/private/warga/2/` di volume `secure-desa-storage`.
- `/home/masapis/Downloads/securedesa` adalah clone repo lama (commit `8ab0134`) tanpa DB/upload; tidak ada yang bisa diambil dari sana.

## 9. Import data lama ke VPS

Import akan **menghapus** semua user/data yang ada sekarang, termasuk admin bootstrap.

```bash
# dari mesin lokal
scp -P 20143 ss/import-legacy.sql root@103.119.237.122:~/

# di VPS
cd ~/secure-desa
docker compose exec -T db sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" secure_desa' < ~/import-legacy.sql
docker compose exec -T db sh -c 'exec mysql -uroot -p"$MYSQL_ROOT_PASSWORD" secure_desa -e "SELECT COUNT(*) FROM users; SELECT COUNT(*) FROM warga; SELECT COUNT(*) FROM uploads; SELECT COUNT(*) FROM audit_logs;"'

# reset password admin (password lama tidak diketahui)
docker compose exec app php artisan tinker --execute='$u=App\Models\User::where("username","admin")->firstOrFail(); $u->password="GANTI_INI"; $u->save(); echo "ok\n";'
```

Verifikasi terakhir: login di https://securedesa.my.id/login dengan user `admin`.

## 10. Yang belum selesai

- [ ] Import data lama ke VPS (bagian 9).
- [ ] Salin file upload lama (lihat bagian 8) atau hapus 3 baris `uploads` bila file memang hilang.
- [ ] Ganti password admin (password lama terekspos di chat; password baru juga jangan ditulis di repo).
- [ ] Commit perubahan yang masih di working tree: `SESSION-CONTEXT.md`, `README.md`, `.gitignore`, fix ufw di `deploy/vps-deploy.sh`.
- [ ] Opsional: batasi log Docker (`/etc/docker/daemon.json`, `max-size 10m`, `max-file 3`).
- [ ] Opsional: hapus port forwarding `30015 → 8080` di panel provider (sudah tidak dipakai).
- [ ] Opsional: backup MySQL berkala (`mysqldump` harian + simpan di luar VPS).

## 11. Development lokal

- `.env` lokal memakai `DB_CONNECTION=sqlite` dan compose lokal `127.0.0.1:8080`.
- `bash deploy/vps-deploy.sh` juga aman dijalankan lokal (idempotent), tapi mengubah `APP_URL` di `.env` lokal.
- Test: `php artisan test`. Build aset: `npm run build`.
