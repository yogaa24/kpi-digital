<!-- Modal Register User Baru -->
<div class="modal fade" id="modalRegister" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-person-plus-fill me-2"></i>Tambah User Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="namalengkap" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Konfirmasi Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" name="cpassword" required>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">NIK <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="nik" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Departemen <span class="text-danger">*</span></label>
                            <select class="form-select" name="departemen" id="departemen_register" required>
                                <option value="">Pilih Departemen</option>
                                <option value="KEUANGAN & SALES">KEUANGAN & SALES</option>
                                <option value="PURCHASING">PURCHASING</option>
                                <option value="IT">IT</option>
                                <option value="HRD">HRD</option>
                                <option value="LOGISTIC">LOGISTIC</option>
                                <option value="GA">GA</option>
                                <option value="UNIT BISNIS">UNIT BISNIS</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Bagian <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="bagian" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Jabatan <span class="text-danger">*</span></label>
                            <select class="form-select" name="jabatan" id="jabatan_register" required>
                                <option value="">Pilih Jabatan</option>
                                <option value="Direktur">Direktur</option>
                                <option value="Kadep">Kadep</option>
                                <option value="Manager">Manager</option>
                                <option value="Koordinator">Koordinator</option>
                                <option value="Karyawan">Karyawan</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Atasan <span class="text-danger">*</span></label>
                            <select class="form-select" name="atasan" id="atasan_register" required>
                                <option value="">Pilih Atasan</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Penilai <span class="text-danger">*</span></label>
                            <select class="form-select" name="penilai[]" id="penilai_register" multiple size="3" required>
                                <option value="">Pilih Penilai</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status Karyawan <span class="text-danger">*</span></label>
                            <select class="form-select" name="status_karyawan" required>
                                <option value="AKTIF" selected>AKTIF</option>
                                <option value="NONAKTIF">NON AKTIF</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Batal
                    </button>
                    <button type="submit" name="register_user" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i>Tambah User
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// ====== DATA KADEP & MANAGER PER DEPARTEMEN ======
const deptConfig = {
    'GA': {
        kadep: 'Nandang Ernoko',
        managers: ['Nandang Ernoko'],
        penilai: ['Diana Wulandari', 'Nandang Ernoko']
    },
    'HRD': {
        kadep: 'Riza Dwi Fitrianingtyas',
        managers: ['Siwi Mardlatus Syarifah', 'Riza Dwi Fitrianingtyas'],
        penilai: ['Riza Dwi Fitrianingtyas', 'Diana Wulandari']
    },
    'PURCHASING': {
        kadep: 'Arini Dina Yasmin',
        managers: ['Arini Dina Yasmin'],
        penilai: ['Diana Wulandari', 'Arini Dina Yasmin']
    },
    'KEUANGAN & SALES': {
        kadep: 'Vita Ari Puspita',
        managers: [
            'Ahmad Syaiti',
            'Ifa Istifarini',
            'Evi Yulia Purnamasari',
            'Ibnu Sutoro'
        ],
        penilai: ['Vita Ari Puspita', 'Diana Wulandari']
    },
    'LOGISTIC': {
        kadep: 'Kurniawan Pratama Arifin',
        managers: [
            "Mu'amar Kadafi",
            'Ahmad Fauzan'
        ],
        penilai: ['Kurniawan Pratama Arifin', 'Diana Wulandari']
    },
    'UNIT BISNIS': {
        kadep: 'Arfin Indra Cahyadi',
        managers: [
            'Acep Andriyanto',
            'Tri Endang Iswati',
            'Ahmad Muhlisin',
            'Arfin Indra Cahyadi'
        ],
        penilai: ['Arfin Indra Cahyadi', 'Diana Wulandari']
    },
    'IT': {
        kadep: 'Diana Wulandari',
        managers: ['Wahyu Arif Prasetyo'],
        penilai: ['Diana Wulandari']
    }
};

const allKadepList = [
    'Nandang Ernoko',
    'Riza Dwi Fitrianingtyas',
    'Arini Dina Yasmin',
    'Vita Ari Puspita',
    'Kurniawan Pratama Arifin',
    'Arfin Indra Cahyadi',
    'Diana Wulandari'
];

function updateRegisterOptions() {
    const dept = document.getElementById('departemen_register').value;
    const jabatan = document.getElementById('jabatan_register').value;
    const penilaiSelect = document.getElementById('penilai_register');
    const atasanSelect = document.getElementById('atasan_register');

    let atasanItems = ['Pilih Atasan'];
    let penilaiItems = [];

    const cfg = deptConfig[dept];

    if (jabatan === 'Direktur') {
        atasanItems = ['Pilih Atasan', 'Direksi', 'Marsudi'];
        penilaiItems = ['Marsudi'];
    } else if (jabatan === 'Kadep') {
        atasanItems = ['Pilih Atasan', 'Diana Wulandari', 'Marsudi'];
        penilaiItems = ['Marsudi', 'Diana Wulandari'];
    } else if (jabatan === 'Manager') {
        if (cfg) {
            atasanItems = ['Pilih Atasan', cfg.kadep, ...allKadepList.filter(k => k !== cfg.kadep)];
            penilaiItems = cfg.kadep === 'Diana Wulandari' ? ['Marsudi'] : ['Diana Wulandari', cfg.kadep];
        } else {
            atasanItems = ['Pilih Atasan', ...allKadepList];
            penilaiItems = ['Diana Wulandari'];
        }
    } else if (jabatan === 'Koordinator') {
        if (cfg) {
            const combined = [cfg.kadep, ...cfg.managers, ...allKadepList];
            const uniqueList = [...new Set(combined)];
            atasanItems = ['Pilih Atasan', ...uniqueList];
            penilaiItems = cfg.penilai;
        } else {
            atasanItems = ['Pilih Atasan', ...allKadepList];
            penilaiItems = ['Diana Wulandari'];
        }
    } else {
        // Karyawan atau belum pilih jabatan
        if (cfg) {
            atasanItems = ['Pilih Atasan', ...cfg.managers];
            penilaiItems = cfg.penilai;
        }
    }

    renderAtasan(atasanItems, atasanSelect);
    renderPenilai(penilaiItems, penilaiSelect);
}

document.getElementById('departemen_register').addEventListener('change', updateRegisterOptions);
document.getElementById('jabatan_register').addEventListener('change', updateRegisterOptions);

// ====== FUNCTION RENDER OPTION ======
function renderPenilai(items, selectElement) {
    if (!items || items.length === 0) {
        selectElement.innerHTML = '<option value="">Pilih Penilai</option>';
        return;
    }
    let str = "";
    items.forEach((item, index) => {
        const isSelected = index === 0 ? 'selected' : '';
        str += `<option value="${item}" ${isSelected}>${item}</option>`;
    });
    selectElement.innerHTML = str;
}

function renderAtasan(items, selectElement) {
    let str = "";
    items.forEach((item, index) => {
        if (index === 0 && item === 'Pilih Atasan') {
            str += `<option value="">${item}</option>`;
        } else {
            str += `<option value="${item}">${item}</option>`;
        }
    });
    selectElement.innerHTML = str;
}
</script>
