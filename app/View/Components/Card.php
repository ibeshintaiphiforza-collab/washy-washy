<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Kartu putih standar: rounded-xl, border halus, shadow tipis.
 */
class Card extends Component
{
    public function __construct(
        public ?string $title = null,
        public ?string $subtitle = null,
        public bool $padding = true,
    ) {}

    public function render(): View
    {
        return view('components.card');
    }
}
