<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Input nilai praktikum

Admin dapat menambah dan mengubah nama kelas serta program studinya melalui menu Kelas. Saat nama kelas diubah, nama pada jadwal yang masih sama dengan nama lama ikut diperbarui; nama jadwal khusus tidak diubah. Kelas tidak dapat dihapus selama masih digunakan oleh mahasiswa, jadwal, nilai, modul, atau tugas.

Pada panel dosen, identitas kelas dapat mencakup nama kelas, program studi kelas, dan nama kelas khusus pada jadwal lab. Untuk modul, tugas, dan nilai yang terkait pasangan kelas dan mata kuliah, semua nama jadwal berbeda yang diampu dosen ditampilkan.

Setelah menyimpan data baru dengan tombol buat di panel admin, admin kembali ke daftar; pilihan “buat dan tambah lagi” tetap membuka formulir baru.

Panel dosen menyediakan input nilai untuk mahasiswa dalam kelas dan mata kuliah yang ada di jadwal dosen, termasuk mahasiswa dari program studi yang berbeda. Kepesertaan ditentukan berdasarkan kelas mahasiswa; sistem belum mencatat pendaftaran mata kuliah per mahasiswa. Jalankan `php artisan migrate` untuk menambahkan kolom nilai modul serta keterkaitan mahasiswa, kelas, dan mata kuliah. Data nilai lama yang belum memiliki keterkaitan tersebut tetap tersimpan dan tidak otomatis dimasukkan ke kelas tertentu.

Nilai akhir dihitung dari modul 20%, tugas 20%, UTS 30%, dan UAS 30%. Batas grade adalah A ≥ 85, B ≥ 80, C ≥ 65, D ≥ 50, dan E < 50; grade C atau lebih tinggi dinyatakan lulus. Ringkasan hanya menghitung mahasiswa yang keempat nilainya lengkap. PDF mencerminkan isi formulir saat diekspor, termasuk perubahan yang belum disimpan.

Panel dosen memilih semester 1–8 saat menginput nilai. Panel mahasiswa dapat memfilter nilai dan ringkasan berdasarkan semester; semester ganjil/genap ditentukan dari angka semester. Nilai lama tanpa semester tetap tersimpan dan dapat diperbarui melalui pilihan “Semester belum ditentukan”, tetapi nilai baru harus memiliki semester. Rata-rata menggunakan batas grade yang sama dan dihitung dari nilai akhir yang sesuai pilihan semester.

Untuk memindahkan nilai lama, dosen memilih kelas dan mata kuliah, memilih “Semester belum ditentukan”, lalu menekan “Pindahkan Nilai Lama” dan memilih semester tujuan. Semua nilai lama pada kelas dan mata kuliah tersebut dipindahkan, termasuk nilai mahasiswa yang sudah pindah kelas. Jika ada nilai ganda atau nilai pada semester tujuan, seluruh pemindahan dibatalkan dan NIM yang bermasalah ditampilkan.

Pada absensi dosen, pilihan kelas menampilkan kelas dan mata kuliah berdasarkan jadwal yang diampu. Daftar mahasiswa dan rekap mengikuti kelas jadwal tersebut, termasuk mahasiswa dari program studi berbeda. Pertemuan dan rekap mengikuti jadwal tersebut. Dosen mengelola pertemuan jadwal yang diampunya melalui menu Pertemuan sebelum menyimpan absensi. Jadwal pertemuan yang sudah dibuat tidak dapat diubah; menghapus pertemuan juga menghapus absensi yang terhubung. Data absensi lama tetap terhubung ke pertemuan yang sebelumnya tersimpan dan tidak dipindahkan secara otomatis.

## Modul praktikum

Dosen mengelola modul melalui menu Modul dan memilih kelas yang diampu. Mahasiswa hanya melihat modul untuk kelasnya dan dapat mengunduh file melalui aplikasi. File PDF, DOC, atau DOCX bersifat opsional, maksimal 10 MB, dan tersimpan pada disk privat `local`. Jalankan migrasi untuk menambahkan dosen dan kelas pada modul; modul lama tetap tersimpan tanpa dosen dan kelas, sehingga tidak ditampilkan sampai data tersebut ditentukan.

Card modul mahasiswa menampilkan nama kelas, program studi, dan nama kelas pada jadwal yang cocok dengan dosen serta mata kuliah modul. Jika belum ada jadwal yang cocok, informasi kelas yang tersedia tetap ditampilkan.

Saat membuat modul, dosen memilih pasangan kelas dan mata kuliah sesuai jadwalnya. Modul yang sebelumnya hanya memiliki kelas tetap tersedia dengan mata kuliah “Belum ditentukan”; dosen dapat memilih mata kuliahnya melalui edit modul.

Dashboard dosen menampilkan total mahasiswa unik di seluruh kelas yang diampu dan jadwal berdasarkan hari dalam jadwal lab. Mahasiswa di bawah 75% dihitung dari jumlah hadir dibagi jumlah absensi yang sudah dicatat untuk setiap mahasiswa dan jadwal; mahasiswa yang belum memiliki catatan absensi tidak dihitung dalam angka tersebut. Kepesertaan ditentukan berdasarkan kelas mahasiswa, bukan pendaftaran mata kuliah.

Dosen dapat memperbarui nama, program studi, dan foto melalui Edit Biodata. NIDN ditampilkan tetapi tidak dapat diubah karena merupakan identitas akun. Foto disimpan pada disk privat dan hanya disajikan ke akun dosen yang bersangkutan; jalankan migrasi untuk menambahkan kolom foto.

Dosen dapat memberi dan mencabut izin pengumpulan setelah tenggat untuk tiap mahasiswa melalui daftar pengumpulan tugas. Izin mahasiswa yang sudah mengumpulkan diatur pada baris pengumpulannya, sedangkan mahasiswa yang belum mengumpulkan tercantum pada daftar izin di bawahnya. Mahasiswa dapat mengunggah, melihat, mengganti, atau menghapus pengumpulannya sampai tenggat; setelah itu tindakan tersebut memerlukan izin dosen. Izin tetap berlaku sampai dicabut, dan pengumpulan atau perubahan setelah tenggat berstatus terlambat. Ketika kelas atau mata kuliah tugas diubah, izin sebelumnya dihapus. Jalankan migrasi untuk menambahkan penyimpanan izin.

Mahasiswa dapat melihat pratinjau PDF pengumpulannya melalui browser yang mendukung PDF, atau mengunduh pengumpulan dalam format apa pun. Akses pratinjau mengikuti aturan kelas, kepemilikan, dan izin setelah tenggat yang sama dengan pengunduhan.

Saat mengedit pengumpulan, kolom unggah menampilkan berkas yang sudah tersimpan. Menyimpan tanpa mengganti berkas mempertahankan waktu dan status pengumpulan sebelumnya.

Admin dapat memperbarui nama, email, dan foto melalui Edit Biodata. Email baru digunakan untuk masuk ke panel admin. Foto bersifat privat; jalankan migrasi untuk menambahkan kolom foto admin.

Mahasiswa dapat memperbarui nama, program studi, angkatan, semester, dan dosen wali melalui Edit Biodata. NIM ditampilkan tetapi tidak dapat diubah karena merupakan identitas akun.

Dashboard mahasiswa menghitung kehadiran dari jumlah hadir dibanding seluruh catatan absensi mahasiswa, tanpa filter semester. Jadwal hari ini berdasarkan kelas dan hari pada jadwal berulang; halaman jadwal mahasiswa juga hanya menampilkan kelasnya. Tugas belum dikumpulkan termasuk tugas yang tenggatnya sudah lewat; tenggat terdekat hanya mencakup tugas yang belum lewat. Pengumuman terbaru berasal dari isi pengumuman modul yang tersedia untuk kelas mahasiswa.

Statistik dosen pada panel admin menampilkan jumlah dosen dan jumlah program studi berbeda yang memiliki dosen. Status aktif atau cuti tidak ditampilkan karena belum dicatat pada data dosen.

Pencarian global di navbar panel dosen mencakup menu, kelas, jadwal, pertemuan, modul, tugas, absensi, dan nilai yang sesuai akses dosen. Hasil dibatasi hingga lima data per kategori; hasil tugas, kelas, dan jadwal membuka halaman daftar terkait.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework. You can also check out [Laravel Learn](https://laravel.com/learn), where you will be guided through building a modern Laravel application.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Redberry](https://redberry.international/laravel-development)**
- **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
