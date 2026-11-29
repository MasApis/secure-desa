#requires -Version 5.1
<#
.SYNOPSIS
  Secure Desa - Phase 3 evidence collector and security verification (fixed command invocation).
.DESCRIPTION
  Read-only/non-destructive verification. Creates evidence under evidence\phase-3\final-run.
  Does NOT change Docker/Kubernetes configuration, database, Git history, or remote repository.
  Some checks are marked MANUAL because a local script cannot truthfully prove hosted CI or
  NetworkPolicy enforcement without a functioning policy-enforcing CNI.
#>

[CmdletBinding()]
param(
    [string]$Namespace = "secure-desa",
    [string]$AppContainer = "app",
    [string]$DbContainer = "db",
    [string]$NginxContainer = "nginx",
    [switch]$SkipImageScans,
    [switch]$SkipSbom
)

$ErrorActionPreference = "Continue"
$Root = (Get-Location).Path
$Stamp = Get-Date -Format "yyyyMMdd-HHmmss"
$Evidence = Join-Path $Root "evidence\phase-3\final-run-$Stamp"
New-Item -ItemType Directory -Force -Path $Evidence | Out-Null
$script:Results = [System.Collections.Generic.List[object]]::new()
$script:LogPath = Join-Path $Evidence "run.log"
Start-Transcript -Path $script:LogPath -Force | Out-Null

function Add-Result {
    param([string]$Area,[string]$Check,[ValidateSet("PASS","FAIL","WARN","MANUAL","SKIP")] [string]$Status,[string]$Detail)
    $script:Results.Add([pscustomobject]@{
        Area=$Area; Check=$Check; Status=$Status; Detail=$Detail
    }) | Out-Null
    $color = switch ($Status) { "PASS" {"Green"} "FAIL" {"Red"} "WARN" {"Yellow"} "MANUAL" {"Cyan"} default {"Gray"} }
    Write-Host ("[{0}] {1} - {2}: {3}" -f $Status,$Area,$Check,$Detail) -ForegroundColor $color
}

function Find-Command {
    param([string]$Name)
    return [bool](Get-Command $Name -ErrorAction SilentlyContinue)
}

function Invoke-Captured {
    param(
        [string]$Area,[string]$Name,[string[]]$Arguments,[string]$OutputFile,
        [switch]$AllowNonZero
    )
    $outPath = Join-Path $Evidence $OutputFile
    $errPath = "$outPath.stderr.txt"
    try {
        # Name is a human-readable label (for example "docker compose ps").
        # Invoke the executable separately; PowerShell cannot invoke a multi-word
        # command name through the call operator.
        $exe = ($Name -split '\\s+')[0]
        & $exe @Arguments 1> $outPath 2> $errPath
        $code = $LASTEXITCODE
        if ($code -eq 0 -or $AllowNonZero) {
            Add-Result $Area $Name "PASS" "Exit code $code; output: $OutputFile"
        } else {
            Add-Result $Area $Name "FAIL" "Exit code $code; lihat $OutputFile dan $OutputFile.stderr.txt"
        }
        return $code
    } catch {
        Add-Result $Area $Name "FAIL" $_.Exception.Message
        return 999
    }
}

Write-Host "`n=== SECURE DESA - PHASE 3 FINAL VERIFICATION ===" -ForegroundColor Cyan
Write-Host "Project: $Root"
Write-Host "Evidence: $Evidence"

# 0. Context and tool versions
$versions = [System.Collections.Generic.List[string]]::new()
$versions.Add("Timestamp: $(Get-Date -Format o)")
$versions.Add("Project: $Root")
try { $versions.Add("Git commit: $((& git rev-parse HEAD 2>$null) -join '')") } catch { $versions.Add("Git commit: unavailable") }
foreach ($tool in @("docker","kubectl","trivy","gitleaks","semgrep","syft")) {
    if (Find-Command $tool) {
        $v = (& $tool version 2>&1 | Select-Object -First 2) -join " "
        $versions.Add("$tool : $v")
        Add-Result "Preflight" "$tool installed" "PASS" "$v"
    } else {
        $versions.Add("$tool : NOT FOUND")
        Add-Result "Preflight" "$tool installed" "WARN" "Tool tidak ditemukan; pemeriksaan terkait dilewati."
    }
}
$versions | Set-Content (Join-Path $Evidence "tool-versions-and-context.txt")

# 1. Docker / Compose baseline
if (Find-Command docker) {
    Invoke-Captured "Container" "docker compose ps" @("compose","ps","-a") "docker-compose-ps.txt" -AllowNonZero | Out-Null
    $composeOk = ((& docker compose ps --status running --services 2>$null) -join "`n")
    if ($LASTEXITCODE -eq 0) { Add-Result "Container" "Compose responds" "PASS" "docker compose ps berhasil." }
    else { Add-Result "Container" "Compose responds" "FAIL" "docker compose ps gagal." }

    foreach ($service in @($AppContainer,$DbContainer,$NginxContainer)) {
        $cid = (& docker compose ps -q $service 2>$null | Select-Object -First 1)
        if ($cid) {
            $inspect = (& docker inspect $cid 2>$null | ConvertFrom-Json | Select-Object -First 1)
            $state = $inspect.State.Status
            Add-Result "Container" "$service running" $(if($state -eq "running"){"PASS"}else{"FAIL"}) "Status=$state"
            if ($service -eq $AppContainer) {
                $idText = (& docker compose exec -T $service id 2>&1) -join " "
                $whoText = (& docker compose exec -T $service whoami 2>&1) -join " "
                "$idText`n$whoText" | Set-Content (Join-Path $Evidence "app-non-root.txt")
                if ($idText -match 'uid=(?!0\()(\d+)' -and $Matches[1] -ne "0") {
                    Add-Result "Container" "App non-root" "PASS" "$idText; whoami=$whoText"
                } else {
                    Add-Result "Container" "App non-root" "FAIL" "Tidak dapat membuktikan UID non-root: $idText"
                }
            }
            $hc = $inspect.HostConfig
            $security = [pscustomobject]@{
                Container=$service
                ReadonlyRootfs=$hc.ReadonlyRootfs
                CapDrop=($hc.CapDrop -join ",")
                SecurityOpt=($hc.SecurityOpt -join ",")
                Tmpfs=($hc.Tmpfs | ConvertTo-Json -Compress -Depth 5)
                Networks=($inspect.NetworkSettings.Networks.PSObject.Properties.Name -join ",")
            }
            $security | ConvertTo-Json -Depth 6 | Set-Content (Join-Path $Evidence "$service-hardening.json")
            if ($service -eq $AppContainer -or $service -eq $NginxContainer) {
                if ($hc.ReadonlyRootfs -eq $true -and ($hc.SecurityOpt -join " ") -match "no-new-privileges") {
                    Add-Result "Container" "$service runtime hardening" "PASS" "read_only dan no-new-privileges terdeteksi."
                } else {
                    Add-Result "Container" "$service runtime hardening" "WARN" "Periksa $service-hardening.json; tidak semua hardening terdeteksi otomatis."
                }
            }
        } else {
            Add-Result "Container" "$service exists" "FAIL" "Service container tidak ditemukan oleh docker compose."
        }
    }

    # Database should not publish a host port
    $dbCid = (& docker compose ps -q $DbContainer 2>$null | Select-Object -First 1)
    if ($dbCid) {
        $ports = (& docker inspect $dbCid --format '{{json .NetworkSettings.Ports}}' 2>$null) -join ""
        $ports | Set-Content (Join-Path $Evidence "db-port-mapping.json")
        if ($ports -notmatch '"HostPort"') { Add-Result "Container" "DB no host port" "PASS" "Tidak ada HostPort pada pemetaan port DB." }
        else { Add-Result "Container" "DB no host port" "FAIL" "DB memiliki pemetaan port host: $ports" }
    }

    # Images actually used by running compose services
    if (-not $SkipImageScans -and (Find-Command trivy)) {
        foreach ($service in @($AppContainer,$NginxContainer,$DbContainer)) {
            $cid = (& docker compose ps -q $service 2>$null | Select-Object -First 1)
            if ($cid) {
                $imageId = (& docker inspect $cid --format '{{.Image}}' 2>$null | Select-Object -First 1)
                $tag = (& docker inspect $cid --format '{{.Config.Image}}' 2>$null | Select-Object -First 1)
                if ($tag) {
                    $safe = ($service -replace '[^a-zA-Z0-9_-]','_')
                    Invoke-Captured "Image scan" "trivy image $service" @("image","--severity","HIGH,CRITICAL","--format","json","--output",(Join-Path $Evidence "trivy-image-$safe.json"),$tag) "trivy-image-$safe-console.txt" -AllowNonZero | Out-Null
                    if (-not $SkipSbom -and (Find-Command syft)) {
                        $sbomPath = Join-Path $Evidence "sbom-$safe.cdx.json"
                        Invoke-Captured "SBOM" "syft $service" @($tag,"-o","cyclonedx-json=$sbomPath") "syft-$safe-console.txt" -AllowNonZero | Out-Null
                    }
                }
            }
        }
    } elseif ($SkipImageScans) {
        Add-Result "Image scan" "Image scanning" "SKIP" "Dilewati oleh parameter."
    } else {
        Add-Result "Image scan" "Trivy" "WARN" "Trivy tidak tersedia."
    }
}

# 2. Kubernetes read-only checks
if (Find-Command kubectl) {
    $ctx = (& kubectl config current-context 2>&1) -join ""
    Add-Result "Kubernetes" "kubectl context" $(if($LASTEXITCODE -eq 0){"PASS"}else{"FAIL"}) "$ctx"
    Invoke-Captured "Kubernetes" "kubectl get nodes" @("get","nodes","-o","wide") "k8s-nodes.txt" -AllowNonZero | Out-Null
    Invoke-Captured "Kubernetes" "kubectl get workloads" @("get","deploy,svc,networkpolicy,role,rolebinding,sa","-n",$Namespace,"-o","wide") "k8s-resources.txt" -AllowNonZero | Out-Null
    $ns = (& kubectl get namespace $Namespace -o json 2>$null | ConvertFrom-Json)
    if ($ns) {
        $labels = $ns.metadata.labels
        $pss = "enforce=$($labels.'pod-security.kubernetes.io/enforce'); audit=$($labels.'pod-security.kubernetes.io/audit'); warn=$($labels.'pod-security.kubernetes.io/warn')"
        Add-Result "Kubernetes" "Pod Security labels" $(if($labels.'pod-security.kubernetes.io/enforce' -eq "restricted"){"PASS"}else{"WARN"}) $pss
    } else { Add-Result "Kubernetes" "Namespace exists" "FAIL" "Namespace $Namespace tidak ditemukan." }

    $canList = (& kubectl auth can-i list pods -n $Namespace --as="system:serviceaccount:$Namespace:secure-desa-app" 2>&1) -join ""
    $canDelete = (& kubectl auth can-i delete pods -n $Namespace --as="system:serviceaccount:$Namespace:secure-desa-app" 2>&1) -join ""
    "list pods=$canList`ndelete pods=$canDelete" | Set-Content (Join-Path $Evidence "k8s-rbac-can-i.txt")
    if ($canList -eq "yes" -and $canDelete -eq "no") { Add-Result "Kubernetes" "RBAC least privilege" "PASS" "list=$canList; delete=$canDelete" }
    else { Add-Result "Kubernetes" "RBAC least privilege" "WARN" "list=$canList; delete=$canDelete; verifikasi Role/RoleBinding." }

    $np = (& kubectl get networkpolicy -n $Namespace -o json 2>$null | ConvertFrom-Json)
    if ($np.items.Count -ge 1) { Add-Result "Kubernetes" "NetworkPolicy objects" "PASS" "$($np.items.Count) objek ditemukan; enforcement belum dibuktikan." }
    else { Add-Result "Kubernetes" "NetworkPolicy objects" "FAIL" "Tidak ada NetworkPolicy." }
    Add-Result "Kubernetes" "NetworkPolicy enforcement" "MANUAL" "Wajib uji dari pod allowed dan denied pada CNI yang menegakkan NetworkPolicy. Keberadaan objek saja bukan bukti enforcement."

    if (Find-Command trivy) {
        $manifest = Join-Path $Root "k8s\secure-desa-lab.yaml"
        if (Test-Path $manifest) {
            Invoke-Captured "IaC scan" "trivy config main manifest" @("config","--severity","HIGH,CRITICAL","--exit-code","0","--format","json","--output",(Join-Path $Evidence "trivy-config-main.json"),$manifest) "trivy-config-main-console.txt" -AllowNonZero | Out-Null
        } else { Add-Result "IaC scan" "Main manifest" "WARN" "k8s\secure-desa-lab.yaml tidak ditemukan." }
    }
} else {
    Add-Result "Kubernetes" "kubectl" "WARN" "kubectl tidak tersedia."
}

# 3. Gitleaks
if (Find-Command gitleaks) {
    $gl = Join-Path $Evidence "gitleaks-report.json"
    Invoke-Captured "Secret scan" "gitleaks" @("dir",".","--report-format","json","--report-path",$gl,"--no-banner") "gitleaks-console.txt" -AllowNonZero | Out-Null
} else { Add-Result "Secret scan" "Gitleaks" "WARN" "Gitleaks tidak tersedia." }

# 4. Semgrep - PHP source only, avoid parsing Docker/YAML/workflows
if (Find-Command semgrep) {
    $phpFiles = @(Get-ChildItem -Path (Join-Path $Root "app"),(Join-Path $Root "routes"),(Join-Path $Root "database") -Filter "*.php" -File -Recurse -ErrorAction SilentlyContinue)
    if ($phpFiles.Count -gt 0) {
        $sg = Join-Path $Evidence "semgrep-php.json"
        $paths = @($phpFiles | ForEach-Object { $_.FullName })
        Invoke-Captured "SAST" "semgrep PHP" (@("scan","--config","p/php","--json","--output",$sg) + $paths) "semgrep-php-console.txt" -AllowNonZero | Out-Null
        Add-Result "SAST" "Semgrep parser review" "MANUAL" "Periksa laporan JSON dan pastikan tidak ada parser errors; exit code saja tidak cukup."
    } else { Add-Result "SAST" "PHP source discovery" "WARN" "Tidak menemukan file PHP pada app/routes/database." }
} else { Add-Result "SAST" "Semgrep" "WARN" "Semgrep tidak tersedia." }

# 5. Cloud baseline presence
$cloudCandidates = @(
    (Join-Path $Root "cloud-security-baseline.md"),
    (Join-Path $Root "docs\cloud-security-baseline.md"),
    (Join-Path $Root "documentation\cloud-security-baseline.md")
)
$cloudDoc = $cloudCandidates | Where-Object { Test-Path $_ } | Select-Object -First 1
if ($cloudDoc) { Add-Result "Cloud baseline" "Baseline document" "PASS" "Dokumen ditemukan: $cloudDoc; isi kontrol perlu ditinjau." }
else { Add-Result "Cloud baseline" "Baseline document" "WARN" "Dokumen cloud-security-baseline.md tidak ditemukan di lokasi umum." }

# 6. Hosted CI cannot be inferred from local checks
Add-Result "CI/CD" "Hosted GitHub Actions run" "MANUAL" "Buka tab Actions di GitHub dan verifikasi workflow benar-benar PASS dengan commit terbaru."
Add-Result "CI/CD" "Hosted security gate fail/pass" "MANUAL" "Buktikan dua run hosted: satu gagal karena temuan uji, satu berhasil setelah kondisi bersih. Jangan hanya mengandalkan simulasi lokal."

# 7. Save final report
$csv = Join-Path $Evidence "phase-3-results.csv"
$json = Join-Path $Evidence "phase-3-results.json"
$md = Join-Path $Evidence "FINAL-REPORT.md"
$script:Results | Export-Csv -NoTypeInformation -Encoding UTF8 $csv
$script:Results | ConvertTo-Json -Depth 5 | Set-Content -Encoding UTF8 $json

$counts = $script:Results | Group-Object Status | ForEach-Object { "- $($_.Name): $($_.Count)" }
$lines = @(
    "# Secure Desa - Fase 3 Verification Report",
    "",
    "- Waktu: $(Get-Date -Format o)",
    "- Commit: $((& git rev-parse HEAD 2>$null) -join '')",
    "- Evidence folder: $Evidence",
    "",
    "## Ringkasan status",
    ($counts -join "`n"),
    "",
    "## Hasil pemeriksaan",
    "| Area | Pemeriksaan | Status | Detail |",
    "|---|---|---|---|"
)
foreach ($r in $script:Results) {
    $detail = ($r.Detail -replace '\|','/') -replace "`r?`n"," "
    $lines += "| $($r.Area) | $($r.Check) | **$($r.Status)** | $detail |"
}
$lines += @(
    "",
    "## Batasan penting",
    "- PASS hanya berlaku untuk pemeriksaan yang benar-benar dijalankan dan bukti yang tercatat.",
    "- NetworkPolicy enforcement dan hosted GitHub Actions wajib diverifikasi melalui pengujian nyata.",
    "- Temuan kerentanan image harus ditinjau berdasarkan paket, versi perbaikan, dan kompatibilitas.",
    "- Script ini tidak mengubah konfigurasi, database, container, volume, cluster, atau remote Git."
)
$lines | Set-Content -Encoding UTF8 $md

Write-Host "`n=== RINGKASAN ===" -ForegroundColor Cyan
$script:Results | Group-Object Status | Sort-Object Name | Format-Table Name,Count -AutoSize
Write-Host "Laporan: $md" -ForegroundColor Green
Write-Host "CSV    : $csv"
Write-Host "JSON   : $json"
Write-Host "Evidence: $Evidence"

Stop-Transcript | Out-Null
Write-Host "`nSelesai. Periksa FINAL-REPORT.md; status MANUAL/WARN/FAIL harus ditindaklanjuti." -ForegroundColor Yellow
