<template>
	<main class="min-vh-100 bg-body-light">
		<header class="bg-white border-bottom">
			<div class="container py-3 d-flex align-items-center justify-content-between flex-wrap gap-3">
				<strong class="fs-4 text-primary">AgroSphere</strong>
				<div class="d-flex align-items-center gap-3">
					<span>{{ auth.user.fullname }}</span>
					<Link :href="route('logout')" method="post" as="button" class="btn btn-outline-secondary">Log out</Link>
				</div>
			</div>
		</header>
		<div class="container py-5">
			<Head title="Admin dashboard" />
			<h1 class="mb-4">Admin dashboard</h1>
			<Row>
				<Col v-for="(label, key) in labels" :key="key" class="col-12 col-md-4">
					<Block>
						<h2 class="h6 text-muted">{{ label }}</h2>
						<div class="fs-2 fw-bold">{{ counters[key].toLocaleString() }}</div>
					</Block>
				</Col>
			</Row>
		</div>
	</main>
</template>

<script lang="ts">
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import Link from '@/vue/components/Link.vue'
import Row from '@/vue/components/Row.vue'
import { Head } from '@inertiajs/vue3'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Block, Col, Head, Link, Row } })
class Dashboard extends Vue {
	@Prop({ type: Object, required: true })
	readonly auth!: { user: { fullname: string } }

	@Prop({ type: Object, required: true })
	readonly counters!: { farmers: number; organizations: number; farms: number }

	labels = { farmers: 'Farmers', organizations: 'Organisations', farms: 'Farms' }
}
export default toNative(Dashboard)
</script>
