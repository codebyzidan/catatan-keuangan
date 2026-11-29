<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mata Uang
    |--------------------------------------------------------------------------
    |
    | V1 hanya mendukung IDR tanpa pecahan. Nominal disimpan sebagai integer
    | rupiah penuh (lihat docs/ERD.md §1).
    |
    */

    'currency' => [
        'code' => 'IDR',
        'symbol' => 'Rp',
        'decimals' => 0,
        'locale' => 'id_ID',
    ],

    /*
    |--------------------------------------------------------------------------
    | Anggaran
    |--------------------------------------------------------------------------
    |
    | Ambang notifikasi pemakaian anggaran (persen). Notifikasi hanya dibuat
    | sekali per ambang per kategori per periode (lihat PRD FR-12).
    |
    */

    'budget' => [
        'thresholds' => [80, 100],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengingat Jatuh Tempo
    |--------------------------------------------------------------------------
    |
    | Hari pengingat mengikuti PRD FR-18: H-3, H-1, dan hari-H, lalu setiap
    | hari setelah terlambat. Panel "Perlu perhatian" tetap menampilkan item
    | dalam 7 hari ke depan (APPLICATION_FLOW §14).
    |
    */

    'reminders' => [
        'days' => [3, 1, 0],
        'attention_window_days' => 7,
    ],

];
