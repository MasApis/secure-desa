#requires -Version 5.1
<#
Secure Desa - Phase 3 Completion Orchestrator
Run from project root:
  Set-ExecutionPolicy -Scope Process Bypass
  .\SECURE-DESA-PHASE3-COMPLETION.ps1

Safety:
- Does not stop/remove Compose containers, networks, or volumes.
- Does not modify MySQL image or database volume.
- Does not install/replace the Docker Desktop Kubernetes CNI.
- Minikube NetworkPolicy test is opt-in and uses a separate profile/context.
- GitHub hosted fail/pass proof requires deliberate human-controlled pushes.
#>

[CmdletBinding()]
param(
    [switch]$SkipNetworkPolicyLab,
    [switch]$SkipGitHubInstructions
)

$ErrorActionPreference = "Continue"
$ProjectRoot = (Get-Location).Path
$Timestamp = Get-Date -Format "yyyyMMdd-HHmmss"
$EvidenceRoot = Join-Path $ProjectRoot "evidence\phase-3\completion-$Timestamp"
$null = New-Item -ItemType Directory -Force -Path $EvidenceRoot
$script:Results = [System.Collections.Generic.List[object]]::new()
$script:ManualItems = [System.Collections.Generic.List[string]]::new()

function Add-Result {
    param([string]$Area,[string]$Name,[string]$Status,[string]$Detail)
    $script:Results.Add([pscustomobject]@{
        timestamp = (Get-Date).ToString("o")
        area = $Area; check = $Name; status = $Status; detail = $Detail
    })
    $color = switch ($Status) { "PASS" {"Green"} "FAIL" {"Red"} "WARN" {"Yellow"} default {"Cyan"} }
    Write-Host "[$Status] $Area - $Name : $Detail" -ForegroundColor $color
}
function Has-Command([string]$Name) {
    return [bool](Get-Command $Name -ErrorAction SilentlyContinue)
}
function Save-Text([string]$Path,[string]$Content) {
    $parent = Split-Path $Path -Parent
    if ($parent) { $null = New-Item -ItemType Directory -Force -Path $parent }
    $Content | Out-File -FilePath $Path -Encoding utf8
}
function Invoke-Native {
    param([string]$File,[string[]]$Arguments,[string]$OutputFile,[string]$Area,[string]$Name,[switch]$AllowFindings)
    try {
        $out = & $File @Arguments 2>&1
        $code = $LASTEXITCODE
        ($out | Out-String) | Out-File -FilePath $OutputFile -Encoding utf8
        if ($code -eq 0) {
            Add-Result $Area $Name "PASS" "Exit code 0; log: $([IO.Path]::GetFileName($OutputFile))"
        } elseif ($AllowFindings) {
            Add-Result $Area $Name "WARN" "Exit code $code; periksa temuan pada $([IO.Path]::GetFileName($OutputFile))"
        } else {
            Add-Result $Area $Name "FAIL" "Exit code $code; log: $([IO.Path]::GetFileName($OutputFile))"
        }
        return $code
    } catch {
        Save-Text $OutputFile $_.Exception.Message
        Add-Result $Area $Name "FAIL" $_.Exception.Message
        return 999
    }
}
function Get-ImageFromCompose([string]$Service) {
    $value = & docker compose config --images 2>$null
    if ($LASTEXITCODE -ne 0) { return $null }
    # Prefer running container's actual image ID resolved to RepoTags where possible.
    $cid = & docker compose ps -q $Service 2>$null
    if ($cid) {
        $img = & docker inspect --format '{{.Config.Image}}' $cid 2>$null
        if ($img) { return ($img | Select-Object -First 1) }
    }
    return $null
}
function Invoke-DockerTool {
    param([string]$Image,[string[]]$ToolArgs,[string]$Log,[string]$Area,[string]$Name,[switch]$AllowFindings)
    $mount = "${ProjectRoot}:/work"
    $dockerArgs = @("run","--rm","-v",$mount,"-w","/work",$Image) + $ToolArgs
    Invoke-Native "docker" $dockerArgs $Log $Area $Name -AllowFindings:$AllowFindings | Out-Null
}
function Write-CloudBaseline {
    $doc = @'
# Secure Desa - Cloud Security Baseline
Tanggal penyusunan: __DATE__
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
'@
    $doc = $doc.Replace("__DATE__", (Get-Date -Format "yyyy-MM-dd"))
    $path = Join-Path $ProjectRoot "cloud-security-baseline.md"
    if (-not (Test-Path $path)) {
        Save-Text $path $doc
        Add-Result "Cloud baseline" "Dokumen baseline dibuat" "PASS" "cloud-security-baseline.md dibuat sebagai baseline; kontrol cloud tetap belum diverifikasi."
    } else {
        Add-Result "Cloud baseline" "Dokumen baseline sudah ada" "PASS" "File ditemukan; script tidak menimpa dokumen yang sudah ada."
    }
    Copy-Item $path (Join-Path $EvidenceRoot "cloud-security-baseline.md") -Force
}

Write-Host "`n=== SECURE DESA - PHASE 3 COMPLETION ===" -ForegroundColor Cyan
Write-Host "Project : $ProjectRoot"
Write-Host "Evidence: $EvidenceRoot"

# 0. Project context and immutable safety checks
if (-not (Test-Path (Join-Path $ProjectRoot ".git"))) {
    Add-Result "Preflight" "Git repository" "WARN" "Folder .git tidak ditemukan; jalankan dari root repository."
}
$commit = "unknown"
if (Has-Command "git") {
    $commit = (& git rev-parse HEAD 2>$null | Out-String).Trim()
    if (-not $commit) { $commit = "unknown" }
}
$branch = if (Has-Command "git") { (& git branch --show-current 2>$null | Out-String).Trim() } else { "unknown" }
Save-Text (Join-Path $EvidenceRoot "run-context.txt") @"
Timestamp: $(Get-Date -Format o)
Project: $ProjectRoot
Branch: $branch
Commit: $commit
PowerShell: $($PSVersionTable.PSVersion)
"@
Add-Result "Evidence" "Timestamp/commit context" "PASS" "Branch=$branch; commit=$commit"

# 1. Gitleaks + Semgrep. Prefer local binaries; Docker fallback.
$gitleaksLog = Join-Path $EvidenceRoot "gitleaks.json"
if (Has-Command "gitleaks") {
    Invoke-Native "gitleaks" @("detect","--source",$ProjectRoot,"--report-format","json","--report-path",$gitleaksLog,"--no-banner") (Join-Path $EvidenceRoot "gitleaks-console.txt") "Secret scan" "Gitleaks" -AllowFindings | Out-Null
} elseif (Has-Command "docker") {
    Invoke-DockerTool "zricethezav/gitleaks:latest" @("detect","--source=/work","--report-format=json","--report-path=/work/evidence/phase-3/completion-$Timestamp/gitleaks.json","--no-banner") (Join-Path $EvidenceRoot "gitleaks-console.txt") "Secret scan" "Gitleaks Docker" -AllowFindings
} else {
    Add-Result "Secret scan" "Gitleaks" "WARN" "Docker/Gitleaks tidak tersedia; tidak dijalankan."
}
$semgrepJson = Join-Path $EvidenceRoot "semgrep.json"
if (Has-Command "semgrep") {
    Invoke-Native "semgrep" @("scan","--config","auto","--error","--json","--output",$semgrepJson,(Join-Path $ProjectRoot "app")) (Join-Path $EvidenceRoot "semgrep-console.txt") "SAST" "Semgrep PHP app" -AllowFindings | Out-Null
} elseif (Has-Command "docker") {
    Invoke-DockerTool "semgrep/semgrep:latest" @("scan","--config","auto","--error","--json","--output","/work/evidence/phase-3/completion-$Timestamp/semgrep.json","/work/app") (Join-Path $EvidenceRoot "semgrep-console.txt") "SAST" "Semgrep Docker PHP app" -AllowFindings
} else {
    Add-Result "SAST" "Semgrep" "WARN" "Docker/Semgrep tidak tersedia; tidak dijalankan."
}

# 2. NetworkPolicy: separate Minikube profile, opt-in. Never touch docker-desktop context.
if (-not $SkipNetworkPolicyLab) {
    if (-not (Has-Command "minikube")) {
        Add-Result "NetworkPolicy" "Minikube lab" "MANUAL" "Minikube belum terpasang. Install Minikube terlebih dahulu; Docker Desktop cluster tidak diubah."
        $script:ManualItems.Add("Install Minikube, lalu jalankan ulang script untuk lab profile secure-desa-netpol.")
    } else {
        $consent = Read-Host "Buat/start cluster TERPISAH Minikube profile 'secure-desa-netpol' dengan Calico? Ini mengunduh image dan memakai resource tambahan. Ketik YES"
        if ($consent -ceq "YES") {
            $mkLog = Join-Path $EvidenceRoot "minikube-start.txt"
            $mkOut = & minikube start -p secure-desa-netpol --driver=docker --cni=calico --keep-context 2>&1
            $mkCode = $LASTEXITCODE
            ($mkOut | Out-String) | Out-File $mkLog -Encoding utf8
            if ($mkCode -eq 0) {
                Add-Result "NetworkPolicy" "Separate Minikube Calico cluster" "PASS" "Minikube profile started; docker-desktop context preserved."
                $ctx = "secure-desa-netpol"
                $labNs = "secure-desa-netpol"
                $manifest = Join-Path $ProjectRoot "k8s\secure-desa-lab.yaml"
                if (Test-Path $manifest) {
                    & kubectl --context $ctx create namespace $labNs --dry-run=client -o yaml | & kubectl --context $ctx apply -f -
                    & kubectl --context $ctx label namespace $labNs pod-security.kubernetes.io/enforce=restricted --overwrite
                    # Apply project's manifest into the lab namespace; namespace references in YAML are rewritten through a temp copy.
                    $raw = Get-Content $manifest -Raw
                    $raw = $raw -replace 'namespace:\s*secure-desa','namespace: secure-desa-netpol'
                    $tempManifest = Join-Path $EvidenceRoot "secure-desa-lab-minikube.yaml"
                    Save-Text $tempManifest $raw
                    & kubectl --context $ctx apply -f $tempManifest 2>&1 | Out-File (Join-Path $EvidenceRoot "minikube-apply.txt") -Encoding utf8
                    & kubectl --context $ctx -n $labNs rollout status deployment/secure-desa-web --timeout=180s 2>&1 | Out-File (Join-Path $EvidenceRoot "minikube-rollout.txt") -Encoding utf8
                    if ($LASTEXITCODE -eq 0) {
                        # Clients use curl image; pod labels deliberately distinguish allowed and denied.
                        & kubectl --context $ctx -n $labNs run np-allowed --image=curlimages/curl:8.12.1 --labels=access-secure-desa=allowed --restart=Never --command -- sleep 3600 2>&1 | Out-File (Join-Path $EvidenceRoot "np-allowed-create.txt") -Encoding utf8
                        & kubectl --context $ctx -n $labNs run np-denied --image=curlimages/curl:8.12.1 --labels=access-secure-desa=denied --restart=Never --command -- sleep 3600 2>&1 | Out-File (Join-Path $EvidenceRoot "np-denied-create.txt") -Encoding utf8
                        & kubectl --context $ctx -n $labNs wait --for=condition=Ready pod/np-allowed pod/np-denied --timeout=180s 2>&1 | Out-File (Join-Path $EvidenceRoot "np-clients-ready.txt") -Encoding utf8
                        $allowed = & kubectl --context $ctx -n $labNs exec np-allowed -- curl -sS --connect-timeout 5 http://secure-desa-web:8080 2>&1
                        $allowedCode = $LASTEXITCODE
                        ($allowed | Out-String) | Out-File (Join-Path $EvidenceRoot "networkpolicy-allowed-test.txt") -Encoding utf8
                        $denied = & kubectl --context $ctx -n $labNs exec np-denied -- curl -sS --connect-timeout 5 --max-time 8 http://secure-desa-web:8080 2>&1
                        $deniedCode = $LASTEXITCODE
                        ($denied | Out-String) | Out-File (Join-Path $EvidenceRoot "networkpolicy-denied-test.txt") -Encoding utf8
                        if ($allowedCode -eq 0 -and $deniedCode -ne 0) {
                            Add-Result "NetworkPolicy" "Allowed/denied connectivity" "PASS" "Allowed succeeded and denied failed on Calico; logs saved."
                        } else {
                            Add-Result "NetworkPolicy" "Allowed/denied connectivity" "FAIL" "Expected allowed exit=0 and denied nonzero; actual allowed=$allowedCode denied=$deniedCode. Inspect lab manifest/service."
                        }
                        & kubectl --context $ctx -n $labNs delete pod np-allowed np-denied --ignore-not-found 2>&1 | Out-File (Join-Path $EvidenceRoot "np-client-cleanup.txt") -Encoding utf8
                    } else {
                        Add-Result "NetworkPolicy" "Deployment rollout" "FAIL" "Deployment gagal siap; lihat minikube-rollout.txt."
                    }
                } else {
                    Add-Result "NetworkPolicy" "Project Kubernetes manifest" "FAIL" "k8s\secure-desa-lab.yaml tidak ditemukan."
                }
            } else {
                Add-Result "NetworkPolicy" "Minikube start" "FAIL" "Minikube gagal; lihat minikube-start.txt."
            }
        } else {
            Add-Result "NetworkPolicy" "Minikube lab" "MANUAL" "Pembuatan cluster terpisah dilewati atas pilihan pengguna."
        }
    }
} else {
    Add-Result "NetworkPolicy" "Minikube lab" "MANUAL" "Dilewati dengan -SkipNetworkPolicyLab."
}

# 3. Cloud baseline document
Write-CloudBaseline

# 4. CI/CD hosted workflow evidence: never push or mutate repo automatically.
$workflow = Join-Path $ProjectRoot ".github\workflows\phase-3-security.yml"
if (Test-Path $workflow) {
    Copy-Item $workflow (Join-Path $EvidenceRoot "phase-3-security-workflow.yml") -Force
    Add-Result "CI/CD" "Workflow file" "PASS" "Workflow ditemukan dan disalin ke evidence."
} else {
    Add-Result "CI/CD" "Workflow file" "FAIL" ".github/workflows/phase-3-security.yml tidak ditemukan."
}
if ((Has-Command "gh") -and -not $SkipGitHubInstructions) {
    $ghAuth = & gh auth status 2>&1
    ($ghAuth | Out-String) | Out-File (Join-Path $EvidenceRoot "gh-auth-status.txt") -Encoding utf8
    if ($LASTEXITCODE -eq 0) {
        $runs = & gh run list --limit 10 --json databaseId,headSha,status,conclusion,name,createdAt 2>&1
        ($runs | Out-String) | Out-File (Join-Path $EvidenceRoot "github-recent-runs.json") -Encoding utf8
        Add-Result "CI/CD" "GitHub CLI access" "PASS" "Status autentikasi dan daftar run direkam; hosted gate fail/pass tetap perlu bukti dua run."
    } else {
        Add-Result "CI/CD" "GitHub CLI access" "WARN" "gh tersedia tetapi belum terautentikasi."
    }
} else {
    Add-Result "CI/CD" "Hosted GitHub Actions" "MANUAL" "Jalankan workflow di GitHub dan simpan URL/run ID serta commit SHA."
}
$script:ManualItems.Add("Hosted security gate: buat branch uji terpisah, tambahkan fixture secret non-rahasia yang didesain untuk memicu scanner atau pola uji yang disepakati, pastikan workflow FAIL, hapus fixture, push commit bersih, lalu pastikan workflow PASS. Jangan gunakan secret sungguhan.")

# 5. MySQL vulnerability evaluation: scan current image, summarize findings, no remediation/pull.
if (Has-Command "docker") {
    $dbImage = Get-ImageFromCompose "db"
    if ($dbImage) {
        $trivyJson = Join-Path $EvidenceRoot "trivy-mysql.json"
        $trivyLog = Join-Path $EvidenceRoot "trivy-mysql-console.txt"
        $trivyArgs = @("run","--rm","-v","/var/run/docker.sock:/var/run/docker.sock","-v","${ProjectRoot}:/work","aquasec/trivy:0.76.1","image","--format","json","--output","/work/evidence/phase-3/completion-$Timestamp/trivy-mysql.json",$dbImage)
        Invoke-Native "docker" $trivyArgs $trivyLog "MySQL vulnerability" "Trivy current DB image" -AllowFindings | Out-Null
        if (Test-Path $trivyJson) {
            try {
                $j = Get-Content $trivyJson -Raw | ConvertFrom-Json
                $counts = @{CRITICAL=0;HIGH=0;MEDIUM=0;LOW=0;UNKNOWN=0}
                foreach ($r in $j.Results) {
                    foreach ($v in $r.Vulnerabilities) {
                        $sev = [string]$v.Severity
                        if ($counts.ContainsKey($sev)) { $counts[$sev]++ }
                    }
                }
                $summary = "Image: $dbImage`nCRITICAL=$($counts.CRITICAL) HIGH=$($counts.HIGH) MEDIUM=$($counts.MEDIUM) LOW=$($counts.LOW) UNKNOWN=$($counts.UNKNOWN)`n"
                Save-Text (Join-Path $EvidenceRoot "trivy-mysql-summary.txt") $summary
                if ($counts.CRITICAL -eq 0 -and $counts.HIGH -eq 0) {
                    Add-Result "MySQL vulnerability" "Critical/High findings" "PASS" $summary.Trim()
                } else {
                    Add-Result "MySQL vulnerability" "Critical/High findings" "WARN" $summary.Trim()
                }
            } catch { Add-Result "MySQL vulnerability" "Parse Trivy JSON" "WARN" $_.Exception.Message }
        }
    } else {
        Add-Result "MySQL vulnerability" "Identify DB image" "WARN" "Container db tidak ditemukan/running; tidak ada image yang dipindai."
    }
} else {
    Add-Result "MySQL vulnerability" "Trivy current DB image" "WARN" "Docker tidak tersedia."
}
$script:ManualItems.Add("Triage setiap CVE MySQL: verifikasi package, fixed version, exploitability, exposure, dan apakah package diperlukan. Jangan pull/ganti image atau mengubah volume DB sebelum rencana backup, uji restore, kompatibilitas, dan rollback disetujui.")

# 6. Existing scan evidence discovery and final reports
$existingEvidence = Join-Path $ProjectRoot "evidence\phase-3"
$found = @()
if (Test-Path $existingEvidence) {
    $found = Get-ChildItem $existingEvidence -Recurse -File -ErrorAction SilentlyContinue |
        Where-Object { $_.FullName -notlike "$EvidenceRoot*" } |
        Select-Object -ExpandProperty FullName
}
Save-Text (Join-Path $EvidenceRoot "existing-phase3-evidence-index.txt") ($found -join "`r`n")
$summary = $script:Results | Group-Object status | ForEach-Object { "{0}={1}" -f $_.Name,$_.Count }
$report = @"
# Secure Desa - Phase 3 Completion Report

- Timestamp: $(Get-Date -Format o)
- Project: $ProjectRoot
- Branch: $branch
- Commit: $commit
- Evidence folder: $EvidenceRoot

## Status summary
$($summary -join "`n")

## Detailed checks
| Area | Check | Status | Detail |
|---|---|---|---|
$(
    ($script:Results | ForEach-Object {
        $d = ([string]$_.detail).Replace('|','/').Replace("`r",' ').Replace("`n",' ')
        "| $($_.area) | $($_.check) | $($_.status) | $d |"
    }) -join "`n"
)

## Manual actions still required
$(
    if ($script:ManualItems.Count) { ($script:ManualItems | ForEach-Object { "- $_" }) -join "`n" } else { "- None recorded by this run." }
)

## Interpretation
PASS means the stated check executed and met its narrow criterion. WARN means review is required. MANUAL means proof requires a hosted/cloud or deliberate human-controlled action. A successful scanner invocation does not mean zero vulnerabilities. A cloud baseline document is not proof of cloud deployment. NetworkPolicy objects are not proof of enforcement.
"@
Save-Text (Join-Path $EvidenceRoot "FINAL-REPORT.md") $report
$script:Results | ConvertTo-Json -Depth 8 | Out-File (Join-Path $EvidenceRoot "phase-3-results.json") -Encoding utf8
$script:Results | Export-Csv (Join-Path $EvidenceRoot "phase-3-results.csv") -NoTypeInformation -Encoding UTF8

Write-Host "`n=== RINGKASAN ===" -ForegroundColor Cyan
$script:Results | Group-Object status | Sort-Object Name | Select-Object Name,Count | Format-Table -AutoSize
Write-Host "Laporan : $(Join-Path $EvidenceRoot 'FINAL-REPORT.md')"
Write-Host "JSON    : $(Join-Path $EvidenceRoot 'phase-3-results.json')"
Write-Host "CSV     : $(Join-Path $EvidenceRoot 'phase-3-results.csv')"
Write-Host "`nCatatan: script tidak mengklaim hosted CI/CD atau cloud deployment selesai tanpa bukti dari layanan terkait." -ForegroundColor Yellow
