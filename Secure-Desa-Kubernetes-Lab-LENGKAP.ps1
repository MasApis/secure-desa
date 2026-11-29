# Secure Desa - Kubernetes Lab (Docker Desktop)
# Jalankan dari root project: C:\Users\dwcel\Downloads\secure-desa-laravel
# Script ini tidak menghapus namespace, volume, atau container Docker Compose.

$ErrorActionPreference = "Stop"
$Namespace = "secure-desa"
$K8sDir = Join-Path (Get-Location) "k8s"
$EvidenceDir = Join-Path (Get-Location) "evidence\phase-3\kubernetes"
$Manifest = Join-Path $K8sDir "secure-desa-lab.yaml"

function Write-Step($Message) {
    Write-Host "`n=== $Message ===" -ForegroundColor Cyan
}

# Pastikan kubectl tersedia dan context tepat
if (-not (Get-Command kubectl -ErrorAction SilentlyContinue)) {
    throw "kubectl tidak ditemukan. Pastikan Kubernetes Docker Desktop aktif."
}
$Context = (kubectl config current-context).Trim()
if ($Context -ne "docker-desktop") {
    throw "Context aktif adalah '$Context', bukan 'docker-desktop'. Hentikan agar tidak menerapkan manifest ke cluster yang salah."
}
kubectl cluster-info
if ($LASTEXITCODE -ne 0) { throw "Cluster Kubernetes belum dapat diakses." }

New-Item -ItemType Directory -Force -Path $K8sDir, $EvidenceDir | Out-Null

Write-Step "Membuat manifest Kubernetes"
$ResourcesYaml = @'
apiVersion: v1
kind: Namespace
metadata:
  name: secure-desa
  labels:
    pod-security.kubernetes.io/enforce: restricted
    pod-security.kubernetes.io/audit: restricted
    pod-security.kubernetes.io/warn: restricted
---
apiVersion: v1
kind: ServiceAccount
metadata:
  name: secure-desa-app
  namespace: secure-desa
automountServiceAccountToken: false
---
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
  name: secure-desa-read-pods-binding
  namespace: secure-desa
subjects:
- kind: ServiceAccount
  name: secure-desa-app
  namespace: secure-desa
roleRef:
  apiGroup: rbac.authorization.k8s.io
  kind: Role
  name: secure-desa-read-pods
---
apiVersion: apps/v1
kind: Deployment
metadata:
  name: secure-desa-web
  namespace: secure-desa
spec:
  replicas: 1
  selector:
    matchLabels:
      app: secure-desa-web
  template:
    metadata:
      labels:
        app: secure-desa-web
    spec:
      serviceAccountName: secure-desa-app
      automountServiceAccountToken: false
      securityContext:
        runAsNonRoot: true
        runAsUser: 10001
        runAsGroup: 10001
        fsGroup: 10001
        seccompProfile:
          type: RuntimeDefault
      containers:
      - name: web
        image: busybox:1.36.1
        imagePullPolicy: IfNotPresent
        command: ["sh", "-c", "mkdir -p /www && echo 'Secure Desa Kubernetes lab' > /www/index.html && httpd -f -p 8080 -h /www"]
        ports:
        - name: http
          containerPort: 8080
        securityContext:
          allowPrivilegeEscalation: false
          readOnlyRootFilesystem: true
          capabilities:
            drop: ["ALL"]
        resources:
          requests:
            cpu: 50m
            memory: 32Mi
          limits:
            cpu: 200m
            memory: 64Mi
        volumeMounts:
        - name: web-content
          mountPath: /www
        - name: tmp
          mountPath: /tmp
      volumes:
      - name: web-content
        emptyDir: {}
      - name: tmp
        emptyDir: {}
---
apiVersion: v1
kind: Service
metadata:
  name: secure-desa-web
  namespace: secure-desa
spec:
  type: ClusterIP
  selector:
    app: secure-desa-web
  ports:
  - name: http
    port: 8080
    targetPort: 8080
---
apiVersion: networking.k8s.io/v1
kind: NetworkPolicy
metadata:
  name: secure-desa-default-deny-ingress
  namespace: secure-desa
spec:
  podSelector: {}
  policyTypes:
  - Ingress
---
apiVersion: networking.k8s.io/v1
kind: NetworkPolicy
metadata:
  name: secure-desa-allow-client
  namespace: secure-desa
spec:
  podSelector:
    matchLabels:
      app: secure-desa-web
  policyTypes:
  - Ingress
  ingress:
  - from:
    - podSelector:
        matchLabels:
          access-secure-desa: allowed
    ports:
    - protocol: TCP
      port: 8080
'@
Set-Content -Path $Manifest -Value $ResourcesYaml -Encoding utf8

Write-Step "Menerapkan namespace, RBAC, Secret, Deployment, Service, dan NetworkPolicy"
kubectl apply -f $Manifest
if ($LASTEXITCODE -ne 0) { throw "Penerapan manifest gagal. Periksa pesan kubectl di atas." }

Write-Step "Menunggu Deployment siap"
kubectl rollout status deployment/secure-desa-web -n $Namespace --timeout=180s
if ($LASTEXITCODE -ne 0) {
    kubectl get pods -n $Namespace -o wide
    kubectl describe pods -n $Namespace
    throw "Deployment belum siap. Detail pod ditampilkan di atas."
}

Write-Step "Memeriksa RBAC"
$RbacAllowed = kubectl auth can-i list pods -n $Namespace --as="system:serviceaccount:$Namespace`:secure-desa-app"
$RbacDenied = kubectl auth can-i delete pods -n $Namespace --as="system:serviceaccount:$Namespace`:secure-desa-app"
"RBAC list pods (expected yes): $RbacAllowed"
"RBAC delete pods (expected no): $RbacDenied"
if ($RbacAllowed -ne "yes" -or $RbacDenied -ne "no") {
    Write-Warning "Hasil RBAC tidak sesuai ekspektasi; periksa Role dan RoleBinding."
}

Write-Step "Menguji Pod Security Admission: pod privileged seharusnya ditolak"
$PrivilegedYaml = @'
apiVersion: v1
kind: Pod
metadata:
  name: privileged-negative-test
  namespace: secure-desa
spec:
  containers:
  - name: test
    image: busybox:1.36.1
    command: ["sh", "-c", "sleep 30"]
    securityContext:
      privileged: true
'@
$PrivilegedFile = Join-Path $K8sDir "privileged-negative-test.yaml"
Set-Content -Path $PrivilegedFile -Value $PrivilegedYaml -Encoding utf8


# Pengujian Pod Security Admission
# Pod privileged harus ditolak oleh kebijakan restricted.

$HadNativeErrorPreference = Test-Path variable:PSNativeCommandUseErrorActionPreference

if ($HadNativeErrorPreference) {
    $PreviousNativeErrorPreference = $PSNativeCommandUseErrorActionPreference
    $PSNativeCommandUseErrorActionPreference = $false
}

$PreviousErrorActionPreference = $ErrorActionPreference
$ErrorActionPreference = "Continue"

$PrivilegedOutput = & kubectl apply -f $PrivilegedFile 2>&1
$PrivilegedExit = $LASTEXITCODE

$ErrorActionPreference = $PreviousErrorActionPreference

if ($HadNativeErrorPreference) {
    $PSNativeCommandUseErrorActionPreference = $PreviousNativeErrorPreference
}

$PrivilegedOutput | Out-File `
    (Join-Path $EvidenceDir "pod-security-negative-test.txt") `
    -Encoding utf8

if ($PrivilegedExit -eq 0) {
    Write-Warning "Pod privileged diterima. Periksa konfigurasi Pod Security."
    kubectl delete pod privileged-negative-test -n $Namespace --ignore-not-found
}
else {
    Write-Host "BERHASIL: Kubernetes menolak pod privileged." -ForegroundColor Green
}

Write-Step "Membuat dua pod klien yang juga mematuhi Pod Security restricted"

Write-Step "Membuat dua pod klien yang juga mematuhi Pod Security restricted"
$ClientYaml = @'
apiVersion: v1
kind: Pod
metadata:
  name: network-client-allowed
  namespace: secure-desa
  labels:
    access-secure-desa: allowed
spec:
  restartPolicy: Never
  automountServiceAccountToken: false
  securityContext:
    runAsNonRoot: true
    runAsUser: 10001
    runAsGroup: 10001
    seccompProfile:
      type: RuntimeDefault
  containers:
  - name: client
    image: busybox:1.36.1
    command: ["sh", "-c", "sleep 300"]
    securityContext:
      allowPrivilegeEscalation: false
      readOnlyRootFilesystem: true
      capabilities:
        drop: ["ALL"]
    resources:
      requests:
        cpu: 10m
        memory: 16Mi
      limits:
        cpu: 100m
        memory: 32Mi
---
apiVersion: v1
kind: Pod
metadata:
  name: network-client-denied
  namespace: secure-desa
  labels:
    access-secure-desa: denied
spec:
  restartPolicy: Never
  automountServiceAccountToken: false
  securityContext:
    runAsNonRoot: true
    runAsUser: 10001
    runAsGroup: 10001
    seccompProfile:
      type: RuntimeDefault
  containers:
  - name: client
    image: busybox:1.36.1
    command: ["sh", "-c", "sleep 300"]
    securityContext:
      allowPrivilegeEscalation: false
      readOnlyRootFilesystem: true
      capabilities:
        drop: ["ALL"]
    resources:
      requests:
        cpu: 10m
        memory: 16Mi
      limits:
        cpu: 100m
        memory: 32Mi
'@
$ClientFile = Join-Path $K8sDir "network-policy-test-clients.yaml"
Set-Content -Path $ClientFile -Value $ClientYaml -Encoding utf8
kubectl apply -f $ClientFile
if ($LASTEXITCODE -ne 0) { throw "Pod klien gagal dibuat." }

kubectl wait --for=condition=Ready pod/network-client-allowed pod/network-client-denied -n $Namespace --timeout=120s
if ($LASTEXITCODE -ne 0) {
    kubectl get pods -n $Namespace -o wide
    throw "Pod klien belum Ready; pengujian NetworkPolicy dihentikan."
}

Write-Step "Uji koneksi dari pod berlabel allowed (diharapkan berhasil)"
$AllowedOutput = kubectl exec -n $Namespace network-client-allowed -- wget -T 5 -qO- http://secure-desa-web:8080 2>&1
$AllowedExit = $LASTEXITCODE
$AllowedOutput | Tee-Object -FilePath (Join-Path $EvidenceDir "networkpolicy-allowed-test.txt")
"Allowed test exit code: $AllowedExit" | Add-Content (Join-Path $EvidenceDir "networkpolicy-allowed-test.txt")
if ($AllowedExit -ne 0) { Write-Warning "Klien allowed gagal terhubung; periksa Service, pod, dan CNI." }

Write-Step "Uji koneksi dari pod berlabel denied (diharapkan gagal/timeout jika CNI menegakkan NetworkPolicy)"
$DeniedOutput = kubectl exec -n $Namespace network-client-denied -- wget -T 5 -qO- http://secure-desa-web:8080 2>&1
$DeniedExit = $LASTEXITCODE
$DeniedOutput | Out-File (Join-Path $EvidenceDir "networkpolicy-denied-test.txt") -Encoding utf8
"Denied test exit code: $DeniedExit" | Add-Content (Join-Path $EvidenceDir "networkpolicy-denied-test.txt")
if ($DeniedExit -eq 0) {
    Write-Warning "Klien denied berhasil terhubung. NetworkPolicy mungkin tidak ditegakkan oleh CNI Docker Desktop."
} else {
    Write-Host "Koneksi klien denied gagal; konsisten dengan kebijakan ingress (pastikan bukan kegagalan DNS/Service)." -ForegroundColor Green
}

kubectl delete -f $ClientFile --ignore-not-found
kubectl get networkpolicy -n $Namespace -o wide | Out-File (Join-Path $EvidenceDir "networkpolicies.txt") -Encoding utf8
kubectl get all -n $Namespace -o wide | Out-File (Join-Path $EvidenceDir "workloads-services.txt") -Encoding utf8
kubectl get role,rolebinding,serviceaccount,secret -n $Namespace | Out-File (Join-Path $EvidenceDir "rbac-and-secrets-metadata.txt") -Encoding utf8
kubectl get namespace $Namespace --show-labels | Out-File (Join-Path $EvidenceDir "namespace-pod-security-labels.txt") -Encoding utf8
kubectl version -o yaml | Out-File (Join-Path $EvidenceDir "kubectl-version.txt") -Encoding utf8
kubectl config current-context | Out-File (Join-Path $EvidenceDir "kubernetes-context.txt") -Encoding utf8


Write-Step "Scan manifest dengan Trivy (jika tersedia)"

if (Get-Command trivy -ErrorAction SilentlyContinue) {

    $PreviousErrorActionPreference = $ErrorActionPreference
    $ErrorActionPreference = "Continue"

    $HadNativePreference = Test-Path variable:PSNativeCommandUseErrorActionPreference

    if ($HadNativePreference) {
        $PreviousNativePreference = $PSNativeCommandUseErrorActionPreference
        $PSNativeCommandUseErrorActionPreference = $false
    }

    $TrivyOutput = & trivy config --severity HIGH,CRITICAL --exit-code 0 $K8sDir 2>&1
    $TrivyExit = $LASTEXITCODE

    $ErrorActionPreference = $PreviousErrorActionPreference

    if ($HadNativePreference) {
        $PSNativeCommandUseErrorActionPreference = $PreviousNativePreference
    }

    $TrivyOutput | Out-File `
        (Join-Path $EvidenceDir "trivy-config-kubernetes.txt") `
        -Encoding utf8

    if ($TrivyExit -eq 0) {
        Write-Host "Trivy scan selesai. Periksa laporan untuk hasil temuannya." -ForegroundColor Green
    }
    else {
        Write-Warning "Trivy scan menghasilkan exit code $TrivyExit. Periksa laporan."
    }

}
else {
    "Trivy tidak ditemukan di PATH." |
        Out-File (Join-Path $EvidenceDir "trivy-config-kubernetes.txt") -Encoding utf8
    Write-Warning "Trivy tidak ditemukan."
}


$GitCommit = "unknown"
if (Get-Command git -ErrorAction SilentlyContinue) {
    $Candidate = git rev-parse HEAD 2>$null
    if ($LASTEXITCODE -eq 0 -and $Candidate) { $GitCommit = $Candidate.Trim() }
}
@"
Kubernetes context: $Context
Namespace: $Namespace
Git commit: $GitCommit
Cluster: Docker Desktop Kubernetes
Catatan: Deployment BusyBox adalah workload lab untuk menguji kontrol Kubernetes, bukan deployment Laravel produksi.
Catatan NetworkPolicy: hasil uji bergantung pada dukungan enforcement oleh CNI yang digunakan Docker Desktop.
"@ | Out-File (Join-Path $EvidenceDir "lab-context.txt") -Encoding utf8

Write-Step "Selesai"
Write-Host "Manifest: $Manifest"
Write-Host "Bukti: $EvidenceDir"
Write-Host "Periksa hasil NetworkPolicy dan Trivy; jangan menyimpulkan enforcement jika klien denied ternyata masih dapat terhubung."
