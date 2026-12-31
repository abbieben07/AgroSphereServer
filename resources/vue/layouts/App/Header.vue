<template>
    <header id="page-header">
        <div class="content-header">
            <div class="d-flex align-items-center">
                <button type="button" class="btn btn-sm btn-alt-secondary d-lg-none" data-toggle="layout" data-action="sidebar_toggle" aria-label="Toggle sidebar">
                    <i class="fa fa-fw fa-bars"></i>
                </button>
                <button type="button" class="btn btn-sm btn-secondary bg-dark text-light d-none d-lg-inline-block" data-toggle="layout" data-action="sidebar_mini_toggle" aria-label="Toggle compact sidebar">
                    <i class="fa fa-fw fa-bars"></i>
                </button>
            </div>
            <div class="d-flex align-items-center gap-3 overflow-hidden ms-3">
                <span class="text-white text-truncate">{{ $page.props.auth.user.fullname }}</span>
                <Link :href="route('logout')" method="post" as="button" class="btn btn-sm btn-alt-secondary text-nowrap">
                    <i class="fa fa-sign-out-alt me-1" aria-hidden="true"></i>
                    Log out
                </Link>
            </div>
        </div>
    </header>
</template>

<script lang="ts">
import Link from '@/vue/components/Link.vue'
import { Component, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Link } })
class Header extends Vue {}

export default toNative(Header)
</script>
