@props(['paginator' => null])

@if ($paginator && $paginator->hasPages())
    <div {{ $attributes->merge(['class' => 'border-t border-slate-200 px-4 py-3']) }}>
        {{-- Versi mobile: tombol prev/next saja. --}}
        <div class="flex items-center justify-between gap-3 sm:hidden">
            @if ($paginator->onFirstPage())
                <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-300">
                    <x-icon name="chevron-left" class="h-3.5 w-3.5" /> Sebelumnya
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-600">
                    <x-icon name="chevron-left" class="h-3.5 w-3.5" /> Sebelumnya
                </a>
            @endif

            <span class="text-xs text-slate-500 tabular-nums">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-600">
                    Berikutnya <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            @else
                <span class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-300">
                    Berikutnya <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </span>
            @endif
        </div>

        {{-- Versi desktop: nomor halaman. --}}
        <div class="hidden flex-col gap-3 sm:flex sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500">
                Menampilkan
                <span class="font-semibold text-navy tabular-nums">{{ $paginator->firstItem() }}</span>
                –
                <span class="font-semibold text-navy tabular-nums">{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-semibold text-navy tabular-nums">{{ $paginator->total() }}</span>
                data
            </p>

            <nav class="flex items-center gap-1" aria-label="Navigasi halaman">
                @if ($paginator->onFirstPage())
                    <span class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-slate-200 text-slate-300">
                        <x-icon name="chevron-left" class="h-4 w-4" />
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya"
                       class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition-colors duration-150 hover:border-teal hover:bg-teal-50 hover:text-teal">
                        <x-icon name="chevron-left" class="h-4 w-4" />
                    </a>
                @endif

                @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $halaman => $url)
                    @if ($halaman == $paginator->currentPage())
                        <span class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg bg-teal px-2 text-xs font-semibold text-white tabular-nums">{{ $halaman }}</span>
                    @else
                        <a href="{{ $url }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-lg border border-slate-200 px-2 text-xs font-medium text-slate-600 tabular-nums transition-colors duration-150 hover:border-teal hover:bg-teal-50 hover:text-teal">{{ $halaman }}</a>
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya"
                       class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 transition-colors duration-150 hover:border-teal hover:bg-teal-50 hover:text-teal">
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </a>
                @else
                    <span class="inline-flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-slate-200 text-slate-300">
                        <x-icon name="chevron-right" class="h-4 w-4" />
                    </span>
                @endif
            </nav>
        </div>
    </div>
@endif
