# Secure Desa - Cloud Security Baseline
Tanggal penyusunan: 2026-11-14
Status: baseline perencanaan/asesmen; bukan bukti bahwa workload telah di-deploy ke cloud.

## Ruang lingkup dan status
Dokumen ini menetapkan kontrol minimum untuk deployment Secure Desa pada cloud. Kontrol berstatus "Belum diverifikasi" tidak boleh dilaporkan sebagai telah diterapkan. Lengkapi penyedia cloud, akun/proyek, region, bukti konfigurasi, dan tanggal asesmen sebelum deployment.

| Kontrol | Baseline yang diwajibkan | Status saat asesmen | Bukti yang harus dilampirkan |
|---|---|---|---|
| IAM | Role berbasis least privilege; pisahkan administrator, operator, dan workload | Belum diverifikasi - belum ada akun cloud yang dinilai | Ekspor role/policy dan matriks akses |
| MFA | MFA wajib untuk seluruh akun istimewa; utamakan phishing-resistant MFA | Belum diverifikasi | Kebijakan MFA dan daftar akun privileged (tanpa data rahasia) |
| Database | Database private; tidak memiliki public IP; akses hanya dari subnet/security group aplikasi | Belum diverifikasi | Network/security-group rules dan konfigurasi endpoint |
| Admin ports | SSH/RDP/port administrasi tidak terbuka ke 0.0.0.0/0 atau ::/0; gunakan VPN/bastion/SSM | Belum diverifikasi | Firewall/security-group rules |
| Workload identity | Gunakan managed identity/role atau service account berumur pendek; hindari static cloud keys | Belum diverifikasi | Konfigurasi workload identity dan binding |
| Secrets | Simpan di secret manager; jangan commit ke Git, image, atau log | Repo diperiksa terpisah; cloud secret manager belum diverifikasi | Secret manager policy dan hasil secret scan tanpa nilai secret |
| Audit | Aktifkan control-plane, IAM, dan data-plane audit logs; lindungi retensi dan akses log | Belum diverifikasi | Konfigurasi audit trail dan contoh event tersanitasi |
| Encryption at rest | Enkripsi disk, database, backup, dan object storage; gunakan KMS bila tersedia | Belum diverifikasi | Konfigurasi encryption/KMS |
| Encryption in transit | TLS untuk ingress dan koneksi layanan; validasi sertifikat dan versi TLS | Belum diverifikasi | TLS configuration dan hasil uji |
| Tagging | Wajibkan owner, environment, project, data-classification, dan cost-center | Belum diverifikasi | Kebijakan tag dan inventaris resource |
| Lifecycle | Tetapkan owner, expiry/review date, backup, patching, dan prosedur deprovisioning | Belum diverifikasi | SOP lifecycle dan bukti review |
| Network | Segmentasi public/private subnet; egress dibatasi sesuai kebutuhan | Belum diverifikasi | Diagram dan aturan jaringan |

## Keputusan sebelum produksi
1. Pilih penyedia cloud, region, dan klasifikasi data.
2. Terapkan kontrol IAM/MFA dan jaringan sebelum membuat workload.
3. Verifikasi database private dan secret manager.
4. Aktifkan audit logging dan enkripsi.
5. Lakukan review akses, tagging, backup, patching, dan lifecycle.
6. Simpan bukti konfigurasi dengan timestamp dan identitas commit/infrastruktur.

## Batas klaim
Lingkungan Docker Desktop lokal bukan bukti penerapan kontrol cloud. Status seluruh kontrol di atas tetap "Belum diverifikasi" sampai bukti dari akun cloud yang nyata diperiksa.
