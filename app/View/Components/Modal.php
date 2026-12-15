<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Modal Alpine.js dengan backdrop blur dan animasi halus.
 * Dipakai lewat x-data dari pemanggil, mis.:
 *   <x-modal name="bayar" title="Pembayaran"> ... </x-modal>
 * lalu dikontrol dengan $dispatch('buka-modal', 'bayar') / tutup-modal.
 */
class Modal extends Component
{
    public function __construct(
        public string $name,
        public ?string $title = null,
        public ?string $subtitle = null,
        public string $size = 'md',
    ) {}

    public function maxWidth(): string
    {
        return match ($this->size) {
            'sm' => 'max-w-sm',
            'lg' => 'max-w-2xl',
            'xl' => 'max-w-4xl',
            default => 'max-w-lg',
        };
    }

    public function render(): View
    {
        return view('components.modal');
    }
}
