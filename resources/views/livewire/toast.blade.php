<div
    x-data="{ open: @entangle('show'), timer: null }"
    x-init="$watch('open', value => { if (value) { clearTimeout(timer); timer = setTimeout(() => open = false, 4500); } })"
    x-show="open"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 translate-x-8"
    x-transition:enter-end="opacity-100 translate-x-0"
    x-transition:leave="transition ease-in duration-200"
    x-transition:leave-start="opacity-100 translate-x-0"
    x-transition:leave-end="opacity-0 translate-x-8"
    x-cloak
    class="fixed bottom-5 right-5 z-[60] w-80 max-w-[calc(100vw-2.5rem)]"
>
    <div
        @class([
            'flex items-start gap-3 rounded-sedang border px-4 py-3 shadow-menu',
            'border-sukses-bg   bg-sukses-bg   text-sukses'    => $type === 'success',
            'border-bahaya-bg   bg-bahaya-bg   text-bahaya'    => $type === 'error',
            'border-peringatan-bg bg-peringatan-bg text-peringatan' => $type === 'warning',
            'border-informasi-bg bg-informasi-bg text-informasi'    => $type === 'info',
        ])
    >
        <span class="mt-0.5 shrink-0">
            @if ($type === 'error' || $type === 'warning')
                <x-icon name="exclamation" class="h-4 w-4" />
            @else
                <x-icon name="check" class="h-4 w-4" />
            @endif
        </span>
        <p class="flex-1 text-[13px] font-medium">{{ $message }}</p>
        <button @click="$wire.dismiss()" class="shrink-0 text-current/50 hover:text-current transition-colors">
            <x-icon name="x-mark" class="h-4 w-4" />
        </button>
    </div>
</div>
