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
                            <li class="breadcrumb-item"><Link href="/admin/dashboard"><i class="bx bx-home-alt"></i></Link></li>
                            <li class="breadcrumb-item active" aria-current="page">Data Paket Belajar</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="card border-top border-0 border-3 border-primary">
                <div class="card-body">
                    <div class="d-lg-flex align-items-center mb-4 gap-3">
                        <form @submit.prevent="handleSearch">
                            <div class="position-relative">
                                <input
                                    type="text"
                                    v-model="search"
                                    class="form-control ps-5 radius-20"
                                    placeholder="Cari Nama Paket Belajar..."
                                    size="40"
                                    maxlength="100"
                                >
                                <span class="position-absolute top-50 product-show translate-middle-y">
                                    <i class="bx bx-search"></i>
                                </span>
                            </div>
                        </form>
                        <div class="ms-auto">
                            <Link href="/admin/learning-packages/create" class="btn btn-primary btn-sm mt-2 mt-lg-0">
                                <i class="bx bxs-plus-square"></i> Tambah Paket Belajar
                            </Link>
                        </div>
                    </div>

                    <div v-if="$page.props.session.success" class="alert alert-success border-0 mb-3">
                        {{ $page.props.session.success }}
                    </div>

                    <div class="table-responsive">
                        <table class="table mb-0" style="font-size:10pt;">
                            <thead class="table-light">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Paket Belajar</th>
                                    <th>Isi Akses</th>
                                    <th>Masa Aktif</th>
                                    <th>Harga</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!learningPackages.data.length">
                                    <td colspan="7" class="text-center py-4 text-muted">Belum ada Paket Belajar.</td>
                                </tr>
                                <tr v-for="(pkg, index) in learningPackages.data" :key="pkg.id">
                                    <td>{{ index + 1 + (learningPackages.current_page - 1) * learningPackages.per_page }}</td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <img
                                                v-if="pkg.thumbnail"
                                                :src="`/storage/upload_files/learning_packages/${pkg.thumbnail}`"
                                                :alt="pkg.title"
                                                class="rounded border"
                                                style="width: 48px; height: 36px; object-fit: cover;"
                                            >
                                            <div>
                                                <div class="fw-bold">{{ pkg.title }}</div>
                                                <small class="text-muted" v-if="pkg.description">{{ pkg.description.substring(0, 60) }}{{ pkg.description.length > 60 ? '...' : '' }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span v-if="countByType(pkg.items, 'ExamGroup')" class="badge bg-info text-dark">Tryout: {{ countByType(pkg.items, 'ExamGroup') }}</span>
                                            <span v-if="countByType(pkg.items, 'Exam')" class="badge bg-primary">Latihan Soal: {{ countByType(pkg.items, 'Exam') }}</span>
                                            <span v-if="countByType(pkg.items, 'Module')" class="badge bg-secondary">Modul: {{ countByType(pkg.items, 'Module') }}</span>
                                            <span v-if="countByType(pkg.items, 'VideoModule')" class="badge bg-warning text-dark">Video: {{ countByType(pkg.items, 'VideoModule') }}</span>
                                            <span v-if="countByType(pkg.items, 'Course')" class="badge bg-dark">Course: {{ countByType(pkg.items, 'Course') }}</span>
                                            <span v-if="countByType(pkg.items, 'Classroom')" class="badge bg-success">Live Class: {{ countByType(pkg.items, 'Classroom') }}</span>
                                            <span v-if="!pkg.items || !pkg.items.length" class="text-muted">-</span>
                                        </div>
                                    </td>
                                    <td>
                                        <span v-if="pkg.period_type">{{ pkg.active_period }} {{ pkg.period_type === 'day' ? 'Hari' : 'Bulan' }}</span>
                                        <span v-else class="badge bg-light text-dark border">Selamanya</span>
                                    </td>
                                    <td>
                                        <div v-if="pkg.price_before_discount > pkg.price_after_discount" class="small text-muted text-decoration-line-through">
                                            {{ formatPrice(pkg.price_before_discount) }}
                                        </div>
                                        <span class="fw-bold text-primary">{{ formatPrice(pkg.price_after_discount) }}</span>
                                    </td>
                                    <td>
                                        <div class="btn-group">
                                            <button type="button" :class="['btn btn-sm', pkg.is_active == 1 ? 'btn-primary' : 'btn-danger']">
                                                {{ pkg.is_active == 1 ? 'Active' : 'Inactive' }}
                                            </button>
                                            <button type="button" :class="['btn btn-sm dropdown-toggle dropdown-toggle-split', pkg.is_active == 1 ? 'btn-primary split-bg-primary' : 'btn-danger split-bg-danger']" data-bs-toggle="dropdown" aria-expanded="false">
                                                <span class="visually-hidden">Toggle Dropdown</span>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li v-if="pkg.is_active != 1">
                                                    <Link class="dropdown-item" :href="`/admin/learning-packages/${pkg.id}/change-status?is_active=1`">Active</Link>
                                                </li>
                                                <li v-if="pkg.is_active != 0">
                                                    <Link class="dropdown-item" :href="`/admin/learning-packages/${pkg.id}/change-status?is_active=0`">Inactive</Link>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="dropdown">
                                            <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Action</button>
                                            <ul class="dropdown-menu">
                                                <li><Link class="dropdown-item" :href="`/admin/learning-packages/${pkg.id}/edit`">Edit</Link></li>
                                                <li><a class="dropdown-item text-danger" href="#" @click.prevent="destroy(pkg.id)">Hapus</a></li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3 d-flex justify-content-end">
                        <Pagination :links="learningPackages.links" />
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LayoutAdmin from '../../../../Layouts/Layout.vue';
import Pagination from '../../../../Components/Pagination.vue';
import { Link, Head } from '@inertiajs/inertia-vue3';
import { ref } from 'vue';
import { Inertia } from '@inertiajs/inertia';
import Swal from 'sweetalert2';

export default {
    layout: LayoutAdmin,
    components: { Link, Head, Pagination },
    props: {
        learningPackages: Object,
    },
    setup() {
        const search = ref(new URLSearchParams(window.location.search).get('search') || '');

        const handleSearch = () => {
            Inertia.get('/admin/learning-packages', { search: search.value });
        };

        const destroy = (id) => {
            Swal.fire({
                title: 'Apakah Anda yakin?',
                text: 'Data Paket Belajar akan dihapus!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, Hapus!',
            }).then((result) => {
                if (result.isConfirmed) {
                    Inertia.delete(`/admin/learning-packages/${id}`);
                }
            });
        };

        const countByType = (items, className) => {
            if (!items) return 0;
            return items.filter((item) => item.item_type && item.item_type.endsWith('\\' + className)).length;
        };

        const formatPrice = (value) => {
            return 'Rp' + Number(value || 0).toLocaleString('id-ID');
        };

        return { search, handleSearch, destroy, countByType, formatPrice };
    },
};
</script>
