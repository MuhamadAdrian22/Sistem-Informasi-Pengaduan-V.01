system ini di buat untuk system penggaduan berbasis algoritma naive bayes.

PEMBARUAN ANTARMUKA DAN KEAMANAN
- Hero menggunakan GSAP + ScrollTrigger untuk efek parallax dan animasi judul per kata.
- Navigasi menggunakan tombol hamburger pada tampilan warga dan administrator.
- Login menggunakan password_hash (Argon2id jika didukung server, fallback PASSWORD_DEFAULT) dan password_verify.
- Login dibatasi maksimal 5 kegagalan per alamat IP dalam jendela 15 menit.
- Sesi administrator memiliki batas idle 30 menit dan batas total 8 jam.
- Cookie sesi menggunakan HttpOnly, SameSite=Lax, dan Secure otomatis saat HTTPS aktif.
- Token CSRF formulir login memiliki masa berlaku 30 menit.
- Pastikan website dipasang pada HTTPS saat dipublikasikan.
