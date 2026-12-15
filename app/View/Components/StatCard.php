<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Kartu statistik dashboard: ikon, label, angka besar, badge perubahan.
 */
class StatCard extends Component
{
    public function __construct(
        public string $label,
        public string $value,
        public ?string $icon = 'chart-bar',
        public ?float $change = null,
        public string $tone = 'navy',
        public ?string $hint = null,
    ) {}

    /** Warna badge naik/turun. */
    public function changeColor(): string
    {
        if ($this->change === null) {
            return 'slate';
        }

        return $this->change >= 0 ? 'emerald' : 'rose';
    }

    public function render(): View
    {
        return view('components.stat-card');
    }
}
