POWERSHELL SCRIPTS - ULTRAMANWASH UAS
====================================

Jalankan semua script dari folder root carwashpro, bukan dari dalam scripts/.

create-k8s-secret.ps1
- Meminta password aplikasi dan root secara interaktif.
- Membuat Secret bernama mysql-secret di namespace ultramanwash.
- Jangan commit Secret hasil render ke Git.

create-init-configmap.ps1
- Membaca database/init.sql dari proyek.
- Membuat/ memperbarui ConfigMap mysql-init-sql.
- Perubahan ConfigMap tidak menginisialisasi ulang database yang sudah memiliki data.

backup-mysql.ps1
- Hanya dapat digunakan setelah MySQL StatefulSet berjalan.
- Membuat folder backups/ dan file mysqldump.
- Jangan commit file backup ke repository.

Catatan: backup script menggunakan output PowerShell UTF-8. Sebelum restore produksi,
verifikasi file dump dapat dibaca dan jalankan tes restore pada database uji.
