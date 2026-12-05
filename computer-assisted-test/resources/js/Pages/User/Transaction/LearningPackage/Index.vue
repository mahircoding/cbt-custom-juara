<template>
    <Head>
        <title>{{ $page.props.setting.app_name ?? 'Atur Setting Terlebih Dahulu' }} - Paket Belajar</title>
    </Head>
    <div class="page-wrapper">
        <div class="page-content">
            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Paket Belajar</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><Link href="/user/dashboard"><i class="bx bx-home-alt"></i></Link></li>
                            <li class="breadcrumb-item active" aria-current="page">Paket Belajar</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <ul class="nav nav-pills gap-2">
                        <li class="nav-item">
                            <button type="button" class="nav-link" :class="{ active: activeTab === 'all' }" @click="activeTab = 'all'">
                                Semua Tersedia <span class="badge bg-light text-dark ms-1">{{ learningPackages.length }}</span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link" :class="{ active: activeTab === 'purchased' }" @click="activeTab = 'purchased'">
                                Sudah Dibeli <span class="badge bg-light text-dark ms-1">{{ purchasedPackages.length }}</span>
                            </button>
                        </li>
                        <li class="nav-item">
                            <button type="button" class="nav-link" :class="{ active: activeTab === 'unpurchased' }" @click="activeTab = 'unpurchased'">
                                Belum Dibeli <span class="badge bg-light text-dark ms-1">{{ unpurchasedPackages.length }}</span>
                            </button>
                        </li>
                    </ul>
                    <div style="min-width: 240px;">
                        <input type="text" v-model="search" class="form-control form-control-sm" placeholder="Cari paket belajar...">
                    </div>
                </div>
            </div>

            <div v-if="!filteredPackages.length" class="card border-0 shadow-sm">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bx bx-package fs-1 d-block mb-2"></i>
                    <span v-if="activeTab === 'purchased'">Anda belum memiliki Paket Belajar yang aktif.</span>
                    <span v-else-if="activeTab === 'unpurchased'">Semua Paket Belajar yang tersedia sudah Anda beli.</span>
                    <span v-else>Belum ada Paket Belajar yang tersedia.</span>
                </div>
            </div>

            <div class="row g-4" v-else>
                <div class="col-12 col-md-6 col-lg-4" v-for="pkg in filteredPackages" :key="pkg.id">
                    <div class="card h-100 border-0 shadow-sm position-relative">
                        <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-start gap-2 pt-3">
                            <div>
                                <h5 class="fw-bold mb-1 text-dark">{{ pkg.title }}</h5>
                                <small class="text-muted">
                                    Masa Aktif:
                                    <span v-if="pkg.period_type">{{ pkg.active_period }} {{ pkg.period_type === 'day' ? 'Hari' : 'Bulan' }}</span>
                                    <span v-else>Selamanya</span>
                                </small>
                            </div>
                            <span v-if="pkg.is_purchased" class="badge bg-success">Sudah Dibeli</span>
                            <span v-else-if="pkg.pending_transaction_id" class="badge bg-warning text-dark">Menunggu Bayar</span>
                            <span v-else class="badge bg-secondary">Belum Dibeli</span>
                        </div>

                        <div class="card-body d-flex flex-column">
                            <p class="text-muted small mb-3" v-if="pkg.description">{{ pkg.description }}</p>

                            <div class="mb-3">
                                <div class="small fw-semibold text-dark mb-2">Akses yang didapatkan:</div>
                                <div class="d-flex flex-wrap gap-1">
                                    <span v-if="pkg.summary.tryout" class="badge bg-info text-dark"><i class="bx bx-medal me-1"></i>Tryout ({{ pkg.summary.tryout }})</span>
                                    <span v-if="pkg.summary.exam" class="badge bg-primary"><i class="bx bx-pencil me-1"></i>Latihan Soal ({{ pkg.summary.exam }})</span>
                                    <span v-if="pkg.summary.module" class="badge bg-secondary"><i class="bx bx-book-open me-1"></i>Modul ({{ pkg.summary.module }})</span>
                                    <span v-if="pkg.summary.video_module" class="badge bg-warning text-dark"><i class="bx bx-video me-1"></i>Video ({{ pkg.summary.video_module }})</span>
                                    <span v-if="pkg.summary.course" class="badge bg-dark"><i class="bx bx-play-circle me-1"></i>Course ({{ pkg.summary.course }})</span>
                                    <span v-if="pkg.summary.classroom" class="badge bg-success"><i class="bx bx-chalkboard me-1"></i>Live Class ({{ pkg.summary.classroom }})</span>
                                </div>
                            </div>

                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <div>
                                    <div v-if="pkg.price_before_discount > pkg.price_after_discount" class="small text-muted text-decoration-line-through">
                                        {{ formatPrice(pkg.price_before_discount) }}
                                    </div>
                                    <h5 class="fw-bold text-primary mb-0">{{ formatPrice(pkg.price_after_discount) }}</h5>
                                </div>
                                <div class="d-flex gap-2">
                                    <Link :href="`/user/learning-packages/${pkg.id}`" class="btn btn-outline-primary btn-sm">
                                        Detail
                                    </Link>
                                    <Link v-if="pkg.is_purchased" :href="`/user/learning-packages/${pkg.id}`" class="btn btn-success btn-sm">
                                        Akses Materi
                                    </Link>
                                    <Link v-else-if="pkg.pending_transaction_id" :href="`/user/transactions/${pkg.pending_transaction_id}`" class="btn btn-warning btn-sm">
                                        Bayar
                                    </Link>
                                    <Link v-else :href="`/user/transactions/learningPackage/${pkg.id}/buy`" class="btn btn-primary btn-sm">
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
import { ref, computed } from 'vue';

export default {
    layout: LayoutUser,
    components: { Link, Head },
    props: {
        learningPackages: Array,
    },
    setup(props) {
        const activeTab = ref('all');
        const search = ref('');

        const purchasedPackages = computed(() =>
            (props.learningPackages || []).filter((p) => p.is_purchased)
        );
        const unpurchasedPackages = computed(() =>
            (props.learningPackages || []).filter((p) => !p.is_purchased)
        );

        const filteredPackages = computed(() => {
            let list = props.learningPackages || [];
            if (activeTab.value === 'purchased') {
                list = purchasedPackages.value;
            } else if (activeTab.value === 'unpurchased') {
                list = unpurchasedPackages.value;
            }

            if (search.value.trim()) {
                const q = search.value.toLowerCase();
                list = list.filter((p) => p.title.toLowerCase().includes(q));
            }
            return list;
        });

        const formatPrice = (value) => 'Rp' + Number(value || 0).toLocaleString('id-ID');

        return {
            activeTab,
            search,
            purchasedPackages,
            unpurchasedPackages,
            filteredPackages,
            formatPrice,
        };
    },
};
</script>
