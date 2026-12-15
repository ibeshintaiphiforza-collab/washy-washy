<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Textarea extends Component
{
    public function __construct(
        public string $name,
        public ?string $label = null,
        public ?string $hint = null,
        public mixed $value = null,
        public bool $required = false,
        public int $rows = 3,
        public ?string $placeholder = null,
    ) {}

    public function errorMessage(): ?string
    {
        return $this->errors()->first($this->name) ?: null;
    }

    public function render(): View
    {
        return view('components.textarea');
    }
}
