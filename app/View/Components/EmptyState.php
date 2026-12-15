<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Empty state: ilustrasi SVG sederhana + pesan + tombol aksi opsional.
 */
class EmptyState extends Component
{
    public function __construct(
        public string $title = 'Belum ada data',
        public ?string $message = null,
        public ?string $icon = 'inbox',
        public ?string $actionLabel = null,
        public ?string $actionHref = null,
        public string $tone = 'neutral',
    ) {}

    public function render(): View
    {
        return view('components.empty-state');
    }
}
