<template>
    <Head>
        <title>{{ $page.props.setting.app_name ?? 'Atur Setting Terlebih Dahulu' }} - {{ learningPackage.title }}</title>
    </Head>
    <div class="page-wrapper">
        <div class="page-content">
            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Paket Belajar</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><Link href="/user/dashboard"><i class="bx bx-home-alt"></i></Link></li>
                            <li class="breadcrumb-item"><Link href="/user/learning-packages">Paket Belajar</Link></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ learningPackage.title }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="ms-auto">
                    <Link href="/user/learning-packages" class="btn btn-outline-secondary btn-sm">Kembali</Link>
                </div>
            </div>

            <div class="card border-top border-0 border-3 border-primary mb-4">
                <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <h4 class="fw-bold mb-0">{{ learningPackage.title }}</h4>
                            <span v-if="learningPackage.is_purchased" class="badge bg-success">Sudah Dibeli</span>
                            <span v-else class="badge bg-secondary">Belum Dibeli</span>
                        </div>
                        <p class="text-muted mb-1" v-if="learningPackage.description">{{ learningPackage.description }}</p>
                        <small class="text-muted">
                            Masa Aktif:
                            <span v-if="learningPackage.period_type">{{ learningPackage.active_period }} {{ learningPackage.period_type === 'day' ? 'Hari' : 'Bulan' }}</span>
                            <span v-else>Selamanya</span>
                        </small>
                    </div>

                    <div class="text-end">
                        <div v-if="learningPackage.price_before_discount > learningPackage.price_after_discount" class="small text-muted text-decoration-line-through">
                            {{ formatPrice(learningPackage.price_before_discount) }}
                        </div>
                        <h4 class="fw-bold text-primary mb-2">{{ formatPrice(learningPackage.price_after_discount) }}</h4>
                        <Link v-if="!learningPackage.is_purchased && learningPackage.pending_transaction_id" :href="`/user/transactions/${learningPackage.pending_transaction_id}`" class="btn btn-warning btn-sm px-4">
                            Lanjutkan Pembayaran
                        </Link>
                        <Link v-else-if="!learningPackage.is_purchased" :href="`/user/transactions/learningPackage/${learningPackage.id}/buy`" class="btn btn-primary btn-sm px-4">
                            Beli Paket Sekarang
                        </Link>
                    </div>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6" v-for="section in sections" :key="section.key">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-header bg-light fw-bold d-flex justify-content-between align-items-center">
                            <span><i :class="section.icon + ' me-1'"></i> {{ section.label }}</span>
                            <span class="badge bg-primary">{{ section.items.length }}</span>
                        </div>
                        <div class="card-body p-0">
                            <div v-if="!section.items.length" class="p-3 text-muted small text-center">
                                Tidak ada {{ section.label }} dalam paket ini.
                            </div>
                            <ul v-else class="list-group list-group-flush">
                                <li v-for="item in section.items" :key="item.id" class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>{{ item.title }}</span>
                                    <Link v-if="learningPackage.is_purchased" :href="item.url" class="btn btn-sm btn-success">
                                        Buka
                                    </Link>
                                    <span v-else class="badge bg-light text-muted border"><i class="bx bx-lock-alt"></i> Terkunci</span>
                                </li>
                            </ul>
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
import { computed } from 'vue';

export default {
    layout: LayoutUser,
    components: { Link, Head },
    props: {
        learningPackage: Object,
        groupedItems: Object,
    },
    setup(props) {
        const sections = computed(() => [
            { key: 'tryout', label: 'Tryout', icon: 'bx bx-medal text-info', items: props.groupedItems?.tryout || [] },
            { key: 'exam', label: 'Latihan Soal', icon: 'bx bx-pencil text-primary', items: props.groupedItems?.exam || [] },
            { key: 'module', label: 'Modul / Materi', icon: 'bx bx-book-open text-secondary', items: props.groupedItems?.module || [] },
            { key: 'video_module', label: 'Video Belajar', icon: 'bx bx-video text-warning', items: props.groupedItems?.video_module || [] },
            { key: 'course', label: 'Course', icon: 'bx bx-play-circle text-dark', items: props.groupedItems?.course || [] },
            { key: 'classroom', label: 'Live Class', icon: 'bx bx-chalkboard text-success', items: props.groupedItems?.classroom || [] },
        ]);

        const formatPrice = (value) => 'Rp' + Number(value || 0).toLocaleString('id-ID');

        return { sections, formatPrice };
    },
};
</script>
