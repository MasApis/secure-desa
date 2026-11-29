# Secure Desa - Phase 3 automation (PowerShell 5.1+)
# Safe defaults: no data deletion, volume reset, migrations, Compose recreation, Git commit/push,
# public-cloud provisioning, or Kubernetes apply unless -ApplyKubernetes is supplied.
[CmdletBinding()]
param(
  [string]$ProjectRoot = (Get-Location).Path,
  [switch]$SkipImageScans,
  [switch]$SkipSourceScans,
  [switch]$SkipSbom,
  [switch]$ApplyKubernetes
)
$ErrorActionPreference = 'Continue'
$ProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot -ErrorAction Stop).Path
Set-Location $ProjectRoot
$Evidence = Join-Path $ProjectRoot 'evidence\phase-3'
$Auto = Join-Path $Evidence 'automated'
$K8s = Join-Path $ProjectRoot 'k8s\phase-3'
$WorkflowDir = Join-Path $ProjectRoot '.github\workflows'
New-Item -ItemType Directory -Force -Path $Evidence,$Auto,$K8s,$WorkflowDir | Out-Null
$Summary = Join-Path $Auto 'phase3-run-summary.txt'
"Secure Desa Phase 3 | $(Get-Date -Format o)" | Set-Content $Summary -Encoding UTF8

function Write-NoBom([string]$Path,[string]$Content) {
  $p=[IO.Path]::GetFullPath($Path); [IO.Directory]::CreateDirectory([IO.Path]::GetDirectoryName($p)) | Out-Null
  [IO.File]::WriteAllText($p,$Content,[Text.UTF8Encoding]::new($false))
}
function Run-Docker([string]$Name,[string[]]$Args,[string]$Log) {
  "docker $($Args -join ' ')" | Set-Content $Log -Encoding UTF8
  & docker @Args 2>&1 | Tee-Object -FilePath $Log -Append
  $code=$LASTEXITCODE
  "$Name | exit=$code | $Log" | Add-Content $Summary -Encoding UTF8
  return $code
}
if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { throw 'Docker CLI tidak ditemukan.' }
& docker info *> (Join-Path $Auto 'docker-info.txt')
if ($LASTEXITCODE -ne 0) { throw 'Docker daemon belum aktif. Buka Docker Desktop.' }
@"
Timestamp: $(Get-Date -Format o)
ProjectRoot: $ProjectRoot
GitBranch: $(& git branch --show-current 2>$null)
GitCommit: $(& git rev-parse HEAD 2>$null)
DockerClient: $(& docker version --format '{{.Client.Version}}' 2>$null)
"@ | Set-Content (Join-Path $Auto 'execution-context.txt') -Encoding UTF8

# Cloud baseline is explicitly a local simulation, not a claim of cloud deployment.
$cloud=@'
# Cloud Security Baseline - Secure Desa
Status: LOCAL LAB / CLOUD CONTROLS NOT VERIFIED IN A REAL CLOUD ACCOUNT.

| Control | Required baseline | Lab status |
|---|---|---|
| IAM | Least privilege; separate human/admin/runtime identities | Documented; cloud IAM not provisioned |
| MFA | Mandatory for privileged accounts | Not verified |
| Workload identity | ServiceAccount/workload identity; avoid long-lived keys | Kubernetes template generated |
| Database | Private network; no public DB listener | Compose DB has no host port (retain Phase 2 evidence) |
| Admin ports | No SSH/RDP/admin port open to 0.0.0.0/0 | No cloud firewall provisioned |
| Secrets | Managed secret store; never commit .env/credentials | Local files excluded from Git; assess/rotate exposed credentials safely |
| Audit logs | Enable control-plane/audit logs and central retention | Cloud logs unavailable in local lab |
| Encryption | At-rest encryption and TLS in transit | Provider settings not verified; production TLS required |
| Ownership | Owner/environment/application/cost tags | No cloud resources provisioned |
| Lifecycle | Patch, backup, retention, expiry and decommission policy | Document before deployment |

Attach Phase 2 network-isolation evidence, Trivy reports, SBOMs and GitHub Actions run URL/commit after CI executes. Do not report cloud controls as implemented until provider-side evidence exists.
'@
Write-NoBom (Join-Path $Evidence 'cloud-security-baseline.md') $cloud

$gconf=@'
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
Write-NoBom (Join-Path $Auto 'gitleaks.toml') $gconf
if (-not $SkipSourceScans) {
  Run-Docker 'Gitleaks' @('run','--rm','-v',"${ProjectRoot}:/src",'-w','/src','zricethezav/gitleaks:latest','dir','/src','--config','/src/evidence/phase-3/automated/gitleaks.toml','--redact','--report-format','json','--report-path','/src/evidence/phase-3/automated/gitleaks-phase3.json') (Join-Path $Auto 'gitleaks-console.txt') | Out-Null
  Run-Docker 'Semgrep' @('run','--rm','-v',"${ProjectRoot}:/src",'-w','/src','--entrypoint','semgrep','semgrep/semgrep:latest','scan','--config','p/default','--json','--output','/src/evidence/phase-3/automated/semgrep-phase3-rescan.json','.') (Join-Path $Auto 'semgrep-console.txt') | Out-Null
}

$images=@(
  @{Name='laravel';Ref='secure-desa-laravel-app:latest'},
  @{Name='nginx';Ref='secure-desa-laravel-nginx:latest'},
  @{Name='mysql';Ref='mysql:8.4'}
)
if (-not $SkipImageScans) {
  foreach($im in $images) {
    & docker image inspect $im.Ref *> $null
    if($LASTEXITCODE -ne 0) { "Trivy $($im.Name): SKIP image not present" | Add-Content $Summary; continue }
    Run-Docker "Trivy $($im.Name)" @('run','--rm','-v','/var/run/docker.sock:/var/run/docker.sock','aquasec/trivy:0.76.1','image','--scanners','vuln','--severity','HIGH,CRITICAL',$im.Ref) (Join-Path $Auto "trivy-$($im.Name)-high-critical.txt") | Out-Null
  }
  Run-Docker 'Trivy config' @('run','--rm','-v',"${ProjectRoot}:/src:ro",'aquasec/trivy:0.76.1','config','--severity','HIGH,CRITICAL','/src') (Join-Path $Auto 'trivy-config-phase3.txt') | Out-Null
}
if (-not $SkipSbom) {
  foreach($im in $images) {
    & docker image inspect $im.Ref *> $null
    if($LASTEXITCODE -ne 0) { "SBOM $($im.Name): SKIP image not present" | Add-Content $Summary; continue }
    Run-Docker "Syft SBOM $($im.Name)" @('run','--rm','-v','/var/run/docker.sock:/var/run/docker.sock','-v',"${ProjectRoot}:/src",'anchore/syft:v1.55.0',$im.Ref,'-o',"cyclonedx-json=/src/evidence/phase-3/automated/sbom-$($im.Name).cdx.json") (Join-Path $Auto "syft-$($im.Name)-console.txt") | Out-Null
  }
}

# Kubernetes security-lab templates only; these are not a complete Laravel deployment.
$manifests=@{
'00-namespace-pod-security.yaml'=@'
apiVersion: v1
kind: Namespace
metadata:
  name: secure-desa
  labels:
    pod-security.kubernetes.io/enforce: restricted
    pod-security.kubernetes.io/audit: restricted
    pod-security.kubernetes.io/warn: restricted
'@
'01-service-account.yaml'=@'
apiVersion: v1
kind: ServiceAccount
metadata:
  name: secure-desa-runtime
  namespace: secure-desa
automountServiceAccountToken: false
'@
'02-rbac.yaml'=@'
apiVersion: rbac.authorization.k8s.io/v1
kind: Role
metadata:
  name: secure-desa-read-pods
  namespace: secure-desa
rules:
- apiGroups: [""]
  resources: ["pods"]
  verbs: ["get", "list", "watch"]
---
apiVersion: rbac.authorization.k8s.io/v1
kind: RoleBinding
metadata:
  name: secure-desa-read-pods
  namespace: secure-desa
subjects:
- kind: ServiceAccount
  name: secure-desa-runtime
  namespace: secure-desa
roleRef:
  apiGroup: rbac.authorization.k8s.io
  kind: Role
  name: secure-desa-read-pods
'@
'03-network-policy.yaml'=@'
apiVersion: networking.k8s.io/v1
kind: NetworkPolicy
metadata:
  name: default-deny-ingress
  namespace: secure-desa
spec:
  podSelector: {}
  policyTypes:
  - Ingress
'@
'04-restricted-test-pod.yaml'=@'
apiVersion: v1
kind: Pod
metadata:
  name: secure-desa-policy-test
  namespace: secure-desa
spec:
  serviceAccountName: secure-desa-runtime
  automountServiceAccountToken: false
  securityContext:
    runAsNonRoot: true
    runAsUser: 10001
    seccompProfile:
      type: RuntimeDefault
  containers:
  - name: test
    image: busybox:1.36
    command: ["sh", "-c", "sleep 3600"]
    securityContext:
      allowPrivilegeEscalation: false
      readOnlyRootFilesystem: true
      capabilities:
        drop: ["ALL"]
    resources:
      requests: {cpu: 10m, memory: 16Mi}
      limits: {cpu: 100m, memory: 64Mi}
'@
}
foreach($name in $manifests.Keys) { Write-NoBom (Join-Path $K8s $name) $manifests[$name] }
if(Get-Command kubectl -ErrorAction SilentlyContinue) {
  & kubectl config current-context *> (Join-Path $Auto 'kubectl-context.txt')
  if($LASTEXITCODE -eq 0) {
    Run-Docker 'Trivy K8s config' @('run','--rm','-v',"${ProjectRoot}:/src:ro",'aquasec/trivy:0.76.1','config','--severity','HIGH,CRITICAL','/src/k8s/phase-3') (Join-Path $Auto 'trivy-k8s-config.txt') | Out-Null
    if($ApplyKubernetes) {
      & kubectl apply -f $K8s
      "kubectl apply exit=$LASTEXITCODE; verify CNI enforces NetworkPolicy." | Add-Content $Summary
      & kubectl auth can-i list pods --as=system:serviceaccount:secure-desa:secure-desa-runtime -n secure-desa
      & kubectl auth can-i get secrets --as=system:serviceaccount:secure-desa:secure-desa-runtime -n secure-desa
    } else { 'Kubernetes context detected; manifests NOT applied. Review context, then rerun with -ApplyKubernetes if intended.' | Add-Content $Summary }
  } else { 'kubectl installed but no current context.' | Add-Content $Summary }
} else { 'kubectl unavailable; K8s manifests generated only.' | Add-Content $Summary }

# GitHub workflow: third-party Actions pinned to full commit SHAs; security tools run in Docker.
$workflow=@'
name: Secure Desa - DevSecOps
on:
  push:
    branches: [main]
  pull_request:
    branches: [main]
  workflow_dispatch:
permissions:
  contents: read
jobs:
  security:
    runs-on: ubuntu-latest
    steps:
    - name: Checkout
      uses: actions/checkout@11bd71901bbe5b1630ceea73d27597364c9af683 # v4.2.2
      with:
        persist-credentials: false
    - name: Gitleaks
      run: docker run --rm -v "$PWD:/src" -w /src zricethezav/gitleaks:latest dir /src --redact
    - name: Semgrep
      run: docker run --rm -v "$PWD:/src" -w /src --entrypoint semgrep semgrep/semgrep:latest scan --config p/default --error .
    - name: Build Laravel
      run: docker build -f docker/php/Dockerfile -t secure-desa-app:${{ github.sha }} .
    - name: Build Nginx
      run: docker build -f docker/nginx/Dockerfile -t secure-desa-nginx:${{ github.sha }} .
    - name: Trivy config
      run: docker run --rm -v "$PWD:/src:ro" aquasec/trivy:0.76.1 config --exit-code 1 --severity HIGH,CRITICAL /src
    - name: Trivy Laravel image
      run: docker run --rm -v /var/run/docker.sock:/var/run/docker.sock aquasec/trivy:0.76.1 image --exit-code 1 --severity HIGH,CRITICAL secure-desa-app:${{ github.sha }}
    - name: Trivy Nginx image
      run: docker run --rm -v /var/run/docker.sock:/var/run/docker.sock aquasec/trivy:0.76.1 image --exit-code 1 --severity HIGH,CRITICAL secure-desa-nginx:${{ github.sha }}
    - name: Generate SBOM
      run: docker run --rm -v /var/run/docker.sock:/var/run/docker.sock -v "$PWD:/src" anchore/syft:v1.55.0 secure-desa-app:${{ github.sha }} -o cyclonedx-json=/src/sbom-secure-desa.cdx.json
    - name: Upload SBOM
      uses: actions/upload-artifact@ea165f8d65b6e75b540449e92b4886f43607fa02 # v4.6.2
      with:
        name: secure-desa-sbom-${{ github.sha }}
        path: sbom-secure-desa.cdx.json
'@
$wf=Join-Path $WorkflowDir 'phase-3-security.yml'
if(Test-Path $wf) { $bak="$wf.backup-$(Get-Date -Format yyyyMMdd-HHmmss)"; Copy-Item $wf $bak; "Workflow backup: $bak" | Add-Content $Summary }
Write-NoBom $wf $workflow

# Local fail/pass logic self-test (NOT proof of a GitHub-hosted pipeline run).
$gate=@'
param([ValidateSet("fail","pass")][string]$Mode)
if($Mode -eq "fail") { Write-Output "SECURITY GATE FAIL (simulated)"; exit 1 }
Write-Output "SECURITY GATE PASS (simulated)"; exit 0
'@
$gatePath=Join-Path $Auto 'security-gate-selftest.ps1'; Write-NoBom $gatePath $gate
& powershell -NoProfile -ExecutionPolicy Bypass -File $gatePath -Mode fail *> (Join-Path $Auto 'security-gate-fail-test.txt'); $fail=$LASTEXITCODE
& powershell -NoProfile -ExecutionPolicy Bypass -File $gatePath -Mode pass *> (Join-Path $Auto 'security-gate-pass-test.txt'); $pass=$LASTEXITCODE
"Local gate simulation: fail-exit=$fail (expected 1), pass-exit=$pass (expected 0). This does not prove hosted CI." | Add-Content $Summary
"`nCompleted: $(Get-Date -Format o)" | Add-Content $Summary
Write-Host "`nOtomasi lokal selesai. Ringkasan: $Summary" -ForegroundColor Green
Write-Host "Cloud deployment, actual Kubernetes NetworkPolicy enforcement, and hosted GitHub Actions still require verification."
