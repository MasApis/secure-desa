# Secure Desa - Phase 3 automation (safe/local-first)
# Run from the project root in PowerShell:
#   Set-ExecutionPolicy -Scope Process Bypass
#   .\secure-desa-phase3-full.ps1
#
# This script does NOT delete volumes/data, run migrations, change running containers,
# push to GitHub, or apply Kubernetes manifests to a cluster.

[CmdletBinding()]
param(
    [string]$ProjectRoot = (Get-Location).Path,
    [switch]$SkipImageScans,
    [switch]$SkipSourceScans,
    [switch]$SkipSbom,
    [switch]$SkipKubernetesChecks
)

$ErrorActionPreference = "Continue"
$ProjectRoot = (Resolve-Path $ProjectRoot).Path
Set-Location $ProjectRoot

$PhaseDir = Join-Path $ProjectRoot "evidence\phase-3"
$AutoDir = Join-Path $PhaseDir "automated"
$K8sDir = Join-Path $ProjectRoot "k8s\phase-3"
$WorkflowDir = Join-Path $ProjectRoot ".github\workflows"
New-Item -ItemType Directory -Force -Path $PhaseDir,$AutoDir,$K8sDir,$WorkflowDir | Out-Null

$script:Failures = [System.Collections.Generic.List[string]]::new()
$script:Notes = [System.Collections.Generic.List[string]]::new()

function Write-Section([string]$Text) {
    Write-Host "`n========== $Text ==========" -ForegroundColor Cyan
}
function Test-Command([string]$Name) {
    return [bool](Get-Command $Name -ErrorAction SilentlyContinue)
}
function Save-Text([string]$Path,[string]$Text) {
    $Text | Set-Content -Path $Path -Encoding UTF8
}
function Invoke-DockerCapture([string]$Label,[string[]]$DockerArgs,[string]$OutputFile) {
    Write-Host "`n[$Label]"
    try {
        $lines = & docker @DockerArgs 2>&1
        $code = $LASTEXITCODE
        $lines | Out-File -FilePath $OutputFile -Encoding utf8
        if ($code -ne 0) {
            $script:Failures.Add("$Label exit code $code")
            Write-Warning "$Label gagal (exit $code). Lihat $OutputFile"
        } else {
            Write-Host "$Label selesai." -ForegroundColor Green
        }
        return $code
    } catch {
        $_ | Out-String | Set-Content $OutputFile
        $script:Failures.Add("$Label exception: $($_.Exception.Message)")
        Write-Warning "$Label gagal. Lihat $OutputFile"
        return 1
    }
}

Write-Section "Preflight"
if (-not (Test-Command "docker")) { throw "Docker CLI tidak ditemukan." }
$dockerVersion = & docker version --format '{{.Client.Version}}' 2>&1
if ($LASTEXITCODE -ne 0) { throw "Docker daemon/CLI belum siap: $dockerVersion" }
Save-Text (Join-Path $AutoDir "docker-client-version.txt") "$dockerVersion"
Write-Host "Project: $ProjectRoot"
Write-Host "Docker CLI: $dockerVersion"

# Record repository version context without exposing environment values.
$commit = "uncommitted"
$branch = "unknown"
if (Test-Command "git") {
    $c = & git rev-parse HEAD 2>$null
    if ($LASTEXITCODE -eq 0) { $commit = ($c | Select-Object -First 1).Trim() }
    $b = & git branch --show-current 2>$null
    if ($LASTEXITCODE -eq 0) { $branch = ($b | Select-Object -First 1).Trim() }
}
$context = @"
Secure Desa Phase 3 execution context
Date: $(Get-Date -Format "yyyy-MM-dd HH:mm:ss K")
Project: $ProjectRoot
Git branch: $branch
Git commit: $commit
Docker client: $dockerVersion
"@
Save-Text (Join-Path $AutoDir "execution-context.txt") $context

Write-Section "Cloud Security Baseline document"
$baseline = @'
# Secure Desa — Cloud Security Baseline

## Scope and deployment model
This project currently uses a local Docker Compose environment. No public-cloud account,
cloud IAM tenant, or managed Kubernetes control plane has been verified by this exercise.
Accordingly, cloud controls below are classified as **implemented locally**, **documented /
simulated**, or **not yet verified**. Do not represent simulated controls as deployed cloud controls.

## Control baseline

| Control | Current evidence / status | Required production action |
|---|---|---|
| IAM least privilege | Local app uses a dedicated database application account (`secure_desa_app`). | Define cloud roles per operator/workload; remove standing administrator access. |
| MFA for privileged accounts | Not verified in a cloud identity provider. | Enforce MFA for all privileged human accounts and test recovery procedures. |
| Public database exposure | Locally, DB has no published host port and is on the internal backend network. | Keep DB in private subnets; restrict inbound rules to approved workload identities/security groups. |
| Administrative ports | Local app publishes the web endpoint on loopback (`127.0.0.1:8080`). Cloud firewall state is not applicable/not verified. | Never expose SSH/RDP/admin ports to `0.0.0.0/0`; use VPN/bastion/identity-aware access. |
| Workload identity | Compose uses a dedicated DB application user; cloud workload identity is not configured. | Use managed workload identity/service accounts; avoid static cloud access keys. |
| Secrets | Local Compose example uses environment-variable references. Local runtime configuration must remain untracked. | Store secrets in a managed secret manager; restrict read access; rotate credentials; never commit `.env`, tokens, keys, or dumps. |
| Control-plane and audit logs | Local Docker/ application logs exist; cloud control-plane audit logging is not configured or verified. | Enable provider audit logs, centralize logs, restrict deletion, and define retention/alerts. |
| Encryption in transit | Local HTTP endpoint is loopback-only; public TLS termination is not demonstrated. | Require TLS for all external traffic and TLS for service/database links where required by threat model. |
| Encryption at rest | Local Docker volume encryption depends on host/storage configuration and is not verified here. | Enable disk/database/storage encryption and manage keys separately. |
| Resource tagging / ownership | Cloud resources do not currently exist in this lab. | Tag owner, environment, application, data classification, cost center, and expiry. |
| Lifecycle | Cloud resource lifecycle is not applicable/not verified. | Define patch cadence, backup/restore tests, retention, decommissioning, and emergency access review. |

## Local controls evidenced
- Docker Compose backend network is internal and intended for app/database traffic.
- Database has no published host port in the local Compose configuration.
- Nginx binds to localhost on host port 8080.
- Container hardening and image scans are recorded separately under `evidence/phase-3/automated/`.

## Production readiness gaps
1. Provision cloud IAM roles and MFA, then attach dated evidence from the provider.
2. Configure managed secrets and remove static credentials from deployment configuration.
3. Configure and test cloud audit logging, encryption, backups, and alerting.
4. Review ingress/egress rules and prove administrative ports are not publicly reachable.
5. Record resource owner, environment, classification, and lifecycle metadata.

## Evidence discipline
Record the date, Git commit, tool version, scope, command, exit code, and report path for each test.
A scanner result is not proof of exploitability or absence of all vulnerabilities. Findings must be triaged,
remediated where appropriate, and rescanned.
'@
Save-Text (Join-Path $PhaseDir "cloud-security-baseline.md") $baseline
Write-Host "Baseline dibuat: evidence\phase-3\cloud-security-baseline.md" -ForegroundColor Green

Write-Section "Compose status (read-only inspection)"
if (Test-Path ".\docker-compose.yml") {
    Invoke-DockerCapture "Compose status" @("compose","ps","--all") (Join-Path $AutoDir "compose-status-phase3.txt") | Out-Null
} elseif (Test-Path ".\docker-compose.example.yml") {
    $script:Notes.Add("docker-compose.yml lokal tidak ditemukan; hanya docker-compose.example.yml tersedia.")
} else {
    $script:Notes.Add("Compose file tidak ditemukan.")
}

Write-Section "Trivy configuration and Kubernetes manifest scans"
if (Test-Command "trivy") {
    Invoke-DockerCapture "Trivy config project" @("run","--rm","-v","${ProjectRoot}:/src","aquasec/trivy:latest","config","--format","json","--output","/src/evidence/phase-3/automated/trivy-config-phase3.json","/src") (Join-Path $AutoDir "trivy-config-console.txt") | Out-Null
    if ((Test-Path $K8sDir) -and -not $SkipKubernetesChecks) {
        Invoke-DockerCapture "Trivy config Kubernetes" @("run","--rm","-v","${ProjectRoot}:/src","aquasec/trivy:latest","config","--format","json","--output","/src/evidence/phase-3/automated/trivy-k8s-phase3.json","/src/k8s/phase-3") (Join-Path $AutoDir "trivy-k8s-console.txt") | Out-Null
    }
} else {
    $script:Notes.Add("Trivy CLI tidak ditemukan; lewati scan config.")
}

Write-Section "Source security scans"
if (-not $SkipSourceScans) {
        # Gitleaks scans the working tree with a config that excludes generated/dependency files.
    $GitleaksConfig = @'
[extend]
useDefault = true

[allowlist]
paths = [
  '''vendor/''',
  '''node_modules/''',
  '''evidence/''',
  '''.*\.sql$''',
  '''.*\.sql\.gz$'''
]
'@

    $GitleaksConfigPath = Join-Path $AutoDir "gitleaks.toml"
    [System.IO.File]::WriteAllText(
    $GitleaksConfigPath,
    $GitleaksConfig,
    [System.Text.UTF8Encoding]::new($false)
)

    Invoke-DockerCapture "Gitleaks source scan" @(
        "run","--rm",
        "-v","${ProjectRoot}:/src",
        "-w","/src",
        "zricethezav/gitleaks:latest",
        "dir","/src",
        "--config","/src/evidence/phase-3/automated/gitleaks.toml",
        "--redact",
        "--report-format","json",
        "--report-path","/src/evidence/phase-3/automated/gitleaks-phase3.json"
    ) (Join-Path $AutoDir "gitleaks-phase3-console.txt") | Out-Null

    # Semgrep excludes vendor, SQL dumps, generated assets and evidence.
    Invoke-DockerCapture "Semgrep source scan" @(
        "run","--rm","-v","${ProjectRoot}:/src","-w","/src","semgrep/semgrep:latest",
        "semgrep","scan","--config","auto","--json","--output","/src/evidence/phase-3/automated/semgrep-phase3.json",
        "--exclude","vendor","--exclude","node_modules","--exclude","evidence","--exclude","*.sql","/src"
    ) (Join-Path $AutoDir "semgrep-phase3-console.txt") | Out-Null
}

Write-Section "Image vulnerability scans"
$images = @(
    "secure-desa-laravel-app:latest",
    "secure-desa-laravel-nginx:latest",
    "mysql:8.4"
)
if (-not $SkipImageScans) {
    foreach ($img in $images) {
        $safe = $img -replace '[^a-zA-Z0-9_.-]','-'
        $exists = & docker image inspect $img 2>$null
        if ($LASTEXITCODE -ne 0) {
            $script:Notes.Add("Image tidak ditemukan, scan dilewati: $img")
            continue
        }
        Invoke-DockerCapture "Trivy image $img" @(
            "run","--rm","-v","/var/run/docker.sock:/var/run/docker.sock",
            "-v","${ProjectRoot}:/src","aquasec/trivy:latest",
            "image","--scanners","vuln","--severity","HIGH,CRITICAL","--format","json",
            "--output","/src/evidence/phase-3/automated/trivy-$safe-phase3.json",$img
        ) (Join-Path $AutoDir "trivy-$safe-phase3-console.txt") | Out-Null
    }
}

Write-Section "SBOM CycloneDX"
if (-not $SkipSbom) {
    foreach ($img in $images) {
        $exists = & docker image inspect $img 2>$null
        if ($LASTEXITCODE -ne 0) {
            $script:Notes.Add("SBOM dilewati, image tidak ditemukan: $img")
            continue
        }
        $safe = $img -replace '[^a-zA-Z0-9_.-]','-'
        Invoke-DockerCapture "Syft SBOM $img" @(
            "run","--rm","-v","/var/run/docker.sock:/var/run/docker.sock",
            "-v","${ProjectRoot}:/src","anchore/syft:latest",
            $img,"-o","cyclonedx-json=/src/evidence/phase-3/automated/sbom-$safe-phase3.cdx.json"
        ) (Join-Path $AutoDir "syft-$safe-console.txt") | Out-Null
    }
}

Write-Section "Kubernetes safety checks"
if (-not $SkipKubernetesChecks) {
    $manifests = Get-ChildItem $K8sDir -Filter "*.yaml" -ErrorAction SilentlyContinue
    if (-not $manifests) {
        $script:Notes.Add("Tidak ada manifest YAML di k8s/phase-3.")
    } else {
        Write-Host "Ditemukan $($manifests.Count) manifest Kubernetes."
    }
    if (Test-Command "kubectl") {
        $ctx = & kubectl config current-context 2>$null
        if ($LASTEXITCODE -eq 0 -and $ctx) {
            Save-Text (Join-Path $AutoDir "kubectl-context.txt") ($ctx -join "`n")
            Write-Host "Kubernetes context terdeteksi: $ctx"
            Write-Host "Tidak menjalankan apply. Periksa cluster dan Secret secara manual sebelum deployment."
            $script:Notes.Add("kubectl tersedia. Tidak ada manifest yang di-apply otomatis demi mencegah perubahan cluster.")
        } else {
            $script:Notes.Add("kubectl tersedia tetapi tidak ada context aktif.")
        }
    } else {
        $script:Notes.Add("kubectl tidak ditemukan; Kubernetes runtime test belum dilakukan.")
    }
}

Write-Section "GitHub Actions workflow"
$workflow = @'
name: Secure Desa - DevSecOps

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]
  workflow_dispatch:

permissions:
  contents: read
  security-events: write

jobs:
  security:
    runs-on: ubuntu-latest
    steps:
      - name: Checkout
        uses: actions/checkout@v4
        with:
          fetch-depth: 0

      - name: Secret scan (Gitleaks)
        uses: gitleaks/gitleaks-action@v2
        env:
          GITHUB_TOKEN: ${{ secrets.GITHUB_TOKEN }}

      - name: Semgrep SAST
        uses: semgrep/semgrep-action@v1
        with:
          config: >-
            p/default
        continue-on-error: false

      - name: Build Laravel image
        run: docker build -f docker/php/Dockerfile -t secure-desa-app:${{ github.sha }} .

      - name: Build Nginx image
        run: docker build -f docker/nginx/Dockerfile -t secure-desa-nginx:${{ github.sha }} .

      - name: Trivy filesystem and config scan
        uses: aquasecurity/trivy-action@0.33.0
        with:
          scan-type: config
          scan-ref: .
          format: table
          exit-code: '1'
          severity: HIGH,CRITICAL

      - name: Trivy Laravel image scan
        uses: aquasecurity/trivy-action@0.33.0
        with:
          image-ref: secure-desa-app:${{ github.sha }}
          format: table
          exit-code: '1'
          severity: HIGH,CRITICAL

      - name: Trivy Nginx image scan
        uses: aquasecurity/trivy-action@0.33.0
        with:
          image-ref: secure-desa-nginx:${{ github.sha }}
          format: table
          exit-code: '1'
          severity: HIGH,CRITICAL

      - name: Generate SBOM
        uses: anchore/sbom-action@v0
        with:
          image: secure-desa-app:${{ github.sha }}
          format: cyclonedx-json
          output-file: sbom-secure-desa.cdx.json

      - name: Upload SBOM
        uses: actions/upload-artifact@v4
        with:
          name: secure-desa-sbom-${{ github.sha }}
          path: sbom-secure-desa.cdx.json
'@
Save-Text (Join-Path $WorkflowDir "phase-3-security.yml") $workflow
Write-Host "Workflow dibuat: .github\workflows\phase-3-security.yml"

Write-Section "Summary"
$summary = @()
$summary += "Secure Desa Phase 3 automation summary"
$summary += "Date: $(Get-Date -Format "yyyy-MM-dd HH:mm:ss K")"
$summary += "Git branch: $branch"
$summary += "Git commit: $commit"
$summary += ""
$summary += "Generated:"
$summary += "- evidence/phase-3/cloud-security-baseline.md"
$summary += "- .github/workflows/phase-3-security.yml"
$summary += "- evidence/phase-3/automated/* reports/logs (where tools/images were available)"
$summary += ""
$summary += "Notes:"
if ($script:Notes.Count -eq 0) { $summary += "- None." } else { $summary += ($script:Notes | ForEach-Object { "- $_" }) }
$summary += ""
$summary += "Failures:"
if ($script:Failures.Count -eq 0) { $summary += "- None reported by wrapper." } else { $summary += ($script:Failures | ForEach-Object { "- $_" }) }
$summary += ""
$summary += "IMPORTANT: Kubernetes manifests were not applied. No database migrations, volume deletion, container recreation, git commit, or git push was performed."
Save-Text (Join-Path $AutoDir "phase3-run-summary.txt") ($summary -join "`n")
$summary | ForEach-Object { Write-Host $_ }
Write-Host "`nSelesai. Periksa reports dan summary sebelum commit/push." -ForegroundColor Green
