<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit data dokumen</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body">
            <form id="formEdit" enctype="multipart/form-data">
                @csrf
                <input type="hidden" id="edit_id">
                <div class="row g-3 mb-3">
                    <div class="col-md-6"><label class="lbl">Nomor PBT</label><input type="text" class="form-control" id="edit_nomor" name="nomor" required></div>
                    <div class="col-md-6"><label class="lbl">Tahun</label><input type="number" class="form-control" id="edit_tahun" name="tahun" required></div>
                    <div class="col-md-6"><label class="lbl">Kecamatan</label><input type="text" class="form-control" id="edit_kecamatan" name="kecamatan" required></div>
                    <div class="col-md-6"><label class="lbl">Kelurahan</label><input type="text" class="form-control" id="edit_kelurahan" name="kelurahan" required></div>
                </div>
                <div class="mb-3">
                    <label class="lbl">Ganti file dokumen <span class="text-secondary fw-normal">(opsional, PDF atau gambar, maks. 5 MB)</span></label>
                    <input type="file" class="form-control" name="file" id="edit_file" accept="application/pdf, image/*">
                    <div class="small mt-2"><i class="bi bi-paperclip me-1"></i>Berkas saat ini: <a href="#" id="edit_lihat" target="_blank" rel="noopener">lihat berkas</a>. Kosongkan jika tidak ingin mengganti.</div>
                </div>
                <div id="editPreviewContainer" style="display:none" class="mb-3"><iframe id="editPreview" title="Pratinjau berkas baru" style="width:100%;height:320px;border:1.5px solid var(--line);border-radius:10px"></iframe></div>
                <button type="submit" class="btn-gold w-100 py-3" id="btnEditSimpan">Simpan perubahan</button>
            </form>
        </div>
    </div></div>
</div>
@push('scripts')
<script>
    $(document).on('click', '.btn-edit-pbt', function () {
        const d = $(this).data();
        $('#edit_id').val(d.id); $('#edit_nomor').val(d.nomor); $('#edit_tahun').val(d.tahun);
        $('#edit_kecamatan').val(d.kecamatan); $('#edit_kelurahan').val(d.kelurahan);
        $('#edit_file').val(''); $('#editPreviewContainer').hide(); $('#editPreview').attr('src', 'about:blank');
        $('#edit_lihat').attr('href', "{{ url('/pegawai/view-arsip') }}/" + d.id + '?v=' + Date.now());
        $('#editModal').modal('show');
    });
    $('#edit_file').on('change', function (e) {
        const file = e.target.files[0];
        if (!file) { $('#editPreviewContainer').hide(); return; }
        if (file.size > 5 * 1024 * 1024) {
            Swal.fire('Berkas terlalu besar', 'Ukuran berkas maksimal 5 MB.', 'warning');
            $(this).val(''); $('#editPreviewContainer').hide(); return;
        }
        $('#editPreview').attr('src', URL.createObjectURL(file)); $('#editPreviewContainer').slideDown();
    });
    $('#formEdit').on('submit', function (e) {
        e.preventDefault();
        const $btn = $('#btnEditSimpan').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...');
        fetch("{{ url('/pegawai/edit') }}/" + $('#edit_id').val(), { method: 'POST', body: new FormData(this), headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
        .then(r => r.json().then(d => ({ status: r.status, body: d })))
        .then(res => {
            if (res.status === 200) Swal.fire('Tersimpan', res.body.message || 'Data diperbarui.', 'success').then(() => location.reload());
            else { Swal.fire('Gagal', res.body.message || 'Terjadi kesalahan.', 'error'); $btn.prop('disabled', false).text('Simpan perubahan'); }
        })
        .catch(() => { Swal.fire('Gagal', 'Tidak dapat terhubung ke server.', 'error'); $btn.prop('disabled', false).text('Simpan perubahan'); });
    });
</script>
@endpush
