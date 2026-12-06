<div>
    {{-- Filter akun & periode --}}
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end">
        <div class="w-full lg:w-72">
            <label class="mb-1 block text-keterangan font-medium text-netral-600">Akun</label>
            <select wire:model.live="accountId"
                    class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500">
                <option value="">Pilih akun</option>
                @foreach ($accounts as $a)
                    <option value="{{ $a->id }}">{{ $a->code }} — {{ $a->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-keterangan font-medium text-netral-600">Dari tanggal</label>
            <input wire:model.live.debounce.300ms="dateFrom" type="date"
                   class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:w-44">
        </div>
        <div>
            <label class="mb-1 block text-keterangan font-medium text-netral-600">Sampai tanggal</label>
            <input wire:model.live.debounce.300ms="dateTo" type="date"
                   class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:w-44">
        </div>
    </div>

    @if ($account === null)
        <div class="rounded-sedang border border-netral-300 bg-white px-6 py-12 text-center shadow-sm">
            <x-icon name="book-open" class="mx-auto h-10 w-10 text-netral-400" />
            <p class="mt-3 text-dasar text-netral-500">Pilih akun untuk melihat mutasi dan saldo buku besarnya.</p>
        </div>
    @else
        {{-- Ringkasan saldo --}}
        <div class="mb-5 grid gap-3 sm:grid-cols-3">
            <div class="rounded-sedang border border-netral-300 bg-white px-4 py-3 shadow-sm">
                <p class="text-keterangan font-medium text-netral-500">Saldo Awal</p>
                <p class="mt-1 text-judul-bagian text-netral-800">Rp {{ number_format((float) $openingBalance, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-sedang border border-netral-300 bg-white px-4 py-3 shadow-sm">
                <p class="text-keterangan font-medium text-netral-500">Mutasi Periode</p>
                <p class="mt-1 text-judul-bagian text-netral-800">D {{ number_format((float) $totalDebit, 0, ',', '.') }} / K {{ number_format((float) $totalCredit, 0, ',', '.') }}</p>
            </div>
            <div class="rounded-sedang border border-utama-300 bg-utama-50 px-4 py-3 shadow-sm">
                <p class="text-keterangan font-medium text-utama-700">Saldo Akhir</p>
                <p class="mt-1 text-judul-bagian text-utama-700">Rp {{ number_format((float) $closingBalance, 0, ',', '.') }}</p>
            </div>
        </div>

        {{-- Tabel buku besar --}}
        <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-netral-300 bg-netral-100 px-4 py-3">
                <p class="text-dasar font-semibold text-netral-800">{{ $account->code }} — {{ $account->name }}</p>
                <p class="text-keterangan text-netral-500">Saldo normal: {{ ucfirst($account->normal_balance) }} · Hanya transaksi posted</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-tabel">
                    <thead class="bg-netral-100 text-left text-keterangan uppercase text-netral-500">
                        <tr>
                            <th class="px-4 py-2.5 font-medium">Tanggal</th>
                            <th class="px-4 py-2.5 font-medium">Nomor Bukti</th>
                            <th class="px-4 py-2.5 font-medium">Keterangan</th>
                            <th class="px-4 py-2.5 text-right font-medium">Debit</th>
                            <th class="px-4 py-2.5 text-right font-medium">Kredit</th>
                            <th class="px-4 py-2.5 text-right font-medium">Saldo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-netral-100">
                        {{-- Baris saldo awal --}}
                        <tr class="bg-netral-50 font-medium">
                            <td colspan="5" class="px-4 py-2.5 text-right text-netral-600">Saldo Awal{{ $dateFrom !== '' ? ' (sebelum '.\Carbon\Carbon::parse($dateFrom)->format('d/m/Y').')' : ' (awal)' }}</td>
                            <td class="px-4 py-2.5 text-right text-netral-800">Rp {{ number_format((float) $openingBalance, 0, ',', '.') }}</td>
                        </tr>
                        @forelse ($rows as $row)
                            <tr class="hover:bg-netral-50">
                                <td class="px-4 py-2.5 text-netral-600">{{ $row->entry_date->format('d/m/Y') }}</td>
                                <td class="px-4 py-2.5 font-medium text-utama-700">
                                    @if ($row->transaction_id)
                                        <a href="{{ route('transactions.show', $row->transaction_id) }}"
                                           class="hover:underline" title="Lihat jurnal sumber">{{ $row->number }}</a>
                                    @else
                                        {{ $row->number ?? '—' }}
                                    @endif
                                </td>
                                <td class="max-w-xs truncate px-4 py-2.5 text-netral-600" title="{{ $row->description }}">{{ $row->description }}</td>
                                <td class="px-4 py-2.5 text-right text-netral-800">{{ (float) $row->debit > 0 ? 'Rp '.number_format((float) $row->debit, 0, ',', '.') : '—' }}</td>
                                <td class="px-4 py-2.5 text-right text-netral-800">{{ (float) $row->credit > 0 ? 'Rp '.number_format((float) $row->credit, 0, ',', '.') : '—' }}</td>
                                <td class="px-4 py-2.5 text-right font-medium text-netral-800">Rp {{ number_format((float) $row->balance, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-dasar text-netral-400">Tidak ada mutasi pada periode ini.</td></tr>
                        @endforelse
                        {{-- Baris saldo akhir --}}
                        <tr class="bg-utama-50 text-tabel font-semibold text-utama-700">
                            <td colspan="3" class="px-4 py-3 text-right">Saldo Akhir</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format((float) $totalDebit, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format((float) $totalCredit, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right">Rp {{ number_format((float) $closingBalance, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
