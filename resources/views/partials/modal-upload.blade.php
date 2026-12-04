<div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="uploadTitle"><i class="bi bi-cloud-arrow-up me-2"></i>Unggah dokumen PBT</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <form id="formUpload" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="lbl">File dokumen (PDF atau gambar, maks. 5 MB)</label>
                        <input type="file" class="form-control" name="file" id="filePBT" accept="application/pdf, image/*" required>
                    </div>
                    <div id="previewContainer"><iframe id="pdfPreview" title="Pratinjau dokumen"></iframe></div>
                     <div class="row g-3 mb-3">
                        <div class="col-md-6"><label class="lbl">Nomor PBT</label><input type="text" class="form-control" name="nomor" required></div>
                        <div class="col-md-6"><label class="lbl">Tahun</label><input type="number" class="form-control" name="tahun" required></div>
                        <div class="col-md-6"><label class="lbl">Kecamatan</label><input type="text" class="form-control" name="kecamatan" required></div>
                        <div class="col-md-6"><label class="lbl">Kelurahan</label><input type="text" class="form-control" name="kelurahan" required></div>
                    </div>
                    <button type="submit" class="btn-gold w-100 py-3" id="btnSubmit"><i class="bi bi-upload me-2"></i>Simpan berkas</button>
                </form>
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
    $('#filePBT').on('change', function (e) {
        const file = e.target.files[0];
        if (file) { $('#pdfPreview').attr('src', URL.createObjectURL(file)); $('#previewContainer').slideDown(); }
        else { $('#previewContainer').slideUp(); }
    });
    $('#formUpload').on('submit', function (e) {
        e.preventDefault();
        $('#btnSubmit').html('<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...').prop('disabled', true);
        fetch("{{ route('arsip.upload') }}", { method: 'POST', body: new FormData(this), headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json().then(d => ({ status: r.status, body: d })))
        .then(res => {
            if (res.status === 200) { Swal.fire({ title: 'Berkas tersimpan', text: 'Dokumen PBT berhasil diunggah.', icon: 'success' }).then(() => location.reload()); }
            else { Swal.fire({ title: 'Gagal menyimpan', text: res.body.message, icon: 'error' }); $('#btnSubmit').html('<i class="bi bi-upload me-2"></i>Simpan berkas').prop('disabled', false); }
        });
    });
</script>
@endpush
