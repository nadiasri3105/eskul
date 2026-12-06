<div>
    {{-- Filter & aksi utama --}}
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
            <div class="relative w-full sm:w-56">
                <span class="absolute inset-y-0 left-3 flex items-center text-netral-400"><x-icon name="search" class="h-4 w-4" /></span>
                <input wire:model.live.debounce.300ms="search" type="search" placeholder="Cari nomor atau keterangan..."
                       class="w-full rounded-sedang border-netral-300 pl-9 pr-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500">
            </div>
            <select wire:model.live="filterStatus"
                    class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:w-36">
                <option value="">Semua Status</option>
                <option value="draft">Draft</option>
                <option value="posted">Posted</option>
            </select>
            <select wire:model.live="filterType"
                    class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:w-40">
                <option value="">Semua Jenis</option>
                <option value="umum">Umum</option>
                <option value="spp_tunai">SPP Tunai</option>
                <option value="spp_transfer">SPP Transfer</option>
            </select>
            <input wire:model.live.debounce.300ms="dateFrom" type="date" title="Periode dari"
                   class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:w-40">
            <span class="hidden items-center text-netral-400 sm:flex">s/d</span>
            <input wire:model.live.debounce.300ms="dateTo" type="date" title="Periode sampai"
                   class="w-full rounded-sedang border-netral-300 px-3 py-2 text-dasar shadow-sm focus:border-utama-500 focus:ring-utama-500 sm:w-40">
        </div>
        <button wire:click="create" class="inline-flex items-center justify-center gap-2 rounded-sedang bg-utama-500 px-4 py-2 text-dasar font-semibold text-white shadow-sm hover:bg-utama-700">
            <x-icon name="plus" class="h-4 w-4" /> Tambah Transaksi
        </button>
    </div>

    {{-- Daftar transaksi --}}
    <div class="overflow-hidden rounded-sedang border border-netral-300 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-tabel">
                <thead class="bg-netral-100 text-left text-keterangan uppercase text-netral-500">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nomor Bukti</th>
                        <th class="px-4 py-3 font-medium">Jenis</th>
                        <th class="px-4 py-3 font-medium">Tanggal</th>
                        <th class="px-4 py-3 font-medium">Keterangan</th>
                        <th class="px-4 py-3 font-medium">Akun Debit</th>
                        <th class="px-4 py-3 font-medium">Akun Kredit</th>
                        <th class="px-4 py-3 text-right font-medium">Nominal</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-netral-100">
                    @forelse ($transactions as $transaction)
                        <tr class="hover:bg-netral-50">
                            <td class="px-4 py-3 font-medium text-netral-800">{{ $transaction->transaction_number }}</td>
                            <td class="px-4 py-3">
                                @if ($transaction->isSpp())
                                    <span class="inline-flex items-center rounded-lencana bg-utama-50 px-2.5 py-0.5 text-keterangan font-medium text-utama-700">{{ $transaction->typeLabel() }}</span>
                                @elseif ($transaction->transaction_type === 'koreksi')
                                    <span class="inline-flex items-center rounded-lencana bg-peringatan-bg px-2.5 py-0.5 text-keterangan font-medium text-peringatan">{{ $transaction->typeLabel() }}</span>
                                @else
                                    <span class="inline-flex items-center rounded-lencana bg-netral-100 px-2.5 py-0.5 text-keterangan font-medium text-netral-600">Umum</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-netral-600">{{ $transaction->transaction_date->format('d/m/Y') }}</td>
                            <td class="max-w-xs truncate px-4 py-3 text-netral-600" title="{{ $transaction->description }}">{{ $transaction->description }}</td>
                            <td class="px-4 py-3 text-netral-600">{{ $transaction->debitAccount?->code }} {{ $transaction->debitAccount?->name }}</td>
                            <td class="px-4 py-3 text-netral-600">{{ $transaction->creditAccount?->code }} {{ $transaction->creditAccount?->name }}</td>
                            <td class="px-4 py-3 text-right font-medium text-netral-800">Rp {{ number_format((float) $transaction->amount, 0, ',', '.') }}</td>
                            <td class="px-4 py-3">
                                @if ($transaction->status === \App\Enums\TransactionStatus::Posted)
                                    <span class="inline-flex items-center rounded-lencana bg-sukses-bg px-2.5 py-0.5 text-keterangan font-medium text-sukses">Posted</span>
                                @else
                                    <span class="inline-flex items-center rounded-lencana bg-peringatan-bg px-2.5 py-0.5 text-keterangan font-medium text-peringatan">Draft</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-1">
                                    @if ($transaction->status === \App\Enums\TransactionStatus::Draft && ! ($transaction->isSpp() && $transaction->payment_id !== null))
                                        <button wire:click="edit({{ $transaction->id }})" class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700" title="Ubah draft"><x-icon name="pencil" class="h-4 w-4" /></button>
                                        <button wire:click="confirmPost({{ $transaction->id }})" class="rounded-kecil p-1.5 text-sukses hover:bg-sukses-bg" title="Posting ke jurnal"><x-icon name="check" class="h-4 w-4" /></button>
                                        <button wire:click="confirmDelete({{ $transaction->id }})" class="rounded-kecil p-1.5 text-netral-500 hover:bg-bahaya-bg hover:text-bahaya" title="Hapus draft"><x-icon name="trash" class="h-4 w-4" /></button>
                                    @elseif ($transaction->isSpp() && $transaction->payment_id !== null)
                                        {{-- Transaksi SPP otomatis: read-only, tidak ada tombol ubah/hapus. --}}
                                        <span class="inline-flex items-center gap-1 text-keterangan text-netral-400" title="Pembatalan pembayaran SPP akan tersedia pada pembaruan berikutnya">
                                            <x-icon name="shield" class="h-4 w-4" /> SPP
                                        </span>
                                    @else
                                        <a href="{{ route('transactions.show', $transaction) }}" class="rounded-kecil p-1.5 text-netral-500 hover:bg-utama-50 hover:text-utama-700" title="Detail transaksi, riwayat koreksi, dan ajukan koreksi">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @if (! $transaction->corrections()->where('status', \App\Enums\CorrectionStatus::Diajukan->value)->exists())
                                            <a href="{{ route('transactions.show', $transaction) }}" class="rounded-kecil p-1.5 text-utama-500 hover:bg-utama-50 hover:text-utama-700" title="Ajukan koreksi ke Kepala Sekolah">
                                                <x-icon name="pencil-square" class="h-4 w-4" />
                                            </a>
                                        @else
                                            <span class="inline-flex items-center gap-1 text-keterangan text-peringatan" title="Masih ada pengajuan koreksi yang menunggu persetujuan">
                                                <x-icon name="clock" class="h-4 w-4" /> Koreksi
                                            </span>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-10 text-center text-dasar text-netral-400">Belum ada transaksi yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-netral-100 px-4 py-3">{{ $transactions->links() }}</div>
    </div>

    {{-- Modal form tambah/ubah draft --}}
    <x-modal name="form" :title="$editingId ? 'Ubah Draft Transaksi' : 'Tambah Transaksi'" size="2xl">
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="mb-1 block text-dasar font-medium text-netral-800">Jenis</label>
                <select wire:model.live="flow"
                        class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                    <option value="penerimaan">Penerimaan</option>
                    <option value="pengeluaran">Pengeluaran</option>
                    <option value="spp_tunai">Pembayaran SPP Tunai</option>
                </select>
                <p class="mt-1 text-keterangan text-netral-500">
                    @if ($flow === 'spp_tunai') Pilih kelas, siswa, tagihan, dan isi nominal. @else Jenis hanya membantu menyarankan akun; bisa diganti bebas. @endif
                </p>
            </div>

            @if ($flow === 'spp_tunai')
                {{-- Form SPP Tunai --}}
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-dasar font-medium text-netral-800">Kelas <span class="text-utama-500">*</span></label>
                        <select wire:model.live="sppClassId"
                                class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                            <option value="">— Pilih Kelas —</option>
                            @foreach ($sppClasses as $class)
                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                            @endforeach
                        </select>
                        @error('sppClassId')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-dasar font-medium text-netral-800">Siswa <span class="text-utama-500">*</span></label>
                        <select wire:model.live="sppStudentId"
                                class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500"
                                @if(! $sppClassId) disabled @endif>
                            <option value="">— Pilih Siswa —</option>
                            @foreach ($sppStudents as $student)
                                <option value="{{ $student->id }}">{{ $student->name }}</option>
                            @endforeach
                        </select>
                        @error('sppStudentId')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-dasar font-medium text-netral-800">Tagihan <span class="text-utama-500">*</span></label>
                        <select wire:model.live="sppInvoiceId"
                                class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500"
                                @if(! $sppStudentId) disabled @endif>
                            <option value="">— Pilih Tagihan —</option>
                            @foreach ($sppInvoices as $inv)
                                <option value="{{ $inv->id }}">{{ $inv->invoice_number }} — {{ $inv->paymentType->name }} / {{ $inv->period }} (Sisa: Rp {{ number_format($inv->remaining_amount,0,',','.') }})</option>
                            @endforeach
                        </select>
                        @error('sppInvoiceId')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-dasar font-medium text-netral-800">Nominal (Rp) <span class="text-utama-500">*</span></label>
                        <input wire:model="sppAmount" type="number" step="0.01" min="0"
                               placeholder="{{ $sppRemaining ? 'Sisa: Rp '.$sppRemaining : 'Masukkan nominal' }}"
                               class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                        @if ($sppRemaining)
                            <p class="mt-1 text-keterangan text-netral-500">Sisa tagihan: Rp {{ $sppRemaining }}. Boleh sebagian.</p>
                        @endif
                        @error('sppAmount')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-dasar font-medium text-netral-800">Tanggal <span class="text-utama-500">*</span></label>
                        <input wire:model="transaction_date" type="date"
                               class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                        @error('transaction_date')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-dasar font-medium text-netral-800">Akun Debit <span class="text-utama-500">*</span></label>
                        <select wire:model="debit_account_id"
                                class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                            <option value="">Pilih akun debit (default: Kas)</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('debit_account_id')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-dasar font-medium text-netral-800">Akun Kredit <span class="text-utama-500">*</span></label>
                        <select wire:model="credit_account_id"
                                class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                            <option value="">Pilih akun kredit (default: Pendapatan SPP)</option>
                            @foreach ($accounts as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </select>
                        @error('credit_account_id')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="open = false" class="rounded-sedang border border-netral-300 px-4 py-2 text-dasar font-medium text-netral-700 hover:bg-netral-100">Batal</button>
                    <button type="button" wire:click="saveSppCash" class="inline-flex items-center gap-2 rounded-sedang bg-utama-500 px-4 py-2 text-dasar font-semibold text-white hover:bg-utama-700" wire:loading.attr="disabled">
                        Simpan Draft SPP
                    </button>
                </div>
            @else
                {{-- Form Penerimaan / Pengeluaran --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-dasar font-medium text-netral-800">Tanggal <span class="text-utama-500">*</span></label>
                    <input wire:model="transaction_date" type="date"
                           class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                    @error('transaction_date')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-dasar font-medium text-netral-800">Nominal (Rp) <span class="text-utama-500">*</span></label>
                    <input wire:model="amount" type="number" step="0.01" min="0" placeholder="mis. 150000"
                           class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                    @error('amount')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="mb-1 block text-dasar font-medium text-netral-800">Keterangan <span class="text-utama-500">*</span></label>
                <textarea wire:model="description" rows="2" placeholder="Keterangan transaksi"
                          class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500"></textarea>
                @error('description')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-dasar font-medium text-netral-800">Akun Debit <span class="text-utama-500">*</span></label>
                    <select wire:model="debit_account_id"
                            class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                        <option value="">Pilih akun debit</option>
                        <optgroup label="Disarankan">
                            @foreach ($accounts->where('type', in_array('aset', $suggestedDebitTypes) ? 'aset' : 'beban') as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Akun Lainnya">
                            @foreach ($accounts->where('type', '!=', in_array('aset', $suggestedDebitTypes) ? 'aset' : 'beban') as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                    @error('debit_account_id')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="mb-1 block text-dasar font-medium text-netral-800">Akun Kredit <span class="text-utama-500">*</span></label>
                    <select wire:model="credit_account_id"
                            class="block w-full rounded-sedang border-netral-300 shadow-sm focus:border-utama-500 focus:ring-utama-500">
                        <option value="">Pilih akun kredit</option>
                        <optgroup label="Disarankan">
                            @foreach ($accounts->where('type', in_array('pendapatan', $suggestedCreditTypes) ? 'pendapatan' : 'aset') as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Akun Lainnya">
                            @foreach ($accounts->where('type', '!=', in_array('pendapatan', $suggestedCreditTypes) ? 'pendapatan' : 'aset') as $account)
                                <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                    @error('credit_account_id')<p class="mt-1 text-dasar text-bahaya">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" @click="open = false" class="rounded-sedang border border-netral-300 px-4 py-2 text-dasar font-medium text-netral-700 hover:bg-netral-100">Batal</button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-sedang bg-utama-500 px-4 py-2 text-dasar font-semibold text-white hover:bg-utama-700" wire:loading.attr="disabled">
                    {{ $editingId ? 'Simpan Perubahan' : 'Simpan Draft' }}
                </button>
            </div>
            @endif
        </form>
    </x-modal>

    {{-- Modal hapus draft --}}
    <x-modal name="delete" title="Hapus Draft Transaksi" size="sm">
        <p class="text-dasar text-netral-600">Yakin ingin menghapus draft transaksi ini? Tindakan ini tidak dapat dibatalkan. Transaksi yang sudah diposting tidak dapat dihapus.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="open = false" class="rounded-sedang border border-netral-300 px-4 py-2 text-dasar font-medium text-netral-700 hover:bg-netral-100">Batal</button>
            <button wire:click="destroy" class="rounded-sedang bg-bahaya px-4 py-2 text-dasar font-semibold text-white hover:opacity-90">Hapus</button>
        </div>
    </x-modal>

    {{-- Modal posting --}}
    <x-modal name="post" title="Posting Transaksi" size="sm">
        <p class="text-dasar text-netral-600">Posting akan mencatat transaksi ini ke Jurnal Umum dan menguncinya sehingga tidak dapat diubah atau dihapus lagi. Lanjutkan?</p>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" @click="open = false" class="rounded-sedang border border-netral-300 px-4 py-2 text-dasar font-medium text-netral-700 hover:bg-netral-100">Batal</button>
            <button wire:click="post" class="inline-flex items-center gap-2 rounded-sedang bg-sukses px-4 py-2 text-dasar font-semibold text-white hover:opacity-90">
                <x-icon name="check" class="h-4 w-4" /> Posting
            </button>
        </div>
    </x-modal>
</div>
