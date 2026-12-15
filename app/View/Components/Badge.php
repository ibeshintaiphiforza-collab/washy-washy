<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Pill status. Warna semantik: emerald (selesai), sky (proses),
 * amber (menunggu), rose (batal/terlambat), teal, slate.
 */
class Badge extends Component
{
    public function __construct(
        public string $color = 'slate',
        public ?string $icon = null,
        public bool $dot = false,
    ) {}

    public function classes(): string
    {
        // Versi lembut untuk background, gelap untuk teks.
        $warna = match ($this->color) {
            'emerald' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            'sky', 'blue' => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            'amber' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            'rose' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            'teal' => 'bg-teal-50 text-teal-600 ring-teal/20',
            'navy' => 'bg-navy/5 text-navy ring-navy/15',
            default => 'bg-slate-100 text-slate-600 ring-slate-500/20',
        };

        return "inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {$warna}";
    }

    public function dotColor(): string
    {
        return match ($this->color) {
            'emerald' => 'bg-emerald-500',
            'sky', 'blue' => 'bg-sky-500',
            'amber' => 'bg-amber-500',
            'rose' => 'bg-rose-500',
            'teal' => 'bg-teal',
            'navy' => 'bg-navy',
            default => 'bg-slate-400',
        };
    }

    public function render(): View
    {
        return view('components.badge');
    }
}
