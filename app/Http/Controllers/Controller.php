<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    // Laravel 12 tidak lagi menyertakan trait ini di base controller,
    // padahal kita butuh $this->authorize(...) di seluruh controller.
    use AuthorizesRequests, ValidatesRequests;
}
