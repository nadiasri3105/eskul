<div>
    @php
        $verification = $payment->verifications->where('status','verified')->first();
        $treasurer = $verification?->verifiedBy;
    @endphp

    {{-- ===== HEADER KWITANSI — identitas SMA Pasundan 4 ===== --}}
    <div class="flex items-center gap-4 border-b-4 border-utama-700 pb-5">
        {{-- Logo E-Skul (PRD F15). Kwitansi berlatar putih — logo langsung tanpa wadah tambahan --}}
        <img src="{{ asset('images/logo-eskul.png') }}"
             alt="Logo E-Skul"
             class="h-16 w-16 shrink-0 object-contain">
        <div>
            <h1 class="text-[18px] font-bold text-utama-700">SMA Pasundan 4 Bandung</h1>
            <p class="text-[12px] text-netral-500">Jl. Kebon Jati No. 30, Bandung · Telp. (022) xxxxxxx</p>
            <p class="text-[11px] text-netral-400">E-Skul — Sistem Informasi SPP</p>
        </div>
    </div>

    {{-- Judul --}}
    <div class="mt-5 text-center">
        <h2 class="text-[16px] font-bold uppercase tracking-widest text-netral-900">Kwitansi Pembayaran</h2>
        <p class="mt-1 text-[12px] text-netral-500">
            No. Kwitansi: <span class="font-mono font-semibold text-netral-800">{{ $payment->transaction_number }}</span>
        </p>
    </div>

    {{-- Garis aksen kuning --}}
    <div class="my-4 h-1 w-16 mx-auto rounded-lencana bg-aksen"></div>

    {{-- Detail pembayaran --}}
    <div class="grid grid-cols-2 gap-x-8 gap-y-3 text-[13px]">
        <div>
            <p class="text-[11px] text-netral-500">Nama Siswa</p>
            <p class="font-semibold text-netral-900">{{ $payment->invoice->student->name }}</p>
        </div>
        <div>
            <p class="text-[11px] text-netral-500">NIS</p>
            <p class="font-semibold text-netral-900 font-mono">{{ $payment->invoice->student->nis }}</p>
        </div>
        <div>
            <p class="text-[11px] text-netral-500">Kelas</p>
            <p class="font-semibold text-netral-900">{{ $payment->invoice->student->class?->name ?? '—' }}</p>
        </div>
        <div>
            <p class="text-[11px] text-netral-500">Tanggal Pembayaran</p>
            <p class="font-semibold text-netral-900">{{ $payment->payment_date->format('d F Y') }}</p>
        </div>
        <div>
            <p class="text-[11px] text-netral-500">Jenis Pembayaran</p>
            <p class="font-semibold text-netral-900">{{ $payment->invoice->paymentType->name }}</p>
        </div>
        <div>
            <p class="text-[11px] text-netral-500">Periode</p>
            <p class="font-semibold text-netral-900">{{ $payment->invoice->period }}</p>
        </div>
        <div>
            <p class="text-[11px] text-netral-500">Metode Pembayaran</p>
            <p class="font-semibold text-netral-900">{{ $payment->methodLabel() }}</p>
        </div>
        <div>
            <p class="text-[11px] text-netral-500">Status</p>
            <x-status-badge status="verified" type="payment" />
        </div>
    </div>

    {{-- Jumlah nominal — teks besar dengan warna aksen --}}
    <div class="mt-6 rounded-sedang border-l-4 border-utama-700 bg-netral-50 p-5" style="font-variant-numeric:tabular-nums">
        <p class="text-[12px] text-netral-500">Jumlah Diterima</p>
        <p class="mt-1 text-[28px] font-bold text-utama-700">Rp {{ number_format($payment->amount,0,',','.') }}</p>
        @if ($payment->notes)
            <p class="mt-2 text-[12px] text-netral-500">Keterangan: {{ $payment->notes }}</p>
        @endif
    </div>

    {{-- Tanda tangan --}}
    <div class="mt-10 flex items-end justify-between">
        <div class="text-[12px] text-netral-500">
            <p>Kwitansi ini sah tanpa tanda tangan basah.</p>
            <p class="mt-1 text-[11px]">Diterbitkan {{ now()->format('d M Y H:i') }}</p>
        </div>
        <div class="text-center">
            <p class="text-[12px] text-netral-500">Diverifikasi oleh,</p>
            <p class="mt-1 text-[13px] font-medium text-netral-700">Bendahara</p>
            <div class="mx-auto mt-12 w-40 border-t border-netral-400"></div>
            <p class="mt-1 text-[13px] font-semibold text-netral-900">{{ $treasurer?->name ?? '—' }}</p>
        </div>
    </div>

    {{-- Stempel lulus --}}
    <div class="mt-6 flex justify-end">
        <div class="rounded-sedang border-2 border-sukses px-4 py-2 text-center">
            <p class="text-[11px] font-bold uppercase tracking-widest text-sukses">LUNAS</p>
        </div>
    </div>
</div>
