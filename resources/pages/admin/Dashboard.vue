<template>
    <App title="Admin dashboard">
        <Row>
            <Col v-for="(card, key) in cards" :key="key" class="col-12 col-md-4">
                <Block>
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <div>
                            <h2 class="h6 text-muted mb-1">{{ card.label }}</h2>
                            <div class="fs-2 fw-bold">{{ counters[key].toLocaleString() }}</div>
                        </div>
                        <span class="item item-rounded bg-primary-lighter text-primary">
                            <i class="fas fa-lg" :class="card.icon" aria-hidden="true"></i>
                        </span>
                    </div>
                </Block>
            </Col>
        </Row>
    </App>
</template>

<script lang="ts">
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import Row from '@/vue/components/Row.vue'
import App from '@/vue/templates/App.vue'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Col, Row } })
class Dashboard extends Vue {
    @Prop({ type: Object, required: true })
    readonly counters!: { farmers: number; organizations: number; farms: number }

    cards = {
        farmers: { label: 'Farmers', icon: 'fa-users' },
        organizations: { label: 'Organisations', icon: 'fa-building' },
        farms: { label: 'Farms', icon: 'fa-seedling' },
    }
}

export default toNative(Dashboard)
</script>
