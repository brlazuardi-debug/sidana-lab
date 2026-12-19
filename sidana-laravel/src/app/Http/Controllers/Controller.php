<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    // Menyediakan $this->authorize('aksi', $objek) yang memanggil Policy.
    use AuthorizesRequests;
}
