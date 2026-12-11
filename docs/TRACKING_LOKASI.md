# Tracking Lokasi

Halaman **Tracking Lokasi** tersedia untuk akun yang sudah masuk. Admin, HRD, direktur, dan supervisor dapat melihat karyawan dalam cakupan akses mereka; karyawan hanya dapat membagikan dan melihat lokasinya sendiri.

## Berbagi dan menerima lokasi

Karyawan harus membuka halaman Tracking Lokasi, menekan **Mulai berbagi lokasi**, dan mengizinkan Geolocation API pada browser. Browser mengirim posisi perangkat paling sering sekali setiap 10 detik selama halaman terbuka. Posisi disimpan pada `tbl_tracking_lokasi` dengan waktu penerimaan server; identitas karyawan berasal dari akun yang masuk, bukan dari parameter permintaan.

Browser harus mendukung geolokasi dan halaman harus berjalan pada HTTPS (atau localhost). Jika izin ditolak, GPS tidak tersedia, browser menutup/menangguhkan halaman, atau jaringan/server gagal, pembaruan tidak diterima. Lokasi tidak berjalan di latar belakang setelah halaman ditutup. Peta mengambil data tersimpan setiap 10 detik. Label **Data baru** berarti cap waktu pembaruan kurang dari lima menit; ini bukan bukti bahwa sesi berbagi masih aktif dan bukan jaminan pelacakan real-time.

Koordinat dikirim oleh browser dan disimpan oleh server setelah validasi rentang serta autentikasi/otorisasi. Server tidak dapat membuktikan bahwa koordinat klien tidak dimanipulasi; kebutuhan anti-spoofing memerlukan aplikasi/perangkat tepercaya atau kontrol tambahan di luar integrasi web ini.

## Tujuan, lokasi kustom, dan riwayat

Admin dapat mencari alamat atau memilih titik pada peta, menyimpan lokasi kustom, serta menetapkan beberapa tujuan untuk satu karyawan. Tujuan dapat dikelola terpisah dengan nama, koordinat, ikon, dan catatan. Tujuan dianggap dikunjungi pada tanggal yang dipilih jika sampel GPS berada dalam radius geofence 100 m; waktu kunjungan mengikuti sampel pertama yang memenuhi radius.

Admin memilih karyawan lalu **Lihat Detail** untuk membuka riwayat harian. Riwayat dibatasi 5.000 titik per hari dan UI menyatakan bila hasil terpotong. Peta menampilkan titik tersimpan dan lokasi terbaru yang diterima secara terpisah. Jarak merupakan jumlah garis lurus antarsampel; durasi adalah selisih cap waktu sampel pertama dan terakhir. Kunjungan diperkirakan dari sampel berurutan dalam radius 100 m selama minimal 5 menit. Waktu tiba/pergi adalah cap waktu sampel, bukan waktu presisi memasuki/meninggalkan bangunan. Nama tempat dicocokkan dengan lokasi kustom dalam radius 200 m.

## Layanan peta eksternal

Default aplikasi menggunakan tile OpenStreetMap, Nominatim untuk pencarian/reverse geocoding, dan OSRM untuk perutean. Endpoint dapat diganti melalui konfigurasi environment:

- `LOCATION_MAP_TILE_URL` dan `LOCATION_MAP_ATTRIBUTION`
- `LOCATION_GEOCODING_URL`
- `LOCATION_ROUTING_URL`
- `LOCATION_SERVICE_USER_AGENT` — identitas aplikasi dan URL kontak untuk layanan geocoding

Permintaan reverse geocoding mengirim koordinat yang dipilih dan permintaan routing mengirim titik asal/tujuan ke layanan yang dikonfigurasi. Tinjau kebijakan privasi, atribusi, batas penggunaan, ketersediaan, dan ketentuan penyedia sebelum produksi. Endpoint publik bawaan tidak menyediakan SLA dan tidak cocok dianggap sebagai layanan produksi terjamin untuk volume/tingkat privasi organisasi.

## Penghapusan data simulasi lama

Migration `2026_11_28_144017_remove_simulated_location_tracking_data` menghapus hanya baris lama yang ditandai sebagai data simulasi, lalu menghapus kolom penandanya. Riwayat GPS lain, tujuan, lokasi kustom, dan data karyawan tetap dipertahankan. Penghapusan baris simulasi tidak dapat dipulihkan dengan rollback migration.
