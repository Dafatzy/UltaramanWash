MONITORING - ULTRAMANWASH UAS
============================

Folder ini disiapkan untuk tahap monitoring. Belum ada chart yang dipasang dan
belum ada dashboard yang diklaim berjalan.

Rencana implementasi:
- Prometheus untuk mengumpulkan metrik cluster dan workload.
- Grafana untuk dashboard visual.
- Kube State Metrics untuk status Deployment, Pod, dan HPA.
- Node Exporter / kubelet metrics sesuai kebutuhan chart.

Kita akan memasang monitoring setelah Web Deployment, HPA, dan Metrics Server
berhasil diuji. Karena laptop memiliki RAM 16 GB dan sebelumnya hanya 2.42 GB
RAM bebas, monitoring akan dipasang dengan resource requests/limits yang
sesuai dan komponen tidak diperlukan akan dimatikan saat tidak diuji.

Jangan membuat kredensial Grafana atau memasang Helm chart sebelum tahap panduan
monitoring dimulai.
