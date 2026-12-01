@props([
    'name'  => 'modal',
    'title' => null,
    'size'  => 'xl',
])

@php
$sizes = [
    'sm'  => 'max-w-md',
    'md'  => 'max-w-lg',
    'lg'  => 'max-w-xl',
    'xl'  => 'max-w-2xl',
    '2xl' => 'max-w-3xl',
    '3xl' => 'max-w-4xl',
];
$sizeClass = $sizes[$size] ?? 'max-w-2xl';
@endphp

<div
    x-data="{ open: false }"
    @open-modal.window="open = ($event.detail.name === '{{ $name }}')"
    @close-modal.window="open = false"
    @keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 overflow-y-auto"
>
    {{-- Backdrop --}}
    <div x-show="open" x-transition.opacity
         class="fixed inset-0 bg-netral-900/50"
         @click="open = false"></div>

    <div class="flex min-h-full items-center justify-center p-4">
        <div x-show="open" x-transition
             class="{{ $sizeClass }} relative my-8 w-full rounded-sedang bg-white shadow-menu">
            {{-- Header dialog --}}
            <div class="flex items-center justify-between border-b border-netral-300 px-5 py-3.5">
                <h3 class="text-[16px] font-semibold text-netral-900">{{ $title }}</h3>
                <button type="button" @click="open = false"
                        class="rounded-kecil p-1 text-netral-400 hover:bg-netral-100 hover:text-netral-600 transition-colors">
                    <x-icon name="x-mark" class="h-5 w-5" />
                </button>
            </div>
            {{-- Konten --}}
            <div class="px-5 py-4">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
