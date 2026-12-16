<?php

/*
|--------------------------------------------------------------------------
| Matrix role Aurora
|--------------------------------------------------------------------------
|
| Dipindahkan dari frontend/src/lib/constants.js (NAV_ITEMS) agar hak akses
| ditegakkan di server — RLS Supabase lama memakai using(true), jadi semua
| pengecekan role harus hidup di Laravel.
|
*/

$all = ['OWNER', 'ADMIN', 'KASIR', 'STAFF'];

return [
    'roles' => ['OWNER', 'ADMIN', 'KASIR', 'STAFF'],

    // Peta halaman (identik dengan NAV_ITEMS) — dipakai untuk meta/permissions.
    'nav' => [
        'dashboard' => $all,
        'katalog' => $all,
        'booking' => $all,
        'customer-requests' => ['OWNER', 'STAFF'],
        'rental' => $all,
        'pos' => ['OWNER', 'ADMIN', 'KASIR'],
        'pelanggan' => ['OWNER', 'ADMIN', 'KASIR'],
        'stok' => ['OWNER', 'ADMIN', 'STAFF'],
        'pembayaran' => ['OWNER', 'ADMIN', 'KASIR'],
        'invoice' => ['OWNER', 'ADMIN', 'KASIR'],
        'laporan' => ['OWNER', 'ADMIN'],
        'pengguna' => ['OWNER'],
        'settings' => ['OWNER', 'ADMIN'],
    ],

    // Peta hak akses per endpoint (dipakai middleware `permission:`).
    'permissions' => [
        'users.manage' => ['OWNER'],
        'reports.view' => ['OWNER', 'ADMIN'],
        'settings.manage' => ['OWNER', 'ADMIN'],
        'audit.view' => ['OWNER', 'ADMIN'],
        'customer_requests.view' => ['OWNER', 'STAFF'],
        'customer_requests.process' => ['OWNER', 'ADMIN'],
        'products.manage' => ['OWNER', 'ADMIN'],
        'inventory.manage' => ['OWNER', 'ADMIN'],
        'customers.manage' => ['OWNER', 'ADMIN', 'KASIR'],
        'bookings.manage' => $all,
        'rentals.manage' => $all,
        'payments.manage' => ['OWNER', 'ADMIN', 'KASIR'],
        'invoices.view' => ['OWNER', 'ADMIN', 'KASIR'],
        'stock.manage' => ['OWNER', 'ADMIN'],
        'audit_logs.view' => ['OWNER', 'ADMIN'],
    ],
];
