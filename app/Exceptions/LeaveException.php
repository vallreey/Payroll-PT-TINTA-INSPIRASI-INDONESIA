<?php

namespace App\Exceptions;

use RuntimeException;

/** Pelanggaran aturan izin/cuti yang pesannya aman ditampilkan ke pengguna. */
class LeaveException extends RuntimeException
{
}
