<?php

use Illuminate\Support\Facades\Route;

// Setiap modul memiliki berkas rute sendiri.
foreach (['customer', 'admin_core', 'admin_ops'] as $file) {
    if (file_exists(__DIR__."/{$file}.php")) {
        require __DIR__."/{$file}.php";
    }
}
