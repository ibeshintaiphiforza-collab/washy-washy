<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Wrapper tabel: header sticky, state kosong bawaan, dan versi kartu
 * untuk layar sempit.
 */
class Table extends Component
{
    public function __construct(
        public ?string $empty = null,
        public bool $sticky = true,
    ) {}

    public function render(): View
    {
        return view('components.table');
    }
}
