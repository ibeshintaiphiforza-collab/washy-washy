<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Input extends Component
{
    public function __construct(
        public string $name,
        public ?string $label = null,
        public ?string $hint = null,
        public string $type = 'text',
        public mixed $value = null,
        public bool $required = false,
        public ?string $placeholder = null,
        public ?string $icon = null,
        public bool $readonly = false,
    ) {}

    /** Pesan error pertama untuk field ini. */
    public function errorMessage(): ?string
    {
        return $this->errors()->first($this->name) ?: null;
    }

    public function render(): View
    {
        return view('components.input');
    }
}
