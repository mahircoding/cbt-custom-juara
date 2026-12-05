<template>
    <Head>
        <title>{{ $page.props.setting.app_name ?? 'Atur Setting Terlebih Dahulu' }} - {{ course.title }}</title>
    </Head>
    <div class="page-wrapper">
        <div class="page-content">
            <div class="page-breadcrumb d-none d-sm-flex align-items-center mb-3">
                <div class="breadcrumb-title pe-3">Course</div>
                <div class="ps-3">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-0 p-0">
                            <li class="breadcrumb-item"><Link href="/user/dashboard"><i class="bx bx-home-alt"></i></Link></li>
                            <li class="breadcrumb-item"><Link href="/user/courses">Data Course</Link></li>
                            <li class="breadcrumb-item active" aria-current="page">{{ course.title }}</li>
                        </ol>
                    </nav>
                </div>
                <div class="ms-auto">
                    <Link href="/user/courses" class="btn btn-primary btn-sm">Kembali</Link>
                </div>
            </div>

            <div class="card border-top border-0 border-3 border-primary">
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-4" v-if="course.thumbnail">
                            <img :src="'/storage/upload_files/courses/' + course.thumbnail" class="img-fluid rounded" :alt="course.title" />
                        </div>
                        <div :class="course.thumbnail ? 'col-md-8' : 'col-md-12'">
                            <span v-if="course.category" class="badge bg-primary mb-2">{{ course.category.name }}</span>
                            <span v-if="course.user_access && course.user_access.length > 0" class="badge bg-success ms-2 mb-2">Enrolled</span>
                            <h4 class="fw-bold">{{ course.title }}</h4>
                            <p class="text-muted" v-if="course.sort_description">{{ course.sort_description }}</p>
                            <div class="mt-3" v-if="course.description" v-html="course.description"></div>
                        </div>
                    </div>

                    <hr v-if="course.course_detail && course.course_detail.length" />
                    <div v-if="course.course_detail && course.course_detail.length" class="mt-3">
                        <h5 class="fw-bold mb-3">Materi Course</h5>
                        <div class="list-group">
                            <div v-for="(detail, index) in course.course_detail" :key="detail.id" class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge bg-secondary me-2">{{ index + 1 }}</span>
                                        <strong>{{ detail.title }}</strong>
                                    </div>
                                    <a v-if="detail.link" :href="detail.link" target="_blank" class="btn btn-sm btn-outline-primary">Buka Materi</a>
                                </div>
                                <div v-if="detail.description" class="small text-muted mt-1" v-html="detail.description"></div>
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

export default {
    layout: LayoutUser,
    components: { Link, Head },
    props: {
        course: Object,
    },
};
</script>
