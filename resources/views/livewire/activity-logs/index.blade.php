<div>
    <div class="mb-5 relative w-full sm:max-w-md">
        <span class="absolute inset-y-0 left-3 flex items-center text-slate-400"><x-icon name="search" class="h-4 w-4" /></span>
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari aktivitas / pengguna..."
               class="w-full rounded-lg border-slate-300 pl-9 pr-3 py-2 text-sm shadow-sm focus:border-brand-500 focus:ring-brand-500">
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Waktu</th>
                        <th class="px-5 py-3 font-medium">Pengguna</th>
                        <th class="px-5 py-3 font-medium">Aktivitas</th>
                        <th class="px-5 py-3 font-medium">Subjek</th>
                        <th class="px-5 py-3 font-medium">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 whitespace-nowrap text-xs text-slate-500">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td class="px-5 py-3 text-slate-700">{{ $log->user?->name ?? 'Sistem' }}</td>
                            <td class="px-5 py-3"><span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">{{ $log->activity }}</span></td>
                            <td class="px-5 py-3 text-xs text-slate-500">{{ $log->subject_label }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $log->description ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">Belum ada catatan aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-3">{{ $logs->links() }}</div>
    </div>
</div>
