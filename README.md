
1. Peran	Login	Alamat

   Admin	admin@pilketos.test / password	/admin

   Pemantau	monitor@pilketos.test / uji-coba-123	/admin

   Pemilih demo	NISN 0084920199 / token OSIS26	modal "Mulai Memilih"

2. UBAH LAMA Token Bekerja :

   Di aksi issueTokens ubah

   now()->addMinutes(30) menjadi now()->addMinutes(15).

   Di resources/views/admin/token-cards.blade.php,

   ubah teks "30 menit" menjadi "15 menit",

3. “Hak suara untuk NISN ini sudah digunakan.” Artinya suara atas NISN ini sudah tercatat. Jika kamu merasa belum pernah memilih, segera lapor ke panitia.

   php artisan tinker

   $p = App\Models\Participation::whereHas('voter', fn ($q) => $q->where('identifier', '0084920199'))->first();

   $p->update(['has_voted' => true, 'voted_at' => now()]); (dibikin sudah memilih)

   $p->update(['has_voted' => false, 'voted_at' => null]); (di kembalikan belum memilih)
