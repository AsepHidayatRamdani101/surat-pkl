@extends('adminlte::page')

@section('title', 'Jadwal Bimbingan')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <div>
            <h1 class="m-0">Jadwal Bimbingan</h1>
            <small class="text-muted">{{ $period->nama }} · {{ $pembimbing->nama_pembimbing }}</small>
        </div>
        <button class="btn btn-primary mt-2 mt-md-0" data-toggle="modal" data-target="#modalSlot">
            <i class="fas fa-calendar-plus mr-1"></i>Buka Jadwal
        </button>
    </div>
@endsection

@section('content')
<div class="container-fluid pt-3">
    @include('bimbingan.partials.alerts')
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="fas fa-calendar-alt text-primary mr-1"></i>Jadwal Saya</h5>
            <form class="form-inline">
                <select name="status" class="form-control form-control-sm mr-2">
                    <option value="">Semua status</option>
                    <option value="terbuka" @selected(request('status') === 'terbuka')>Terbuka</option>
                    <option value="penuh" @selected(request('status') === 'penuh')>Penuh</option>
                </select>
                <button class="btn btn-sm btn-outline-secondary">Filter</button>
            </form>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Tanggal</th><th>Waktu</th><th>Kuota</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                    <tbody>
                    @forelse($slots as $slot)
                        @php($terisi = $slot->bookings->whereIn('status', ['terpilih', 'selesai'])->count())
                        <tr>
                            <td>{{ $slot->tanggal->translatedFormat('d F Y') }}</td>
                            <td>{{ substr($slot->jam_mulai, 0, 5) }}–{{ substr($slot->jam_selesai, 0, 5) }}</td>
                            <td>{{ $terisi }}/{{ $slot->kuota }}</td>
                            <td><span class="badge badge-{{ $slot->status === 'terbuka' ? 'success' : 'warning' }}">{{ ucfirst($slot->status) }}</span></td>
                            <td class="text-right text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-warning btn-edit-slot"
                                    data-id="{{ $slot->id }}"
                                    data-tanggal="{{ $slot->tanggal->format('Y-m-d') }}"
                                    data-mulai="{{ substr($slot->jam_mulai, 0, 5) }}"
                                    data-selesai="{{ substr($slot->jam_selesai, 0, 5) }}"
                                    data-kuota="{{ $slot->kuota }}"
                                    data-terisi="{{ $terisi }}"
                                    data-catatan="{{ $slot->catatan }}">
                                    <i class="fas fa-edit mr-1"></i>Edit
                                </button>
                                <a class="btn btn-sm btn-outline-primary" href="{{ route('bimbingan.slot.students', $slot) }}">
                                    <i class="fas fa-users mr-1"></i>Siswa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada jadwal bimbingan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer">{{ $slots->links() }}</div>
    </div>
</div>

<div class="modal fade" id="modalSlot" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('bimbingan.slot.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Buka Jadwal Bimbingan</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" class="form-control" required value="{{ old('tanggal') }}"></div>
                <div class="row">
                    <div class="col-6 form-group"><label>Jam mulai</label><input type="time" name="jam_mulai" class="form-control" required value="{{ old('jam_mulai') }}"></div>
                    <div class="col-6 form-group"><label>Jam selesai</label><input type="time" name="jam_selesai" class="form-control" required value="{{ old('jam_selesai') }}"></div>
                </div>
                <div class="form-group"><label>Kuota siswa</label><input type="number" name="kuota" class="form-control" min="1" max="200" required value="{{ old('kuota') }}"></div>
                <div class="form-group"><label>Catatan <small class="text-muted">(opsional)</small></label><textarea name="catatan" class="form-control" rows="3">{{ old('catatan') }}</textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan Jadwal</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="modalEditSlot" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="" class="modal-content" id="formEditSlot">
            @csrf
            @method('PUT')
            <input type="hidden" name="editing_slot" value="">
            <div class="modal-header"><h5 class="modal-title">Edit Jadwal Bimbingan</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="form-group"><label>Tanggal</label><input type="date" name="tanggal" class="form-control" required></div>
                <div class="row">
                    <div class="col-6 form-group"><label>Jam mulai</label><input type="time" name="jam_mulai" class="form-control" required></div>
                    <div class="col-6 form-group"><label>Jam selesai</label><input type="time" name="jam_selesai" class="form-control" required></div>
                </div>
                <div class="form-group">
                    <label>Kuota siswa</label>
                    <input type="number" name="kuota" class="form-control" min="1" max="200" required>
                    <small class="form-text text-muted" id="editQuotaHelp"></small>
                </div>
                <div class="form-group"><label>Catatan <small class="text-muted">(opsional)</small></label><textarea name="catatan" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button class="btn btn-warning">Simpan Perubahan</button></div>
        </form>
    </div>
</div>
@endsection

@section('js')
<script>
    $(function () {
        $('.btn-edit-slot').on('click', function () {
            const button = $(this);
            const form = $('#formEditSlot');
            form.attr('action', @json(url('/bimbingan/slot')) + '/' + button.data('id'));
            form.find('[name="editing_slot"]').val(button.data('id'));
            form.find('[name="tanggal"]').val(button.data('tanggal'));
            form.find('[name="jam_mulai"]').val(button.data('mulai'));
            form.find('[name="jam_selesai"]').val(button.data('selesai'));
            form.find('[name="kuota"]').val(button.data('kuota')).attr('min', Math.max(1, Number(button.data('terisi'))));
            form.find('[name="catatan"]').val(button.attr('data-catatan'));
            $('#editQuotaHelp').text('Saat ini ada ' + button.data('terisi') + ' siswa terdaftar.');
            $('#modalEditSlot').modal('show');
        });

        @if(old('editing_slot'))
            const oldEdit = {
                id: @json(old('editing_slot')),
                tanggal: @json(old('tanggal')),
                jam_mulai: @json(old('jam_mulai')),
                jam_selesai: @json(old('jam_selesai')),
                kuota: @json(old('kuota')),
                catatan: @json(old('catatan'))
            };
            const oldForm = $('#formEditSlot');
            oldForm.attr('action', @json(url('/bimbingan/slot')) + '/' + oldEdit.id);
            oldForm.find('[name="editing_slot"]').val(oldEdit.id);
            oldForm.find('[name="tanggal"]').val(oldEdit.tanggal);
            oldForm.find('[name="jam_mulai"]').val(oldEdit.jam_mulai);
            oldForm.find('[name="jam_selesai"]').val(oldEdit.jam_selesai);
            oldForm.find('[name="kuota"]').val(oldEdit.kuota);
            oldForm.find('[name="catatan"]').val(oldEdit.catatan);
            $('#modalEditSlot').modal('show');
        @endif
    });
</script>
@endsection
