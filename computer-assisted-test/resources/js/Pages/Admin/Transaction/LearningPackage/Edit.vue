<template>
    <Head>
        <title>{{ $page.props.setting.app_name ?? 'Atur Setting Terlebih Dahulu' }} - Edit Paket Belajar</title>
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
                            <li class="breadcrumb-item active" aria-current="page">Edit Paket Belajar</li>
                        </ol>
                    </nav>
                </div>
            </div>

            <div class="card border-top border-0 border-3 border-primary">
                <div class="card-body">
                    <h5 class="card-title mb-3">Edit Paket Belajar</h5>
                    <PackageForm
                        :form="form"
                        :errors="errors"
                        :currentThumbnail="learningPackage.thumbnail"
                        :tryouts="tryouts"
                        :exams="exams"
                        :modules="modules"
                        :videoModules="videoModules"
                        :courses="courses"
                        :classrooms="classrooms"
                        submitLabel="Update Paket Belajar"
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
        learningPackage: Object,
        selectedItems: Object,
        errors: Object,
        tryouts: Array,
        exams: Array,
        modules: Array,
        videoModules: Array,
        courses: Array,
        classrooms: Array,
    },
    setup(props) {
        const form = reactive({
            title: props.learningPackage.title || '',
            description: props.learningPackage.description || '',
            thumbnail: null,
            price_before_discount: props.learningPackage.price_before_discount || 0,
            price_after_discount: props.learningPackage.price_after_discount || 0,
            active_period: props.learningPackage.active_period || 1,
            period_type: props.learningPackage.period_type || null,
            is_active: props.learningPackage.is_active ?? 1,
            items: {
                tryout: (props.selectedItems?.tryout || []).map(String),
                exam: (props.selectedItems?.exam || []).map(String),
                module: (props.selectedItems?.module || []).map(String),
                video_module: (props.selectedItems?.video_module || []).map(String),
                course: (props.selectedItems?.course || []).map(String),
                classroom: (props.selectedItems?.classroom || []).map(String),
            },
        });

        const submit = () => {
            Inertia.post(`/admin/learning-packages/${props.learningPackage.id}`, {
                ...form,
                _method: 'put',
            }, {
                forceFormData: true,
            });
        };

        return { form, submit };
    },
};
</script>
