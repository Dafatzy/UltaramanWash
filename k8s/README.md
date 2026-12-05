KUBERNETES MANIFESTS - ULTRAMANWASH
==================================

PENTING: Jangan apply semua file sebelum membaca petunjuk ini dan memastikan
image Docker Hub sudah berisi source code aplikasi yang benar.

RESOURCE YANG DISEDIAKAN
------------------------
00-namespace.yaml              Namespace aplikasi.
01-mysql-headless-service.yaml Headless Service untuk identitas StatefulSet MySQL.
02-mysql-statefulset.yaml      MySQL satu instance dengan PVC 5Gi dan init SQL ConfigMap.
03-mysql-service.yaml          Service database bernama db (DB_HOST=db).
04-web-deployment.yaml        PHP/Apache Deployment 2 replika.
05-web-service.yaml           Service ClusterIP aplikasi.
06-web-hpa.yaml               HPA CPU min 2, max 5, target 70%.

PRASYARAT
---------
- Minikube dan kubectl berfungsi.
- StorageClass 'standard' tersedia.
- Image dafaaditya19/ultramanwash:uas-k8s-v1 sudah dipush ke Docker Hub.
- File database/init.sql ada di root proyek.
- Secret mysql-secret sudah dibuat.
- ConfigMap mysql-init-sql sudah dibuat.

URUTAN PENERAPAN (jalankan dari root carwashpro di PowerShell)
---------------------------------------------------------------
1. Namespace:
   kubectl apply -f k8s/00-namespace.yaml

2. Buat Secret interaktif:
   .\scripts\create-k8s-secret.ps1

3. Buat ConfigMap dari SQL asli:
   .\scripts\create-init-configmap.ps1

4. MySQL:
   kubectl apply -f k8s/01-mysql-headless-service.yaml
   kubectl apply -f k8s/02-mysql-statefulset.yaml
   kubectl apply -f k8s/03-mysql-service.yaml
   kubectl rollout status statefulset/mysql -n ultramanwash --timeout=240s
   kubectl get pvc,pods -n ultramanwash

5. HANYA setelah MySQL Ready dan PVC Bound, deploy web:
   kubectl apply -f k8s/04-web-deployment.yaml
   kubectl apply -f k8s/05-web-service.yaml
   kubectl rollout status deployment/ultramanwash-web -n ultramanwash --timeout=180s
   kubectl get pods,svc -n ultramanwash

6. Uji aplikasi:
   minikube service ultramanwash-web -n ultramanwash --url
   Biarkan terminal perintah service tetap berjalan jika URL membutuhkan tunnel.

7. HPA baru diterapkan setelah Metrics Server aktif dan Web Deployment diuji:
   minikube addons enable metrics-server
   kubectl apply -f k8s/06-web-hpa.yaml
   kubectl get hpa -n ultramanwash

PENTING TENTANG INIT SQL
------------------------
MySQL official image hanya menjalankan file dalam /docker-entrypoint-initdb.d
ketika direktori data masih kosong. Jika PVC sudah pernah diinisialisasi,
perubahan ConfigMap init.sql tidak otomatis dijalankan ulang. Jangan menghapus
PVC untuk memaksa inisialisasi ulang tanpa backup dan instruksi eksplisit.

PENTING TENTANG DATA UTS
------------------------
PVC Kubernetes adalah storage baru dan tidak otomatis berisi data dari Docker
Compose UTS. Lakukan backup mysqldump dari database UTS dan rencanakan restore
secara terpisah sebelum menganggap data lama sudah dipindahkan.

HPA
---
HPA memerlukan Metrics Server dan CPU requests pada container (sudah ada pada
Web Deployment). HPA tidak akan scaling dengan benar sebelum metrik tersedia.

BATASAN HIGH AVAILABILITY
-------------------------
Dua Web Pod pada Minikube satu node dapat mendemonstrasikan replica dan recovery
Pod. Ini tidak memberikan node-level HA jika laptop/Minikube node mati.
