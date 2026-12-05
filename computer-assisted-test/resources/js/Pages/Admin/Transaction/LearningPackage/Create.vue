<template>
    <Head>
        <title>{{ $page.props.setting.app_name ?? 'Atur Setting Terlebih Dahulu' }} - Tambah Paket Belajar</title>
    </Head>
    <div class="page-wrapper">
        <div class="page-content">
            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Paket Belajar</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><Link href="/admin/dashboard"><i class="bx bx-home-alt"></i></Link></li>
                            <li class="breadcrumb-item"><Link href="/admin/learning-packages">Data Paket Belajar</Link></li>
                            <li class="breadcrumb-item active" aria-current="page">Tambah Paket Belajar</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="card border-top border-0 border-3 border-primary">
                <div class="card-body">
                    <h5 class="card-title mb-3">Tambah Paket Belajar</h5>
                    <PackageForm
                        :form="form"
                        :errors="errors"
                        :tryouts="tryouts"
                        :exams="exams"
                        :modules="modules"
                        :videoModules="videoModules"
                        :courses="courses"
                        :classrooms="classrooms"
                        submitLabel="Simpan Paket Belajar"
                        @submit="submit"
                    />
                </div>
            </div>
        </div>
    </div>
</template>

<script>
import LayoutAdmin from '../../../../Layouts/Layout.vue';
import PackageForm from './PackageForm.vue';
import { Link, Head } from '@inertiajs/inertia-vue3';
import { reactive } from 'vue';
import { Inertia } from '@inertiajs/inertia';

export default {
    layout: LayoutAdmin,
    components: { Link, Head, PackageForm },
    props: {
        errors: Object,
        tryouts: Array,
        exams: Array,
        modules: Array,
        videoModules: Array,
        courses: Array,
        classrooms: Array,
    },
    setup() {
        const form = reactive({
            title: '',
            description: '',
            thumbnail: null,
            price_before_discount: 0,
            price_after_discount: 0,
            active_period: 1,
            period_type: null,
            is_active: 1,
            items: {
                tryout: [],
                exam: [],
                module: [],
                video_module: [],
                course: [],
                classroom: [],
            },
        });

        const submit = () => {
            Inertia.post('/admin/learning-packages', form, {
                forceFormData: true,
            });
        };

        return { form, submit };
    },
};
</script>
