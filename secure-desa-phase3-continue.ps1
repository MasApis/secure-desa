[CmdletBinding()]
param([string]$ProjectRoot = (Get-Location).Path)
$ErrorActionPreference = "Continue"
$ProjectRoot = (Resolve-Path $ProjectRoot).Path
Set-Location $ProjectRoot
$ev = Join-Path $ProjectRoot "evidence\phase-3\automated"
New-Item -ItemType Directory -Force $ev | Out-Null

function Section($s) { Write-Host "`n=== $s ===" -ForegroundColor Cyan }
function Run-ContainerScan($image, [string[]]$toolArgs, $log, $label) {
  Section $label
  & docker run --rm -v "${ProjectRoot}:/src" -w /src $image @toolArgs 2>&1 |
    Out-File -FilePath $log -Encoding utf8
  $rc = $LASTEXITCODE
  Get-Content $log
  if ($rc -eq 0) { Write-Host "Selesai (exit 0)." -ForegroundColor Green }
  else { Write-Host "Exit code $rc. Ini bisa menunjukkan finding atau error; periksa report." -ForegroundColor Yellow }
}

Section "Validasi image dan folder evidence"
docker compose config --quiet
if ($LASTEXITCODE -ne 0) { throw "Compose config tidak valid." }
docker compose ps | Tee-Object (Join-Path $ev "compose-status-after-continuation.txt")

Section "Gitleaks secret scan"
Run-ContainerScan "zricethezav/gitleaks:latest" @(
  "detect","--source","/src","--no-git","--redact",
  "--report-format","json",
  "--report-path","/src/evidence/phase-3/automated/gitleaks-report.json",
  "--exit-code","1"
) (Join-Path $ev "gitleaks-console.txt") "Gitleaks"

Section "Semgrep SAST scan"
Run-ContainerScan "semgrep/semgrep:latest" @(
  "scan","--config","auto","--json",
  "--output","/src/evidence/phase-3/automated/semgrep-report.json",
  "--metrics=off","/src"
) (Join-Path $ev "semgrep-console.txt") "Semgrep"

Section "Pastikan file manifest Kubernetes tersedia"
$k = Join-Path $ProjectRoot "k8s\phase-3"
if (!(Test-Path (Join-Path $k "00-namespace.yaml"))) {
  Write-Host "Manifest belum dibuat oleh script sebelumnya. Membuat manifest sekarang." -ForegroundColor Yellow
  $ns = @'
apiVersion: v1
kind: Namespace
metadata:
  name: secure-desa
  labels:
    pod-security.kubernetes.io/enforce: restricted
    pod-security.kubernetes.io/audit: restricted
    pod-security.kubernetes.io/warn: restricted
'@
  $sa = @'
apiVersion: v1
kind: ServiceAccount
metadata:
  name: secure-desa-app
  namespace: secure-desa
automountServiceAccountToken: false
'@
  $deploy = @'
apiVersion: apps/v1
kind: Deployment
metadata:
  name: secure-desa-app
  namespace: secure-desa
spec:
  replicas: 1
  selector:
    matchLabels:
      app: secure-desa-app
  template:
    metadata:
      labels:
        app: secure-desa-app
    spec:
      serviceAccountName: secure-desa-app
      automountServiceAccountToken: false
      securityContext:
        runAsNonRoot: true
        runAsUser: 10001
        runAsGroup: 10001
        seccompProfile:
          type: RuntimeDefault
      containers:
        - name: app
          image: secure-desa-laravel-app:latest
          imagePullPolicy: IfNotPresent
          ports:
            - containerPort: 9000
          securityContext:
            allowPrivilegeEscalation: false
            readOnlyRootFilesystem: true
            capabilities:
              drop: ["ALL"]
          resources:
            requests:
              cpu: 100m
              memory: 128Mi
            limits:
              cpu: 500m
              memory: 512Mi
          env:
            - name: DB_HOST
              value: secure-desa-db
            - name: DB_PORT
              value: "3306"
            - name: DB_DATABASE
              value: secure_desa
            - name: DB_USERNAME
              valueFrom:
                secretKeyRef:
                  name: secure-desa-db-credentials
                  key: username
            - name: DB_PASSWORD
              valueFrom:
                secretKeyRef:
                  name: secure-desa-db-credentials
                  key: password
          volumeMounts:
            - name: tmp
              mountPath: /tmp
            - name: storage
              mountPath: /var/www/html/storage
      volumes:
        - name: tmp
          emptyDir: {}
        - name: storage
          emptyDir: {}
'@
  $svc = @'
apiVersion: v1
kind: Service
metadata:
  name: secure-desa-app
  namespace: secure-desa
spec:
  type: ClusterIP
  selector:
    app: secure-desa-app
  ports:
    - port: 9000
      targetPort: 9000
'@
  $net = @'
apiVersion: networking.k8s.io/v1
kind: NetworkPolicy
metadata:
  name: secure-desa-app-restrict
  namespace: secure-desa
spec:
  podSelector:
    matchLabels:
      app: secure-desa-app
  policyTypes: [Ingress, Egress]
  ingress:
    - from:
        - podSelector:
            matchLabels:
              app: secure-desa-nginx
      ports:
        - protocol: TCP
          port: 9000
  egress:
    - to:
        - podSelector:
            matchLabels:
              app: secure-desa-db
      ports:
        - protocol: TCP
          port: 3306
    - to:
        - namespaceSelector:
            matchLabels:
              kubernetes.io/metadata.name: kube-system
      ports:
        - protocol: UDP
          port: 53
        - protocol: TCP
          port: 53
'@
  $rbac = @'
apiVersion: rbac.authorization.k8s.io/v1
kind: Role
metadata:
  name: secure-desa-app-minimal
  namespace: secure-desa
rules: []
---
apiVersion: rbac.authorization.k8s.io/v1
kind: RoleBinding
metadata:
  name: secure-desa-app-minimal
  namespace: secure-desa
subjects:
  - kind: ServiceAccount
    name: secure-desa-app
    namespace: secure-desa
roleRef:
  apiGroup: rbac.authorization.k8s.io
  kind: Role
  name: secure-desa-app-minimal
'@
  foreach ($item in @(
    @{Name="00-namespace.yaml";Content=$ns},
    @{Name="01-service-account.yaml";Content=$sa},
    @{Name="02-app-deployment.yaml";Content=$deploy},
    @{Name="03-app-service.yaml";Content=$svc},
    @{Name="04-network-policy.yaml";Content=$net},
    @{Name="05-rbac.yaml";Content=$rbac}
  )) {
    New-Item -ItemType Directory -Force $k | Out-Null
    Set-Content -Path (Join-Path $k $item.Name) -Value $item.Content -Encoding UTF8
  }
}
Write-Host "Manifest Kubernetes ada di k8s\phase-3 (template; belum diterapkan ke cluster)." -ForegroundColor Green

Section "Trivy scan ulang manifest Kubernetes"
if (Get-Command trivy -ErrorAction SilentlyContinue) {
  trivy config --format json --output (Join-Path $ev "trivy-k8s-config.json") $k
  Write-Host "Trivy K8s exit code: $LASTEXITCODE. Periksa trivy-k8s-config.json." -ForegroundColor Yellow
} else {
  Write-Host "Trivy tidak ada di PATH; scan manifest dilewati." -ForegroundColor Yellow
}

Section "Pastikan GitHub Actions workflow tersedia"
$wf = Join-Path $ProjectRoot ".github\workflows\phase-3-security.yml"
if (!(Test-Path $wf)) {
  Write-Host "Workflow belum ditemukan. Script ini tidak membuat ulang otomatis; file workflow perlu ditinjau agar cocok dengan Dockerfile project." -ForegroundColor Yellow
} else {
  Write-Host "Workflow ditemukan: $wf" -ForegroundColor Green
}

Section "Daftar artefak Phase 3"
Get-ChildItem $ev -File | Select-Object Name,Length,LastWriteTime | Format-Table -AutoSize
"Continuation finished: $(Get-Date -Format s)" | Set-Content (Join-Path $ev "continuation-finished.txt") -Encoding UTF8
Write-Host "`nLanjutan script selesai. Ini belum menyatakan Phase 3 lulus; finding dan tes cluster/CI harus diverifikasi." -ForegroundColor Green
