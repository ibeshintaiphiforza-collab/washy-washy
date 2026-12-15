<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Tombol dengan varian dan ukuran konsisten.
 * Varian: primary (teal), secondary (outline navy), danger, ghost, teal-outline.
 */
class Btn extends Component
{
    public function __construct(
        public string $variant = 'primary',
        public string $size = 'md',
        public ?string $href = null,
        public string $type = 'button',
        public ?string $icon = null,
        public bool $full = false,
    ) {}

    public function classes(): string
    {
        $dasar = 'inline-flex items-center justify-center gap-2 rounded-lg font-medium '
            .'transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-offset-2 '
            .'disabled:cursor-not-allowed disabled:opacity-60 whitespace-nowrap';

        $ukuran = match ($this->size) {
            'sm' => 'px-3 py-1.5 text-xs',
            'lg' => 'px-5 py-3 text-sm',
            default => 'px-4 py-2 text-sm',
        };

        $varian = match ($this->variant) {
            'primary' => 'bg-teal text-white hover:bg-teal-600 focus:ring-teal shadow-sm',
            'secondary' => 'border border-navy text-navy bg-surface hover:bg-navy hover:text-white focus:ring-navy',
            'danger' => 'bg-rose-600 text-white hover:bg-rose-700 focus:ring-rose-500 shadow-sm',
            'ghost' => 'text-slate-600 hover:bg-slate-100 hover:text-navy focus:ring-slate-300',
            'teal-outline' => 'border border-teal text-teal bg-surface hover:bg-teal-50 focus:ring-teal',
            default => 'bg-teal text-white hover:bg-teal-600 focus:ring-teal',
        };

        $lebar = $this->full ? 'w-full' : '';

        return trim("{$dasar} {$ukuran} {$varian} {$lebar}");
    }

    public function render(): View
    {
        return view('components.btn');
    }
}
