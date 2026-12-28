<template>
    <App title="Search Results">
        <!-- <Input v-model="search" label="Search..." /> -->
        <!-- <Row class="mb-3">
            <Col>
                <QueryBuilder :filters :rules @search="onSearch" />
            </Col>
        </Row> -->

        <Row class="mt-3">
            <Col>
            <Block>
                <template #header>
                    <h3 class="block-title">companies</h3>
                </template>

                <div class="text-center">
                    <ul class="list-group w-100 text-start" v-if="companies.data.length > 0">
                        <li v-for="organization in companies.data" :key="organization.id" class="list-group-item">
                            <Link :href="organization.url?.single">
                            <div>
                                <span class="text-primary fs-3">{{ organization.title }}</span>
                                <div class="d-flex justify-content-between fs-6">
                                    <span class="text-muted">Email: {{ organization.email }}</span>
                                    <span class="text-muted">Phone: {{ organization.phone }}</span>
                                </div>
                            </div>
                            </Link>
                        </li>
                    </ul>
                    <span v-else class="text-info fs-2"> No companies Found</span>
                </div>
                <Pagination v-if="companies.meta.last_page > 1" :pages="companies.meta.last_page" :current="companies.meta.current_page" class="mt-3" @page="onPage" />
            </Block>
            </Col>
        </Row>
        <Row class="mt-3">
            <Col>
            <Block>
                <template #header>
                    <h3 class="block-title">Users</h3>
                </template>

                <div class="text-center">
                    <ul class="list-group w-100 text-start" v-if="users.data.length > 0">
                        <li v-for="user in users.data" :key="user.id" class="list-group-item">
                            <Link :href="user.url?.single">
                            <div>
                                <span class="text-primary fs-3">{{ user.name }}</span>
                                <div class="d-flex justify-content-between fs-6">
                                    <span class="text-muted">Email: {{ user.email }}</span>
                                    <span class="text-muted">Role: {{ user.role }}</span>
                                </div>
                            </div>
                            </Link>
                        </li>
                    </ul>
                    <span v-else class="text-info fs-2"> No Users Found</span>
                </div>
                <Pagination v-if="users.meta.last_page > 1" :pages="users.meta.last_page" :current="users.meta.current_page" class="mt-3" @page="onPage" />
            </Block>
            </Col>
        </Row>
    </App>
</template>

<script lang="ts">
import Block from '@/vue/components/Block.vue'
import Input from '@/vue/components/Input.vue'
import Link from '@/vue/components/Link.vue'
import Pagination from '@/vue/components/Pagination.vue'
//import QueryBuilder from '@/vue/components/QueryBuilder.vue'
import Company from '@/models/Company'
import User from '@/models/User'
import Col from '@/vue/components/Col.vue'
import Row from '@/vue/components/Row.vue'
import App from '@/vue/templates/App.vue'
import { router, usePage } from '@inertiajs/vue3'
import qs from 'qs'
import { Component, Prop, Setup, Vue, toNative } from 'vue-facing-decorator'

@Component({
    components: {
        App,
        Block,
        Link,
        Input,
        //QueryBuilder,
        Pagination,
        Col,
        Row,
    },
})
class Search extends Vue {
    search = ''

    @Setup(() => usePage())
    readonly page!: ReturnType<typeof usePage>

    @Prop({ type: Object, default: () => { } })
    readonly companies!: Company[]

    @Prop({ type: Object, default: () => { } })
    readonly users!: User[]

    get filters() {
        return [
            {
                id: 'organization_name',
                type: 'string',
                label: 'Organization Name',
            },
            {
                id: 'user_name',
                type: 'string',
                label: 'User Name',
            },
            {
                id: 'user_email',
                type: 'string',
                label: 'User Email',
            },
        ]
    }

    get query() {
        return qs.parse(location.search, { ignoreQueryPrefix: true })
    }

    get rules() {
        return this.query.filter
    }

    onPage(page: number) {
        const query = {
            ...this.query,
            page,
        }
        router.visit(this.route('search.page', query), { only: ['companies', 'users'] })
    }

    onSearch(rules: any[]) {
        const query = {
            ...this.query,
            filter: rules,
        }
        router.visit(this.route('search.page', query), { only: ['companies', 'users'] })
    }
}

export default toNative(Search)
</script>
