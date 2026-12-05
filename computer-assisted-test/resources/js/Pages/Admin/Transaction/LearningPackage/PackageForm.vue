<template>
    <form @submit.prevent="submit" class="row g-3">
        <div class="col-12">
            <label class="form-label fw-semibold">Nama Paket Belajar <span class="text-danger">*</span></label>
            <input type="text" v-model="form.title" class="form-control" :class="{ 'is-invalid': errors.title }" placeholder="Contoh: Paket Lengkap CPNS 2026" required>
            <div v-if="errors.title" class="invalid-feedback">{{ errors.title }}</div>
        </div>

        <div class="col-12">
            <label class="form-label fw-semibold">Cover / Gambar Paket Belajar</label>
            <input type="file" accept="image/*" @change="onFileChange" class="form-control" :class="{ 'is-invalid': errors.thumbnail }">
            <small class="text-muted">Format: JPG, PNG, WEBP (maksimal 2MB). Jika kosong, akan menggunakan cover default.</small>
            <div v-if="errors.thumbnail" class="invalid-feedback">{{ errors.thumbnail }}</div>
            <div v-if="previewUrl || currentThumbnail" class="mt-2">
                <img
                    :src="previewUrl ? previewUrl : `/storage/upload_files/learning_packages/${currentThumbnail}`"
                    alt="Preview Cover"
                    class="rounded border shadow-sm"
                    style="max-height: 160px; object-fit: cover;"
                >
            </div>
        </div>

        <div class="col-12">
            <label class="form-label fw-semibold">Deskripsi</label>
            <textarea v-model="form.description" rows="3" class="form-control" placeholder="Deskripsi singkat mengenai isi dan manfaat paket belajar"></textarea>
        </div>

        <div class="col-md-4">
            <label class="form-label fw-semibold">Harga Normal (Sebelum Diskon) <span class="text-danger">*</span></label>
            <input type="number" min="0" v-model="form.price_before_discount" class="form-control" :class="{ 'is-invalid': errors.price_before_discount }" required>
            <div v-if="errors.price_before_discount" class="invalid-feedback">{{ errors.price_before_discount }}</div>
        </div>

        <div class="col-md-4">
            <label class="form-label fw-semibold">Harga Jual (Setelah Diskon) <span class="text-danger">*</span></label>
            <input type="number" min="0" v-model="form.price_after_discount" class="form-control" :class="{ 'is-invalid': errors.price_after_discount }" required>
            <div v-if="errors.price_after_discount" class="invalid-feedback">{{ errors.price_after_discount }}</div>
        </div>

        <div class="col-md-4">
            <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
            <select v-model="form.is_active" class="form-select">
                <option :value="1">Active</option>
                <option :value="0">Inactive</option>
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-semibold">Tipe Masa Aktif</label>
            <select v-model="form.period_type" class="form-select">
                <option :value="null">Selamanya (Lifetime)</option>
                <option value="day">Harian (Hari)</option>
                <option value="month">Bulanan (Bulan)</option>
            </select>
        </div>

        <div class="col-md-6" v-if="form.period_type">
            <label class="form-label fw-semibold">Durasi Masa Aktif ({{ form.period_type === 'day' ? 'Hari' : 'Bulan' }})</label>
            <input type="number" min="1" v-model="form.active_period" class="form-control" placeholder="Contoh: 12">
        </div>

        <div class="col-12 mt-4">
            <h6 class="fw-bold mb-2">Pilih Akses Konten Dalam Paket Belajar</h6>
            <p class="text-muted small mb-3">Centang item yang bisa diakses user setelah membeli paket belajar ini.</p>

            <div class="row g-3">
                <div class="col-md-6" v-for="section in sections" :key="section.key">
                    <div class="card border h-100 mb-0">
                        <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                            <span class="fw-bold"><i :class="section.icon + ' me-1'"></i> {{ section.label }}</span>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary">{{ form.items[section.key].length }} dipilih</span>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" @click="toggleAll(section.key, filteredOptions(section))">
                                    {{ isAllSelected(section.key, filteredOptions(section)) ? 'Batal Semua' : 'Pilih Semua' }}
                                </button>
                            </div>
                        </div>
                        <div class="p-2 border-bottom bg-white">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-end-0"><i class="bx bx-search text-muted"></i></span>
                                <input
                                    type="text"
                                    v-model="searchMap[section.key]"
                                    class="form-control border-start-0"
                                    :placeholder="`Cari ${section.label.toLowerCase()}...`"
                                >
                            </div>
                        </div>
                        <div class="card-body p-2" style="max-height: 230px; overflow-y: auto;">
                            <div v-if="!filteredOptions(section).length" class="text-muted small text-center py-3">
                                <span v-if="section.options.length">Tidak ada {{ section.label.toLowerCase() }} yang cocok.</span>
                                <span v-else>Belum ada data {{ section.label }}.</span>
                            </div>
                            <div v-for="opt in filteredOptions(section)" :key="opt.id" class="form-check py-1 border-bottom">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    :id="`${section.key}_${opt.id}`"
                                    :value="String(opt.id)"
                                    v-model="form.items[section.key]"
                                >
                                <label class="form-check-label d-flex justify-content-between w-100" :for="`${section.key}_${opt.id}`" style="cursor: pointer;">
                                    <span>{{ opt.title }}</span>
                                    <small v-if="opt.category" class="text-muted ms-2">[{{ opt.category.name }}]</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary px-4">
                <i class="bx bx-save me-1"></i> {{ submitLabel }}
            </button>
            <Link href="/admin/learning-packages" class="btn btn-secondary px-4">Kembali</Link>
        </div>
    </form>
</template>

<script>
import { Link } from '@inertiajs/inertia-vue3';
import { computed, reactive, ref } from 'vue';

export default {
    components: { Link },
    props: {
        form: Object,
        errors: Object,
        currentThumbnail: {
            type: String,
            default: null,
        },
        tryouts: Array,
        exams: Array,
        modules: Array,
        videoModules: Array,
        courses: Array,
        classrooms: Array,
        submitLabel: {
            type: String,
            default: 'Simpan',
        },
    },
    emits: ['submit'],
    setup(props, { emit }) {
        const sections = computed(() => [
            { key: 'tryout', label: 'Tryout', icon: 'bx bx-medal text-info', options: props.tryouts || [] },
            { key: 'exam', label: 'Latihan Soal', icon: 'bx bx-pencil text-primary', options: props.exams || [] },
            { key: 'module', label: 'Modul / Materi', icon: 'bx bx-book-open text-secondary', options: props.modules || [] },
            { key: 'video_module', label: 'Video Belajar', icon: 'bx bx-video text-warning', options: props.videoModules || [] },
            { key: 'course', label: 'Course', icon: 'bx bx-play-circle text-dark', options: props.courses || [] },
            { key: 'classroom', label: 'Live Class', icon: 'bx bx-chalkboard text-success', options: props.classrooms || [] },
        ]);

        const searchMap = reactive({
            tryout: '',
            exam: '',
            module: '',
            video_module: '',
            course: '',
            classroom: '',
        });

        const filteredOptions = (section) => {
            const q = (searchMap[section.key] || '').trim().toLowerCase();
            if (!q) return section.options;
            return section.options.filter(
                (opt) =>
                    opt.title.toLowerCase().includes(q) ||
                    (opt.category && opt.category.name.toLowerCase().includes(q))
            );
        };

        const isAllSelected = (key, options) => {
            if (!options.length) return false;
            const selected = new Set(props.form.items[key]);
            return options.every((opt) => selected.has(String(opt.id)));
        };

        const toggleAll = (key, options) => {
            if (!options.length) return;
            const visibleIds = options.map((opt) => String(opt.id));
            if (isAllSelected(key, options)) {
                const visibleSet = new Set(visibleIds);
                props.form.items[key] = props.form.items[key].filter((id) => !visibleSet.has(id));
            } else {
                props.form.items[key] = Array.from(new Set([...props.form.items[key], ...visibleIds]));
            }
        };

        const previewUrl = ref(null);

        const onFileChange = (e) => {
            const file = e.target.files[0] || null;
            props.form.thumbnail = file;
            previewUrl.value = file ? URL.createObjectURL(file) : null;
        };

        const submit = () => emit('submit');

        return { sections, searchMap, filteredOptions, isAllSelected, toggleAll, previewUrl, onFileChange, submit };
    },
};
</script>
