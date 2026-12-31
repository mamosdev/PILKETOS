
Peran	Login	Alamat
Admin	admin@pilketos.test / password	/admin
Pemantau	monitor@pilketos.test / uji-coba-123	/admin
Pemilih demo	NISN 0084920199 / token OSIS26	modal "Mulai Memilih"

UBAH LAMA Token Bekerja : Di aksi issueTokens ubah now()->addMinutes(30) menjadi now()->addMinutes(15). Di resources/views/admin/token-cards.blade.php, ubah teks "30 menit" menjadi "15 menit",
