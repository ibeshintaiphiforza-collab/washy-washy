@props([
    'empty' => null,
    'sticky' => true,
])

{{--
    Wrapper tabel. Tabel asli dirender di slot dan disembunyikan di layar
    sempit (lihat x-tabel-kartu untuk versi kartunya).
--}}
<div class="overflow-hidden">
    <div class="overflow-x-auto">
        <table {{ $attributes->merge(['class' => 'w-full text-sm text-left']) }}>
            {{ $slot }}
        </table>
    </div>

    @if ($empty)
        <div class="px-5 py-10 text-center text-sm text-slate-500">{{ $empty }}</div>
    @endif
</div>
