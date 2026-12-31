<template>
    <nav id="sidebar" aria-label="Main Navigation">
        <!-- Side Header -->
        <div class="content-header">
            <!-- Logo -->
            <a class="fw-semibold text-dual text-truncate">
                <span class="smini-visible">
                    <i class="fas fa-seedling" aria-hidden="true"></i>
                </span>
                <span class="smini-hide fs-5 tracking-wider pushback">
                    {{ app_name }}
                </span>
            </a>
            <!-- END Logo -->

            <!-- Extra -->
            <div class="d-flex align-items-center gap-1">
                <!-- Dark Mode -->
                <!-- Layout API, functionality initialized in Template._uiApiLayout() -->
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-alt-secondary" id="sidebar-dark-mode-dropdown" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="fa fa-fw fa-moon" data-dark-mode-icon=""></i>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end smini-hide border-0" aria-labelledby="sidebar-dark-mode-dropdown" style="">
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-toggle="layout" data-action="dark_mode_off" data-dark-mode="off">
                            <i class="far fa-sun fa-fw opacity-50"></i>
                            <span class="fs-sm fw-medium">Light</span>
                        </button>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2" data-toggle="layout" data-action="dark_mode_on" data-dark-mode="on">
                            <i class="far fa-moon fa-fw opacity-50"></i>
                            <span class="fs-sm fw-medium">Dark</span>
                        </button>
                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 active" data-toggle="layout" data-action="dark_mode_system" data-dark-mode="system">
                            <i class="fa fa-desktop fa-fw opacity-50"></i>
                            <span class="fs-sm fw-medium">System</span>
                        </button>
                    </div>
                </div>
                <!-- END Dark Mode -->

                <!-- Close Sidebar, Visible only on mobile screens -->
                <!-- Layout API, functionality initialized in Template._uiApiLayout() -->
                <a class="d-lg-none btn btn-sm btn-alt-secondary ms-1" data-toggle="layout" data-action="sidebar_close" href="javascript:void(0)">
                    <i class="fa fa-fw fa-times"></i>
                </a>
                <!-- END Close Sidebar -->
            </div>
            <!-- END Extra -->
        </div>
        <!-- END Side Header -->

        <!-- Sidebar Scrolling -->
        <div class="js-sidebar-scroll">
            <!-- Side Navigation -->
            <div class="content-side">
                <MenuList :menu="menu" />
            </div>
            <!-- END Side Navigation -->
        </div>
        <!-- END Sidebar Scrolling -->
    </nav>
</template>

<script lang="ts">
import { hasRole, Role } from '@/models/Admin'
import MenuList from '@/vue/components/Menu.vue'
import { MenuItem } from '@/vue/utils/Menu'
import { Component, toNative, Vue } from 'vue-facing-decorator'

@Component({
    components: {
        MenuList,
    },
})
class SidebarLeft extends Vue {
    get app_name() {
        return import.meta.env.VITE_APP_NAME
    }

    menu: MenuItem[] = [
        {
            label: 'Dashboard',
            name: 'dashboard.page',
            icon: 'fas fa-gauge',
        },
        {
            label: 'Farms',
            name: 'farm.page.group',
            icon: 'fas fa-tractor',
        },
        {
            label: 'Plots',
            name: 'plot.page.group',
            icon: 'fas fa-draw-polygon',
        },
        {
            label: 'Crops',
            name: 'crop.page.group',
            icon: 'fas fa-seedling',
        },
        {
            label: 'Admins',
            name: 'admin.page.group',
            icon: 'fas fa-user-shield',
            role: Role.ADMIN,
        },
        {
            label: 'Users',
            name: 'user.page.group',
            icon: 'fas fa-users',
        },
        {
            label: 'Organisations',
            name: 'organization.page.group',
            icon: 'fas fa-building',
        },
    ]

    created() {
        if (hasRole(this.$page.props.auth.user, Role.ADMIN) && (import.meta.env.VITE_APP_ENV === 'local' || import.meta.env.VITE_APP_ENV === 'development')) {
            this.menu.push(
                {
                    label: 'Development Tools',
                    name: '',
                    heading: true,
                },
                {
                    label: 'Horizon',
                    name: 'horizon.index',
                    icon: 'fa-solid fa-screwdriver-wrench',
                    external: true,
                },
                {
                    label: 'Telescope',
                    name: 'telescope',
                    icon: 'fa-solid fa-screwdriver-wrench',
                    external: true,
                },
                {
                    label: 'Pulse',
                    name: 'pulse',
                    icon: 'fa-solid fa-screwdriver-wrench',
                    external: true,
                },
                {
                    label: 'Tinker',
                    url: '/tinker',
                    icon: 'fa-solid fa-screwdriver-wrench',
                    external: true,
                },
                {
                    label: 'Mailbook',
                    name: 'mailbook.dashboard',
                    icon: 'fa-solid fa-screwdriver-wrench',
                    external: true,
                },
                {
                    label: 'Routes',
                    url: '/routes',
                    icon: 'fa-solid fa-screwdriver-wrench',
                    external: true,
                },
            )
        }
    }
}

export default toNative(SidebarLeft)
</script>
