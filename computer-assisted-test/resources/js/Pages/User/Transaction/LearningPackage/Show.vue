<template>
    <Head>
        <title>{{ $page.props.setting.app_name ?? 'Atur Setting Terlebih Dahulu' }} - Daftar Paket {{ learningPackage.title }}</title>
    </Head>
    <div class="page-wrapper">
        <div class="page-content">
            <!-- Breadcrumb -->
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <Link href="/user/learning-packages" class="text-primary text-decoration-none fw-semibold">Paket Belajar</Link>
                    </li>
                    <li class="breadcrumb-item active text-muted" aria-current="page">Daftar Paket</li>
                </ol>
            </nav>

            <!-- Page Header -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h4 class="fw-bold text-dark mb-1">Daftar Paket</h4>
                    <div class="text-muted small text-uppercase fw-semibold">{{ learningPackage.title }}</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span v-if="learningPackage.is_purchased" class="badge bg-success px-3 py-2">
                        <i class="bx bx-check-circle me-1"></i> Paket Dimiliki
                    </span>
                    <Link
                        v-else-if="learningPackage.pending_transaction_id"
                        :href="`/user/transactions/${learningPackage.pending_transaction_id}`"
                        class="btn btn-warning btn-sm fw-bold px-3 rounded-pill"
                    >
                        Lanjutkan Pembayaran ({{ formatPrice(learningPackage.price_after_discount) }})
                    </Link>
                    <Link
                        v-else
                        :href="`/user/transactions/learningPackage/${learningPackage.id}/buy`"
                        class="btn btn-primary btn-sm fw-bold px-3 rounded-pill"
                    >
                        Beli Paket ({{ formatPrice(learningPackage.price_after_discount) }})
                    </Link>
                </div>
            </div>

            <!-- Filter Pills -->
            <div class="d-flex flex-wrap gap-2 mb-4">
                <button
                    type="button"
                    class="pill-btn"
                    :class="{ 'pill-btn--active': activeTab === 'all' }"
                    @click="activeTab = 'all'"
                >
                    Semua ({{ totalItems }})
                </button>
                <button
                    v-for="section in sections"
                    :key="section.key"
                    type="button"
                    class="pill-btn"
                    :class="{ 'pill-btn--active': activeTab === section.key }"
                    @click="activeTab = section.key"
                >
                    {{ section.shortLabel }} ({{ section.items.length }})
                </button>
            </div>

            <!-- Sections -->
            <div v-for="section in visibleSections" :key="section.key" class="mb-5">
                <div class="mb-2">
                    <h5 class="fw-bold text-dark mb-0">{{ section.heading }}</h5>
                    <small class="text-muted">Tersedia {{ section.items.length }} {{ section.unitLabel }}</small>
                </div>

                <!-- Section Search -->
                <div class="mb-3">
                    <div class="position-relative">
                        <span class="position-absolute top-50 start-0 translate-middle-y ms-3 text-muted">
                            <i class="bx bx-search fs-5"></i>
                        </span>
                        <input
                            type="text"
                            v-model="searchMap[section.key]"
                            class="form-control search-control ps-5"
                            :placeholder="`Cari ${section.unitLabel}...`"
                        >
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="!filteredItems(section).length" class="empty-box text-center py-5 px-3">
                    <div class="empty-icon mb-2">
                        <i :class="section.icon"></i>
                    </div>
                    <div class="fw-bold text-dark">Tidak ada {{ section.shortLabel }}</div>
                    <div class="text-muted small">
                        <span v-if="section.items.length">Tidak ada {{ section.unitLabel }} yang cocok dengan pencarian.</span>
                        <span v-else>Paket Belajar ini tidak memiliki {{ section.shortLabel }}.</span>
                    </div>
                </div>

                <!-- 3-Column Card Grid -->
                <div v-else class="row g-4">
                    <div class="col-12 col-md-6 col-xl-4" v-for="item in filteredItems(section)" :key="item.id">
                        <div class="item-card h-100 d-flex flex-column">
                            <!-- Top Banner -->
                            <div class="item-banner">
                                <img
                                    v-if="item.thumbnail && section.storageFolder"
                                    :src="`/storage/upload_files/${section.storageFolder}/${item.thumbnail}`"
                                    :alt="item.title"
                                    class="item-banner-img"
                                >
                                <div v-else class="item-banner-content">
                                    <div class="item-banner-icon">
                                        <i :class="section.icon"></i>
                                    </div>
                                    <div class="item-banner-text">
                                        <div class="item-banner-kicker">{{ section.shortLabel }}</div>
                                        <div class="item-banner-title">{{ item.title }}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bottom Brand Blue Body -->
                            <div class="item-body d-flex flex-column flex-grow-1">
                                <div class="d-flex flex-wrap gap-1 mb-2">
                                    <span v-if="item.category" class="item-tag item-tag--blue">{{ item.category }}</span>
                                    <span class="item-tag item-tag--gold">{{ section.shortLabel }}</span>
                                </div>

                                <h6 class="item-title mb-2">{{ item.title }}</h6>
                                <p class="item-desc mb-3">
                                    {{ item.description || `Akses ${section.unitLabel} lengkap dalam ${learningPackage.title}.` }}
                                </p>

                                <div class="mt-auto">
                                    <div class="item-status mb-3">
                                        <template v-if="learningPackage.is_purchased">
                                            <i class="bx bx-check-circle text-success-bright"></i>
                                            <span>Siap Diakses</span>
                                        </template>
                                        <template v-else>
                                            <i class="bx bx-lock-alt text-gold-bright"></i>
                                            <span>Terkunci — Beli paket untuk membuka</span>
                                        </template>
                                    </div>

                                    <Link v-if="learningPackage.is_purchased" :href="item.url" class="btn item-cta w-100">
                                        {{ section.ctaLabel }}
                                    </Link>
                                    <Link
                                        v-else-if="learningPackage.pending_transaction_id"
                                        :href="`/user/transactions/${learningPackage.pending_transaction_id}`"
                                        class="btn item-cta w-100"
                                    >
                                        Lanjutkan Pembayaran
                                    </Link>
                                    <Link
                                        v-else
                                        :href="`/user/transactions/learningPackage/${learningPackage.id}/buy`"
                                        class="btn item-cta w-100"
                                    >
                                        Beli Paket
                                    </Link>
                                </div>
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
import { computed, reactive, ref } from 'vue';

export default {
    layout: LayoutUser,
    components: { Link, Head },
    props: {
        learningPackage: Object,
        groupedItems: Object,
    },
    setup(props) {
        const activeTab = ref('all');
        const searchMap = reactive({
            tryout: '',
            exam: '',
            module: '',
            video_module: '',
            course: '',
            classroom: '',
        });

        const sections = computed(() => [
            {
                key: 'module',
                shortLabel: 'Materi',
                heading: 'Semua Materi',
                unitLabel: 'materi',
                ctaLabel: 'Masuk Materi',
                icon: 'bx bx-book-open',
                storageFolder: null,
                items: props.groupedItems?.module || [],
            },
            {
                key: 'tryout',
                shortLabel: 'Tryout',
                heading: 'Semua Tryout',
                unitLabel: 'tryout',
                ctaLabel: 'Masuk Tryout',
                icon: 'bx bx-medal',
                storageFolder: null,
                items: props.groupedItems?.tryout || [],
            },
            {
                key: 'exam',
                shortLabel: 'Latihan Soal',
                heading: 'Semua Latihan Soal',
                unitLabel: 'latihan soal',
                ctaLabel: 'Masuk Latihan',
                icon: 'bx bx-pencil',
                storageFolder: null,
                items: props.groupedItems?.exam || [],
            },
            {
                key: 'video_module',
                shortLabel: 'Video Belajar',
                heading: 'Semua Video Belajar',
                unitLabel: 'video belajar',
                ctaLabel: 'Tonton Video',
                icon: 'bx bx-video',
                storageFolder: null,
                items: props.groupedItems?.video_module || [],
            },
            {
                key: 'course',
                shortLabel: 'Course',
                heading: 'Semua Course',
                unitLabel: 'course',
                ctaLabel: 'Masuk Course',
                icon: 'bx bx-play-circle',
                storageFolder: 'courses',
                items: props.groupedItems?.course || [],
            },
            {
                key: 'classroom',
                shortLabel: 'Live Class',
                heading: 'Semua Live Class',
                unitLabel: 'live class',
                ctaLabel: 'Masuk Live Class',
                icon: 'bx bx-chalkboard',
                storageFolder: null,
                items: props.groupedItems?.classroom || [],
            },
        ]);

        const totalItems = computed(() =>
            sections.value.reduce((sum, s) => sum + s.items.length, 0)
        );

        const visibleSections = computed(() => {
            if (activeTab.value === 'all') {
                return sections.value;
            }
            return sections.value.filter((s) => s.key === activeTab.value);
        });

        const filteredItems = (section) => {
            const q = (searchMap[section.key] || '').trim().toLowerCase();
            if (!q) return section.items;
            return section.items.filter(
                (item) =>
                    item.title.toLowerCase().includes(q) ||
                    (item.description && item.description.toLowerCase().includes(q))
            );
        };

        const formatPrice = (value) => 'Rp' + Number(value || 0).toLocaleString('id-ID');

        return {
            activeTab,
            searchMap,
            sections,
            totalItems,
            visibleSections,
            filteredItems,
            formatPrice,
        };
    },
};
</script>

<style scoped>
.pill-btn {
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    font-size: 0.85rem;
    font-weight: 600;
    padding: 0.48rem 1.05rem;
    border-radius: 999px;
    transition: all 0.15s ease;
}

.pill-btn:hover {
    border-color: #0b66d0;
    color: #0b66d0;
}

.pill-btn--active {
    background: linear-gradient(165deg, #0b66d0 0%, #063d83 100%);
    color: #ffffff;
    border-color: transparent;
    box-shadow: 0 4px 12px rgba(11, 102, 208, 0.25);
}

.pill-btn--active:hover {
    color: #ffffff;
}

.search-control {
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background-color: #ffffff;
    min-height: 44px;
    font-size: 0.92rem;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
}

.search-control:focus {
    border-color: #0b66d0;
    box-shadow: 0 0 0 3px rgba(11, 102, 208, 0.14);
}

.empty-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
}

.empty-icon {
    width: 48px;
    height: 48px;
    margin: 0 auto;
    border-radius: 12px;
    background: rgba(11, 102, 208, 0.08);
    color: #0b66d0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.item-card {
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(6, 61, 131, 0.12);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    background: #063d83;
}

.item-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 30px rgba(6, 61, 131, 0.2);
}

.item-banner {
    height: 165px;
    background: linear-gradient(135deg, #f8fafc 0%, #e8f1fc 100%);
    color: #0852ac;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}

.item-banner-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.item-banner-content {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1.25rem;
    max-width: 100%;
}

.item-banner-icon {
    width: 58px;
    height: 58px;
    border-radius: 14px;
    background: linear-gradient(165deg, #0b66d0 0%, #063d83 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    flex-shrink: 0;
    box-shadow: 0 8px 18px rgba(11, 102, 208, 0.25);
}

.item-banner-kicker {
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    opacity: 0.8;
    margin-bottom: 0.15rem;
}

.item-banner-title {
    font-size: 1.05rem;
    font-weight: 800;
    line-height: 1.25;
    text-transform: uppercase;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.item-body {
    background: linear-gradient(165deg, #0b66d0 0%, #0852ac 48%, #063d83 100%);
    padding: 1.2rem;
    color: #ffffff;
}

.item-tag {
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.22rem 0.55rem;
    border-radius: 6px;
}

.item-tag--blue {
    background-color: rgba(255, 255, 255, 0.16);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.22);
}

.item-tag--gold {
    background-color: #fbbf24;
    color: #1e293b;
}

.item-title {
    color: #ffffff;
    font-weight: 800;
    font-size: 0.98rem;
    line-height: 1.35;
    text-transform: uppercase;
}

.item-desc {
    color: rgba(255, 255, 255, 0.84);
    font-size: 0.83rem;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.item-status {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.82rem;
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

.item-cta {
    background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
    color: #1e293b;
    font-weight: 700;
    font-size: 0.9rem;
    border: none;
    border-radius: 10px;
    padding: 0.58rem 1rem;
    transition: filter 0.15s ease;
}

.item-cta:hover {
    color: #0f172a;
    filter: brightness(1.05);
}
</style>
