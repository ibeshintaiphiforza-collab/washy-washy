<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Flash message yang muncul sebagai toast dan menutup sendiri.
 */
class Alert extends Component
{
    public function __construct(
        public string $type = 'success',
        public ?string $message = null,
        public bool $dismissible = true,
        public int $timeout = 4500,
    ) {}

    public function classes(): string
    {
        return match ($this->type) {
            'error', 'danger' => 'border-rose-200 bg-rose-50 text-rose-800',
            'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
            'info' => 'border-sky-200 bg-sky-50 text-sky-800',
            default => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        };
    }

    public function render(): View
    {
        return view('components.alert');
    }
}
