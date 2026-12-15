<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class Select extends Component
{
    /**
     * @param  array<string|int, string>|iterable  $options
     */
    public function __construct(
        public string $name,
        iterable $options = [],
        public ?string $label = null,
        public ?string $hint = null,
        public mixed $value = null,
        public bool $required = false,
        public ?string $placeholder = null,
        public bool $withEmpty = false,
        public ?string $emptyLabel = 'Semua',
    ) {
        // Terima Collection maupun array — view sering mengirim Collection.
        $this->options = $options instanceof \Illuminate\Support\Collection
            ? $options->all()
            : (array) $options;
    }

    public function errorMessage(): ?string
    {
        return $this->errors()->first($this->name) ?: null;
    }

    public function isSelected(string|int $key): bool
    {
        return (string) $this->value === (string) $key;
    }

    public function render(): View
    {
        return view('components.select');
    }
}
