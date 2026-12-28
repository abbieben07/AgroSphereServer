<template>
    <App title="My Notifications">
        <Row>
            <Col class="col-12 col-md-8 offset-md-2">
            <Block>
                <ul class="nav nav-pills">
                    <li class="nav-item">
                        <a class="nav-link" :class="{ active: currentTab === 'all' }" @click.prevent="setCurrentTab('all')" href="#">All</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" :class="{ active: currentTab === 'unread' }" @click.prevent="setCurrentTab('unread')" href="#">Unread</a>
                    </li>
                </ul>
                <div class="mt-3">
                    <div v-if="loading" class="text-center p-4">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                    <div v-else-if="notifications.length > 0">
                        <List :items="notifications" v-slot="{ item }">
                            <div :class="{ 'text-bold': !item.read_at, 'text-muted': item.read_at }" @click="onNotificationClick(item)" style="cursor: pointer;">
                                <div class="d-flex w-100 justify-content-between">
                                    <h5 :class="['mb-1', { 'fw-bold': !item.read_at }]">{{ getNotificationTitle(item) }}</h5>
                                    <div @click.stop>
                                        <small>{{ formatTime(item.created_at) }}</small>
                                        <button v-if="!item.read_at" class="btn btn-sm btn-primary ms-2" @click="markAsRead(item.id)"><i class="fas fa-eye" /></button>
                                        <button class="btn btn-sm btn-danger ms-2" @click="deleteNotification(item.id)"><i class="fas fa-trash" /></button>
                                    </div>
                                </div>
                                <p class="mb-1">{{ getNotificationMessage(item) }}</p>
                            </div>
                        </List>
                        <Pagination :current-page="currentPage" :total-pages="totalPages" @page-change="handlePageChange" class="mt-4" />
                    </div>
                    <div v-else>
                        <p>No notifications found.</p>
                    </div>
                </div>
            </Block>
            </Col>
        </Row>
    </App>
</template>

<script lang="ts">
import { router } from '@inertiajs/vue3'
import type Notification from '@/models/Notification'
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import List from '@/vue/components/List.vue'
import Pagination from '@/vue/components/Pagination.vue'
import Row from '@/vue/components/Row.vue'
import { useToast } from '@/vue/composables/useToast'
import App from '@/vue/templates/App.vue'
import type { AxiosError } from 'axios'
import { Component, toNative, Vue } from 'vue-facing-decorator'

interface PaginationData {
    total: number
    per_page: number
    current_page: number
    last_page: number
}

@Component({
    components: {
        App,
        Block,
        Col,
        List,
        Pagination,
        Row,
    },
})
class Notifications extends Vue {
    notifications: Notification[] = []
    loading = false
    currentPage = 1
    totalPages = 1
    currentTab = 'all' // 'all' or 'unread'

    mounted() {
        this.fetchNotifications()
    }

    fetchNotifications() {
        this.loading = true

        const params: Record<string, any> = {
            page: this.currentPage,
            per_page: 10,
        }

        if (this.currentTab === 'unread') {
            params.filter = 'unread'
        }

        this.$http
            .get(this.route('ajax.notifications'), { params })
            .then(({ data }) => {
                this.notifications = data.notifications || []
                this.totalPages = data.pagination.last_page || 1
            })
            .catch((e: AxiosError) => this.$error(e, this))
            .finally(() => this.loading = false)
    }

    handlePageChange(page: number) {
        this.currentPage = page
        this.fetchNotifications()
    }

    deleteNotification(notificationId: string) {
        if (!confirm('Are you sure you want to delete this notification?')) {
            return
        }

        this.$http
            .delete(this.route('ajax.notifications.delete', { id: notificationId }))
            .then(() => {
                useToast().showToast({
                    message: 'Notification deleted successfully',
                    type: 'success',
                })
                this.fetchNotifications()
            })
            .catch((e: AxiosError) => this.$error(e, this))
    }

    setCurrentTab(tab: string) {
        this.currentTab = tab
        this.currentPage = 1
        this.fetchNotifications()
    }

    onNotificationClick(notification: Notification) {
        // Mark as read if unread
        if (!notification.read_at) {
            this.$http
                .post(this.route('ajax.notifications.read', { id: notification.id }))
                .then(() => {
                    // Navigate to URL if present
                    if (notification.data?.url) {
                        router.visit(notification.data.url)
                    } else {
                        // Just refresh the list if no URL
                        this.fetchNotifications()
                    }
                })
                .catch((e: AxiosError) => this.$error(e, this))
        } else {
            // Already read, just navigate if URL exists
            if (notification.data?.url) {
                router.visit(notification.data.url)
            }
        }
    }

    markAsRead(notificationId: string) {
        this.$http
            .post(this.route('ajax.notifications.read', { id: notificationId }))
            .then(() => {
                useToast().showToast({
                    message: 'Notification marked as read',
                    type: 'success',
                })
                this.fetchNotifications()
            })
            .catch((e: AxiosError) => this.$error(e, this))
    }

    getNotificationTitle(notification: Notification): string {
        if (notification.data.title) {
            return notification.data.title
        }

        // Extract a title from the notification type if no title is provided
        const typeParts = notification.type.split('\\')
        return typeParts[typeParts.length - 1].replace(/([A-Z])/g, ' $1').trim()
    }

    getNotificationMessage(notification: Notification): string {
        if (notification.data.message) {
            return notification.data.message
        }

        // Return a generic message if none exists
        return JSON.stringify(notification.data)
    }

    formatTime(timestamp: string): string {
        const date = new Date(timestamp)
        const now = new Date()
        const diffInMs = now.getTime() - date.getTime()
        const diffInMinutes = Math.floor(diffInMs / 60000)
        const diffInHours = Math.floor(diffInMinutes / 60)
        const diffInDays = Math.floor(diffInHours / 24)
        const diffInWeeks = Math.floor(diffInDays / 7)

        if (diffInMinutes < 1) {
            return 'Just now'
        } else if (diffInMinutes < 60) {
            return `${diffInMinutes} minute${diffInMinutes !== 1 ? 's' : ''} ago`
        } else if (diffInHours < 24) {
            return `${diffInHours} hour${diffInHours !== 1 ? 's' : ''} ago`
        } else if (diffInDays < 7) {
            return `${diffInDays} day${diffInDays !== 1 ? 's' : ''} ago`
        } else if (diffInWeeks < 4) {
            return `${diffInWeeks} week${diffInWeeks !== 1 ? 's' : ''} ago`
        } else {
            return date.toLocaleDateString()
        }
    }
}
export default toNative(Notifications)
</script>

<style scoped>
.container {
    max-width: 800px;
}

.nav-tabs .nav-link {
    cursor: pointer;
}
</style>
