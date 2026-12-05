<template>
    <Head>
        <title>{{ $page.props.setting.app_name ?? 'Atur Setting Terlebih Dahulu' }} - Semua Paket Belajar</title>
    </Head>
    <div class="page-wrapper">
        <div class="page-content learning-package-page">
            <!-- Header -->
            <div class="mb-4">
                <h4 class="fw-bold text-dark mb-1 d-flex align-items-center gap-2">
                    <span>Semua Paket Belajar</span>
                </h4>
                <p class="text-muted mb-0 small">Tersedia {{ learningPackages.length }} paket belajar</p>
            </div>

            <!-- Filter Bar (3 dropdowns + full-width search) -->
            <div class="row g-3 mb-3">
                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Program / Isi Paket</label>
                    <select v-model="filterContent" class="form-select filter-control">
                        <option value="all">Semua ({{ learningPackages.length }})</option>
                        <option value="tryout">Tryout ({{ countHasContent('tryout') }})</option>
                        <option value="exam">Latihan Soal ({{ countHasContent('exam') }})</option>
                        <option value="module">Modul / Materi ({{ countHasContent('module') }})</option>
                        <option value="video_module">Video Belajar ({{ countHasContent('video_module') }})</option>
                        <option value="course">Course ({{ countHasContent('course') }})</option>
                        <option value="classroom">Live Class ({{ countHasContent('classroom') }})</option>
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Masa Aktif</label>
                    <select v-model="filterPeriod" class="form-select filter-control">
                        <option value="all">Semua ({{ learningPackages.length }})</option>
                        <option value="lifetime">Selamanya ({{ countByPeriod('lifetime') }})</option>
                        <option value="timed">Berjangka ({{ countByPeriod('timed') }})</option>
                    </select>
                </div>

                <div class="col-12 col-md-4">
                    <label class="form-label small fw-semibold text-muted mb-1">Status</label>
                    <select v-model="filterStatus" class="form-select filter-control">
                        <option value="all">Semua ({{ learningPackages.length }})</option>
                        <option value="purchased">Sudah Dibeli ({{ purchasedPackages.length }})</option>
                        <option value="unpurchased">Belum Dibeli ({{ unpurchasedPackages.length }})</option>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <div class="position-relative">
                    <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted">
                        <i class="bx bx-search fs-5"></i>
                    </span>
                    <input
                        type="text"
                        v-model="search"
                        class="form-control search-control ps-5"
                        placeholder="Cari paket belajar..."
                    >
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="!filteredPackages.length" class="card border-0 shadow-sm rounded-4">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bx bx-package fs-1 d-block mb-2"></i>
                    <span v-if="filterStatus === 'purchased'">Anda belum memiliki Paket Belajar yang aktif.</span>
                    <span v-else-if="filterStatus === 'unpurchased'">Semua Paket Belajar yang sesuai filter sudah Anda beli.</span>
                    <span v-else>Belum ada Paket Belajar yang tersedia.</span>
                </div>
            </div>

            <!-- 3-Column Package Cards -->
            <div class="row g-4" v-else>
                <div class="col-12 col-md-6 col-xl-4" v-for="(pkg, idx) in filteredPackages" :key="pkg.id">
                    <div class="pkg-card h-100 d-flex flex-column">
                        <!-- Top Banner -->
                        <Link :href="`/user/learning-packages/${pkg.id}`" class="pkg-banner text-decoration-none" :class="idx % 2 === 0 ? 'pkg-banner--light' : 'pkg-banner--gold'">
                            <img v-if="pkg.thumbnail" :src="'/storage/upload_files/learning_packages/' + pkg.thumbnail" :alt="pkg.title" class="pkg-banner-img">
                            <div v-else class="pkg-banner-content">
                                <div class="pkg-banner-icon">
                                    <i class="bx bx-package"></i>
                                </div>
                                <div class="pkg-banner-text">
                                    <div class="pkg-banner-kicker">PAKET BELAJAR</div>
                                    <div class="pkg-banner-title">{{ pkg.title }}</div>
                                </div>
                            </div>
                        </Link>

                        <!-- Bottom Brand Body -->
                        <div class="pkg-body d-flex flex-column flex-grow-1">
                            <!-- Badges Row -->
                            <div class="d-flex flex-wrap gap-1 mb-2">
                                <span v-if="pkg.summary.tryout" class="pkg-tag pkg-tag--blue">Tryout ({{ pkg.summary.tryout }})</span>
                                <span v-if="pkg.summary.exam" class="pkg-tag pkg-tag--blue">Latihan ({{ pkg.summary.exam }})</span>
                                <span v-if="pkg.summary.module" class="pkg-tag pkg-tag--blue">Modul ({{ pkg.summary.module }})</span>
                                <span v-if="pkg.summary.video_module" class="pkg-tag pkg-tag--blue">Video ({{ pkg.summary.video_module }})</span>
                                <span v-if="pkg.summary.course" class="pkg-tag pkg-tag--blue">Course ({{ pkg.summary.course }})</span>
                                <span v-if="pkg.summary.classroom" class="pkg-tag pkg-tag--blue">Live Class ({{ pkg.summary.classroom }})</span>
                                <span class="pkg-tag pkg-tag--gold">
                                    {{ pkg.period_type ? `${pkg.active_period} ${pkg.period_type === 'day' ? 'Hari' : 'Bulan'}` : 'Selamanya' }}
                                </span>
                            </div>

                            <!-- Title & Description -->
                            <Link :href="`/user/learning-packages/${pkg.id}`" class="text-decoration-none">
                                <h5 class="pkg-title mb-2">{{ pkg.title }}</h5>
                            </Link>
                            <p class="pkg-desc mb-3">
                                {{ pkg.description || 'Akses lengkap materi, latihan soal, dan tryout dalam satu paket belajar terpadu.' }}
                            </p>

                            <!-- Footer Area -->
                            <div class="mt-auto">
                                <!-- Price (shown when not owned) -->
                                <div v-if="!pkg.is_purchased" class="mb-2">
                                    <span v-if="pkg.price_before_discount > pkg.price_after_discount" class="pkg-price-old me-2">
                                        {{ formatPrice(pkg.price_before_discount) }}
                                    </span>
                                    <span class="pkg-price">{{ formatPrice(pkg.price_after_discount) }}</span>
                                </div>

                                <!-- Ownership Status -->
                                <div class="pkg-status mb-3">
                                    <template v-if="pkg.is_purchased">
                                        <i class="bx bx-check-circle text-success-bright"></i>
                                        <span>Dimiliki</span>
                                    </template>
                                    <template v-else-if="pkg.pending_transaction_id">
                                        <i class="bx bx-time-five text-gold-bright"></i>
                                        <span>Menunggu Pembayaran</span>
                                    </template>
                                    <template v-else>
                                        <i class="bx bx-purchase-tag-alt text-gold-bright"></i>
                                        <span>Belum Dimiliki</span>
                                    </template>
                                </div>

                                <!-- Full-Width CTA Button -->
                                <Link v-if="pkg.is_purchased" :href="`/user/learning-packages/${pkg.id}`" class="btn pkg-cta w-100">
                                    Masuk Paket
                                </Link>
                                <Link v-else-if="pkg.pending_transaction_id" :href="`/user/transactions/${pkg.pending_transaction_id}`" class="btn pkg-cta w-100">
                                    Lanjutkan Pembayaran
                                </Link>
                                <Link v-else :href="`/user/transactions/learningPackage/${pkg.id}/buy`" class="btn pkg-cta w-100">
                                    Beli Paket
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LayoutUser from '../../../../Layouts/Layout.vue';
import { Link, Head } from '@inertiajs/inertia-vue3';
import { ref, computed } from 'vue';

export default {
    layout: LayoutUser,
    components: { Link, Head },
    props: {
        learningPackages: Array,
    },
    setup(props) {
        const filterContent = ref('all');
        const filterPeriod = ref('all');
        const filterStatus = ref('all');
        const search = ref('');

        const purchasedPackages = computed(() =>
            (props.learningPackages || []).filter((p) => p.is_purchased)
        );
        const unpurchasedPackages = computed(() =>
            (props.learningPackages || []).filter((p) => !p.is_purchased)
        );

        const countHasContent = (key) =>
            (props.learningPackages || []).filter((p) => (p.summary?.[key] || 0) > 0).length;

        const countByPeriod = (type) =>
            (props.learningPackages || []).filter((p) =>
                type === 'lifetime' ? !p.period_type : Boolean(p.period_type)
            ).length;

        const filteredPackages = computed(() => {
            let list = props.learningPackages || [];

            if (filterStatus.value === 'purchased') {
                list = list.filter((p) => p.is_purchased);
            } else if (filterStatus.value === 'unpurchased') {
                list = list.filter((p) => !p.is_purchased);
            }

            if (filterContent.value !== 'all') {
                list = list.filter((p) => (p.summary?.[filterContent.value] || 0) > 0);
            }

            if (filterPeriod.value === 'lifetime') {
                list = list.filter((p) => !p.period_type);
            } else if (filterPeriod.value === 'timed') {
                list = list.filter((p) => Boolean(p.period_type));
            }

            if (search.value.trim()) {
                const q = search.value.toLowerCase();
                list = list.filter(
                    (p) =>
                        p.title.toLowerCase().includes(q) ||
                        (p.description && p.description.toLowerCase().includes(q))
                );
            }

            return list;
        });

        const formatPrice = (value) => 'Rp' + Number(value || 0).toLocaleString('id-ID');

        return {
            filterContent,
            filterPeriod,
            filterStatus,
            search,
            purchasedPackages,
            unpurchasedPackages,
            countHasContent,
            countByPeriod,
            filteredPackages,
            formatPrice,
        };
    },
};
</script>

<style scoped>
.filter-control,
.search-control {
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background-color: #ffffff;
    min-height: 44px;
    font-size: 0.92rem;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}

.filter-control:focus,
.search-control:focus {
    border-color: #0b66d0;
    box-shadow: 0 0 0 3px rgba(11, 102, 208, 0.14);
}

.pkg-card {
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(6, 61, 131, 0.12);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    background: #063d83;
}

.pkg-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 30px rgba(6, 61, 131, 0.2);
}

.pkg-banner {
    height: 185px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    position: relative;
    overflow: hidden;
}

.pkg-banner--light {
    background: linear-gradient(135deg, #f8fafc 0%, #e8f1fc 100%);
    color: #0852ac;
}

.pkg-banner--gold {
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: #ffffff;
}

.pkg-banner-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.pkg-banner-content {
    display: flex;
    align-items: center;
    gap: 1rem;
    max-width: 100%;
    padding: 1.25rem;
}

.pkg-banner-icon {
    width: 64px;
    height: 64px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    flex-shrink: 0;
}

.pkg-banner--light .pkg-banner-icon {
    background: linear-gradient(165deg, #0b66d0 0%, #063d83 100%);
    color: #ffffff;
    box-shadow: 0 8px 18px rgba(11, 102, 208, 0.25);
}

.pkg-banner--gold .pkg-banner-icon {
    background: rgba(255, 255, 255, 0.2);
    color: #ffffff;
    backdrop-filter: blur(4px);
}

.pkg-banner-kicker {
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    opacity: 0.85;
    margin-bottom: 0.2rem;
}

.pkg-banner-title {
    font-size: 1.15rem;
    font-weight: 800;
    line-height: 1.25;
    text-transform: uppercase;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.pkg-body {
    background: linear-gradient(165deg, #0b66d0 0%, #0852ac 48%, #063d83 100%);
    padding: 1.25rem;
    color: #ffffff;
}

.pkg-tag {
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.24rem 0.55rem;
    border-radius: 6px;
    display: inline-block;
}

.pkg-tag--blue {
    background-color: rgba(255, 255, 255, 0.16);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.22);
}

.pkg-tag--gold {
    background-color: #fbbf24;
    color: #1e293b;
}

.pkg-title {
    color: #ffffff;
    font-weight: 800;
    font-size: 1.05rem;
    line-height: 1.35;
    text-transform: uppercase;
}

.pkg-desc {
    color: rgba(255, 255, 255, 0.84);
    font-size: 0.85rem;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.pkg-price {
    color: #ffffff;
    font-weight: 800;
    font-size: 1.12rem;
}

.pkg-price-old {
    color: rgba(255, 255, 255, 0.65);
    text-decoration: line-through;
    font-size: 0.85rem;
}

.pkg-status {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.84rem;
    font-weight: 600;
    color: rgba(255, 255, 255, 0.92);
}

.text-success-bright {
    color: #4ade80;
    font-size: 1rem;
}

.text-gold-bright {
    color: #fbbf24;
    font-size: 1rem;
}

.pkg-cta {
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    color: #1e293b;
    font-weight: 700;
    font-size: 0.92rem;
    border: none;
    border-radius: 10px;
    padding: 0.6rem 1rem;
    transition: filter 0.15s ease, transform 0.15s ease;
}

.pkg-cta:hover {
    color: #0f172a;
    filter: brightness(1.05);
}
</style>
