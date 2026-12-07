<div>
    {{-- Tab navigasi --}}
    <div class="mb-5 flex border-b border-netral-300">
        <button wire:click="$set('activeTab', 'reversal')"
                class="px-5 py-2.5 text-[13px] font-medium transition-colors border-b-2
                       {{ $activeTab === 'reversal' ? 'border-utama-700 text-utama-700' : 'border-transparent text-netral-500 hover:text-netral-800' }}">
            Jurnal Pembalik
            @if ($pendingCount > 0)
                <span class="ml-1.5 inline-flex items-center rounded-lencana bg-bahaya px-2 py-0.5 text-[11px] font-bold text-white">{{ $pendingCount }}</span>
            @endif
        </button>
        <button wire:click="$set('activeTab', 'rkas')"
                class="px-5 py-2.5 text-[13px] font-medium transition-colors border-b-2
                       {{ $activeTab === 'rkas' ? 'border-utama-700 text-utama-700' : 'border-transparent text-netral-500 hover:text-netral-800' }}">
            RKAS
        </button>
    </div>

    {{-- Tab Jurnal Pembalik --}}
    @if ($activeTab === 'reversal')
        {{-- Menunggu Persetujuan --}}
        <h3 class="mb-3 text-[14px] font-semibold text-netral-800">Menunggu Persetujuan</h3>
        <div class="mb-6 overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                            <th class="px-4 py-2.5">Jurnal Asal</th>
                            <th class="px-4 py-2.5">Tgl Pembalik</th>
                            <th class="px-4 py-2.5">Alasan</th>
                            <th class="px-4 py-2.5">Diajukan Oleh</th>
                            <th class="px-4 py-2.5">Rincian Jurnal</th>
                            <th class="px-4 py-2.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pendingReversals as $i => $req)
                            <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }}">
                                <td class="px-4 py-2">
                                    <span class="font-mono text-[12px] font-semibold text-netral-800">{{ $req->sourceEntry?->transaction?->transaction_number }}</span>
                                    <div class="text-[11px] text-netral-400">{{ $req->sourceEntry?->entry_date?->format('d/m/Y') }}</div>
                                </td>
                                <td class="px-4 py-2 text-netral-700">{{ $req->reversal_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-2 max-w-xs text-netral-600">{{ \Illuminate\Support\Str::limit($req->reason, 60) }}</td>
                                <td class="px-4 py-2 text-netral-600">
                                    {{ $req->creator?->name }}
                                    @if ($req->submitted_at)
                                        <div class="text-[11px] text-netral-400">{{ $req->submitted_at->format('d/m H:i') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-2 text-[12px]">
                                    @foreach (($req->sourceEntry?->lines ?? collect()) as $line)
                                        <div class="{{ (float)$line->debit > 0 ? '' : 'pl-5 text-netral-500' }}">
                                            {{ $line->account?->name }}: {{ (float)$line->debit > 0 ? 'D '.number_format($line->debit,0,',','.') : 'K '.number_format($line->credit,0,',','.') }}
                                        </div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-2 text-right">
                                    <div class="flex justify-end gap-1">
                                        <button wire:click="approve({{ $req->id }})"
                                                wire:confirm="Setujui jurnal pembalik ini?"
                                                class="rounded-kecil bg-sukses px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-80 transition-colors">
                                            Setujui
                                        </button>
                                        <button wire:click="openReject({{ $req->id }})"
                                                class="rounded-kecil bg-bahaya px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-80 transition-colors">
                                            Tolak
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-[13px] text-netral-400">Tidak ada jurnal pembalik yang menunggu persetujuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-netral-300 px-4 py-3">{{ $pendingReversals->links() }}</div>
        </div>

        {{-- Riwayat --}}
        <h3 class="mb-3 text-[14px] font-semibold text-netral-800">Riwayat Keputusan</h3>
        <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
            <div class="overflow-x-auto">
                <table class="w-full text-[13px]">
                    <thead>
                        <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                            <th class="px-4 py-2.5">Jurnal Asal</th>
                            <th class="px-4 py-2.5">Alasan</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-4 py-2.5">Diputuskan</th>
                            <th class="px-4 py-2.5">Catatan Tolak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($historyReversals as $i => $req)
                            <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }}">
                                <td class="px-4 py-2 font-mono text-[12px] text-netral-700">{{ $req->sourceEntry?->transaction?->transaction_number }}</td>
                                <td class="px-4 py-2 max-w-xs text-netral-600">{{ \Illuminate\Support\Str::limit($req->reason, 50) }}</td>
                                <td class="px-4 py-2">
                                    <span class="inline-flex items-center rounded-lencana px-2 py-0.5 text-[11px] font-medium
                                        {{ $req->isApproved() ? 'bg-sukses-bg text-sukses' : 'bg-bahaya-bg text-bahaya' }}">
                                        {{ $req->isApproved() ? 'Disetujui' : 'Ditolak' }}
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-netral-500 text-[12px]">
                                    {{ $req->reviewer?->name }}<br>
                                    {{ $req->reviewed_at?->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-4 py-2 text-netral-500 text-[12px]">{{ $req->rejection_reason ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-[13px] text-netral-400">Belum ada riwayat keputusan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-netral-300 px-4 py-3">{{ $historyReversals->links() }}</div>
        </div>
    @endif

    {{-- Tab RKAS (placeholder sampai Fase 5a) --}}
    @if ($activeTab === 'rkas')
        <div class="rounded-sedang border border-netral-300 bg-netral-50 px-6 py-10 text-center shadow-menu">
            <x-icon name="document-text" class="mx-auto mb-3 h-10 w-10 text-netral-300" />
            <p class="text-[14px] font-medium text-netral-600">Approval RKAS belum tersedia</p>
            <p class="mt-1 text-[12px] text-netral-400">Fitur RKAS akan tersedia pada Fase 5a.</p>
        </div>
    @endif

    {{-- Modal Tolak --}}
    <x-modal name="reject" title="Tolak Jurnal Pembalik" size="sm">
        <p class="mb-3 text-[13px] text-netral-600">Isi alasan penolakan. Bendahara akan melihat catatan ini.</p>
        <textarea wire:model="rejectionReason" rows="3" placeholder="Alasan penolakan..."
                  class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none"></textarea>
        @error('rejectionReason')<p class="mt-1 text-[12px] text-bahaya">{{ $message }}</p>@enderror
        <div class="mt-4 flex justify-end gap-2">
            <button type="button" @click="open = false"
                    class="rounded-kecil border border-netral-300 px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-50">Batal</button>
            <button wire:click="reject"
                    class="rounded-kecil bg-bahaya px-4 py-2 text-[13px] font-semibold text-white hover:opacity-80">Tolak</button>
        </div>
    </x-modal>
</div>
