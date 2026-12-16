<?php

namespace App\Exceptions;

use Exception;

/**
 * Error bisnis dari logika plpgsql lama. Pesan harus PERSIS sama dengan
 * string yang di-match UI (lihat MIGRATION_PLAN "Error string yang wajib identik").
 */
class BusinessException extends Exception {}
