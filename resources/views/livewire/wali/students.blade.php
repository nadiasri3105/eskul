<div>
    @if ($students->isEmpty())
        <div class="rounded-sedang border border-netral-300 bg-white p-10 text-center shadow-menu">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-sedang bg-netral-100">
                <x-icon name="users" class="h-6 w-6 text-netral-400" />
            </div>
            <p class="text-[13px] font-medium text-netral-600">Belum ada siswa terhubung dengan akun Anda.</p>
            <p class="mt-1 text-[12px] text-netral-400">Silakan hubungi pihak sekolah untuk menghubungkan data putra/putri Anda.</p>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($students as $student)
                <div class="rounded-sedang border border-netral-300 bg-white p-5 shadow-menu">
                    <div class="flex items-center gap-3">
                        {{-- Avatar dengan warna aksen kuning E-Skul --}}
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-sedang bg-aksen text-[14px] font-bold text-aksen-teks">
                            {{ strtoupper(mb_substr($student->name, 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-[14px] font-semibold text-netral-900">{{ $student->name }}</p>
                            <p class="text-[12px] text-netral-500">NIS {{ $student->nis }}</p>
                        </div>
                    </div>
                    <dl class="mt-4 space-y-1.5 text-[13px]">
                        <div class="flex justify-between gap-2">
                            <dt class="text-netral-500">Kelas</dt>
                            <dd class="text-netral-800">{{ $student->class?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-netral-500">Jenis Kelamin</dt>
                            <dd class="text-netral-800">{{ $student->genderLabel() }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-netral-500">Tahun Masuk</dt>
                            <dd class="text-netral-800">{{ $student->academicYear?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-netral-500">Telepon</dt>
                            <dd class="text-netral-800">{{ $student->phone ?: '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-netral-500">Status</dt>
                            <dd><x-status-badge :status="$student->status" type="student" /></dd>
                        </div>
                    </dl>
                </div>
            @endforeach
        </div>
    @endif
</div>
