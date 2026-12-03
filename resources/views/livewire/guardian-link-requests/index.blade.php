<div>
    {{-- Filter status --}}
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <select wire:model.live="filterStatus"
                class="rounded-kecil border border-netral-500 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none">
            <option value="pending">Menunggu Verifikasi ({{ $pendingCount }})</option>
            <option value="approved">Disetujui</option>
            <option value="rejected">Ditolak</option>
            <option value="">Semua</option>
        </select>
    </div>

    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-menu">
        <div class="overflow-x-auto">
            <table class="w-full text-[13px]">
                <thead>
                    <tr class="bg-utama-700 text-left text-[11px] font-semibold uppercase tracking-wide text-white">
                        <th class="px-4 py-2.5">Orang Tua/Wali</th>
                        <th class="px-4 py-2.5">No. Telepon</th>
                        <th class="px-4 py-2.5">Siswa</th>
                        <th class="px-4 py-2.5">Kelas</th>
                        <th class="px-4 py-2.5">Didaftarkan</th>
                        <th class="px-4 py-2.5">Status</th>
                        <th class="px-4 py-2.5">Catatan</th>
                        <th class="px-4 py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $i => $req)
                        <tr class="{{ $i % 2 === 0 ? 'bg-white' : 'bg-netral-50' }} hover:bg-utama-50 transition-colors" style="height:36px">
                            <td class="px-4 py-2">
                                <div class="font-medium text-netral-800">{{ $req->guardian->user->name ?? '—' }}</div>
                                <div class="text-[11px] text-netral-400">{{ $req->guardian->user->email ?? '' }}</div>
                            </td>
                            <td class="px-4 py-2 text-netral-600">{{ $req->guardian->phone ?? '—' }}</td>
                            <td class="px-4 py-2 font-medium text-netral-800">{{ $req->student->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-netral-600">{{ $req->student->class?->name ?? '—' }}</td>
                            <td class="px-4 py-2 text-netral-500">{{ $req->created_at->format('d M Y H:i') }}</td>
                            <td class="px-4 py-2">
                                @if ($req->status === 'pending')
                                    <span class="inline-flex items-center rounded-lencana bg-peringatan-bg px-2 py-0.5 text-[11px] font-medium text-peringatan">Menunggu</span>
                                @elseif ($req->status === 'approved')
                                    <span class="inline-flex items-center rounded-lencana bg-sukses-bg px-2 py-0.5 text-[11px] font-medium text-sukses">Disetujui</span>
                                @else
                                    <span class="inline-flex items-center rounded-lencana bg-bahaya-bg px-2 py-0.5 text-[11px] font-medium text-bahaya">Ditolak</span>
                                @endif
                            </td>
                            <td class="max-w-xs px-4 py-2 text-[12px] text-netral-500">
                                @if ($req->notes)
                                    <span title="{{ $req->notes }}">{{ Str::limit($req->notes, 50) }}</span>
                                @elseif ($req->reviewer)
                                    <span class="text-netral-400">oleh {{ $req->reviewer->name }} · {{ $req->reviewed_at?->format('d M Y') }}</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-2 text-right">
                                @if ($req->status === 'pending')
                                    <div class="flex justify-end gap-1.5">
                                        <button wire:click="approve({{ $req->id }})"
                                                wire:confirm="Setujui penautan wali {{ $req->guardian->user->name ?? '' }} dengan siswa {{ $req->student->name ?? '' }}?"
                                                class="rounded-kecil bg-sukses px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-90 transition-opacity">
                                            Setujui
                                        </button>
                                        <button wire:click="openReject({{ $req->id }})"
                                                class="rounded-kecil border border-bahaya bg-white px-2.5 py-1 text-[11px] font-semibold text-bahaya hover:bg-bahaya-bg transition-colors">
                                            Tolak
                                        </button>
                                    </div>
                                @else
                                    <span class="text-[12px] text-netral-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-[13px] text-netral-400">
                                Tidak ada permintaan penautan dengan status ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-300 px-4 py-3">{{ $requests->links() }}</div>
    </div>

    {{-- Modal tolak --}}
    <x-modal name="reject" title="Tolak Permintaan Penautan" size="md">
        <form wire:submit="reject" class="space-y-4">
            <div class="flex items-start gap-2 rounded-sedang border-l-4 border-peringatan bg-peringatan-bg px-4 py-3 text-[13px] text-peringatan">
                <x-icon name="exclamation" class="mt-0.5 h-4 w-4 shrink-0" />
                <span>Orang Tua/Wali tidak akan dapat melihat data siswa tersebut. Alasan akan tercatat.</span>
            </div>
            <div>
                <label class="mb-1 block text-[13px] font-medium text-netral-800">
                    Alasan Penolakan <span class="text-bahaya">*</span>
                </label>
                <textarea wire:model="rejectionNotes" rows="3"
                          class="block w-full rounded-kecil border border-netral-500 px-3 py-2 text-[13px] focus:border-2 focus:border-informasi focus:outline-none"
                          placeholder="Contoh: Data siswa tidak ditemukan atau nomor telepon tidak sesuai."></textarea>
                @error('rejectionNotes')
                    <p class="mt-1 flex items-center gap-1 text-[12px] text-bahaya">
                        <x-icon name="exclamation" class="h-3.5 w-3.5" /> {{ $message }}
                    </p>
                @enderror
            </div>
            <div class="flex justify-end gap-2">
                <button type="button" @click="open = false"
                        class="rounded-kecil border border-netral-300 bg-white px-4 py-2 text-[13px] font-medium text-netral-700 hover:bg-netral-100 transition-colors">
                    Batal
                </button>
                <button type="submit"
                        class="rounded-kecil bg-bahaya px-4 py-2 text-[13px] font-semibold text-white hover:opacity-90 transition-opacity">
                    Tolak Permintaan
                </button>
            </div>
        </form>
    </x-modal>
</div>
