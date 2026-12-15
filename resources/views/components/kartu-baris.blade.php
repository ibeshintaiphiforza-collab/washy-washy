@props([
    'label' => null,
    'value' => null,
    'href' => null,
    'icon' => null,
    'color' => 'slate',
])

{{--
    Satu baris label–nilai untuk tampilan kartu di layar sempit.
    Dipakai di dalam <x-tabel-kartu>.
--}}
<div class="flex items-start justify-between gap-3 py-1.5">
    <span class="flex-shrink-0 text-xs font-medium text-slate-500">{{ $label }}</span>

    <span class="min-w-0 text-right text-sm text-navy">
        @if ($href)
            <a href="{{ $href }}" class="font-medium text-teal hover:underline">{{ $slot->isEmpty() ? $value : $slot }}</a>
        @elseif ($color !== 'slate')
            <x-badge :color="$color">{{ $slot->isEmpty() ? $value : $slot }}</x-badge>
        @else
            {{ $slot->isEmpty() ? $value : $slot }}
        @endif
    </span>
</div>
