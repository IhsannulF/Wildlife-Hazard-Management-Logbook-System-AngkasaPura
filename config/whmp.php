<?php

/*
| Matriks risiko satwa liar resmi: WHMP Bandara Internasional Juanda 2025, bagian 2.3–2.5 (hlm. 36–41).
| Ubah hanya bila dokumen WHMP direvisi, dan ganti `versi` agar skor lama tetap bisa ditelusuri.
*/
return [
    'versi' => 'WHMP-2025',

    // Tabel 2.10: [kemungkinan][dampak] => skor. Skor dibaca dari tabel, bukan hasil perkalian.
    'matriks' => [
        5 => [1 => 7, 2 => 12, 3 => 17, 4 => 22, 5 => 25],
        4 => [1 => 4, 2 => 9, 3 => 14, 4 => 19, 5 => 24],
        3 => [1 => 3, 2 => 8, 3 => 13, 4 => 18, 5 => 23],
        2 => [1 => 2, 2 => 6, 3 => 11, 4 => 16, 5 => 21],
        1 => [1 => 1, 2 => 5, 3 => 10, 4 => 15, 5 => 20],
    ],

    // Tabel 2.9: skor tertinggi tiap kelas.
    'batas_kelas' => [
        'low' => 5,
        'low_to_moderate' => 11,
        'moderate' => 15,
        'moderate_to_high' => 19,
        'high' => 25,
    ],

    // Tabel 2.5: jumlah hari teramati per tahun tertinggi untuk kemungkinan 1–4; di atasnya bernilai 5.
    // Batas di dokumen tumpang tindih (10, 50, 50–100, 100–200, >200), dibaca ≤10, 11–50, 51–100, 101–200, >200.
    'batas_hari_teramati' => [1 => 10, 2 => 50, 3 => 100, 4 => 200],

    // Tabel 2.6: nilai massa × nilai kawanan tertinggi untuk dampak 1–4; di atasnya bernilai 5.
    'batas_massa_kawanan' => [1 => 2, 2 => 4, 3 => 8, 4 => 16],

    /*
    | Nama satwa dicocokkan per kata; bila beberapa kata kunci cocok, yang terpanjang dipakai.
    | Tabel 2.11: kata kunci => [kemungkinan, dampak].
    */
    'spesies' => [
        'cangak merah' => [5, 5],
        'cangak abu' => [5, 5],
        'cangak besar' => [5, 5],
        'kuntul kerbau' => [5, 4],
        'blekok' => [5, 4],
        'kuntul kecil' => [5, 3],
        'dara laut biasa' => [5, 3],
        'biawak' => [5, 3],
        'kelelawar' => [5, 2],
        'dara laut sayap putih' => [4, 5],
        'trinil pantai' => [4, 3],
        'perkutut' => [4, 3],
        'tekukur' => [4, 3],
        'dederuk' => [4, 3],
        'pecuk padi hitam' => [4, 2],
        'pecuk padi kecil' => [4, 2],
        'kucing' => [4, 2],
        'tikus rumah' => [3, 4],
        'cekakak sungai' => [3, 2],
        'itik benjut' => [3, 1],
        'gereja' => [3, 1],
        'cabak kota' => [3, 1],
        'cici padi' => [3, 1],
        'cerek jawa' => [3, 1],
        'bubut jawa' => [3, 1],
        'elang laut perut putih' => [2, 5],
        'alap alap sapi' => [2, 2],
        'garangan' => [2, 2],
        'bondol peking' => [2, 1],
        'kodok buduk' => [2, 1],
        'katak sawah' => [2, 1],
        'bancet sumatra' => [2, 1],
        'bencet sumatra' => [2, 1],
        'belentuk pohon' => [2, 1],
        'katak tegalan' => [2, 1],
        'ular tambang' => [2, 1],
        'ular tambak' => [2, 1],
        'ular macan air' => [2, 1],
        'cicak rumah' => [2, 1],
        'tokek rumah' => [2, 1],
        'kadal kebun' => [2, 1],
        'bentet kelabu' => [1, 1],
        'bajing kelapa' => [1, 1],
        'celurut' => [1, 1],
        'kambing' => [1, 1],
        'monyet ekor panjang' => [1, 1],
        'kera ekor panjang' => [1, 1],
        'tikus pohon' => [1, 1],
        'tikus sawah' => [1, 1],
        'berang berang' => [1, 1],
    ],

    // Nama umum tanpa spesies: disamakan dengan anggota kelompok yang paling berisiko di Tabel 2.11.
    'kelompok' => [
        'cangak' => [5, 5],
        'kuntul' => [5, 4],
        'dara laut' => [4, 5],
        'pecuk' => [4, 2],
        'cabak' => [3, 1],
        'tikus' => [3, 4],
        'elang laut' => [2, 5],
        'ular' => [2, 1],
        'katak' => [2, 1],
        'kodok' => [2, 1],
        'monyet' => [1, 1],
        'kera' => [1, 1],
    ],

    /*
    | Satwa di luar Tabel 2.11: [nilai massa, nilai kawanan] menurut Tabel 2.7 dan 2.8.
    | Pipit, jalak, merpati, dan camar adalah contoh di dokumen; sisanya perkiraan yang perlu disetujui Safety Manager.
    */
    'massa_kawanan' => [
        'pipit' => [2, 1],
        'jalak' => [4, 4],
        'kerak' => [4, 4],
        'merpati' => [8, 2],
        'camar' => [16, 2],
        'layang layang' => [2, 2],
        'walet' => [2, 2],
        'elang tikus' => [8, 1],
        'anjing' => [32, 2],
        'sanca' => [32, 1],
    ],

    // Satwa yang tidak dikenali: massa 201–1000 g dan soliter (dampak sedang).
    'massa_kawanan_bawaan' => [8, 1],
];
