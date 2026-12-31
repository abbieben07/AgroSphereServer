<template>
	<App title="Crop details">
		<Block>
			<template #header>
				<h2 class="block-title text-break">{{ crop.name }}</h2>
			</template>
			<template #actions>
				<Link class="btn btn-sm btn-primary" :href="crop.update">Update Crop</Link>
			</template>
			<dl class="row g-4 mb-0">
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Code</dt>
					<dd class="mb-0 text-break">{{ crop.code ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Scientific name</dt>
					<dd class="mb-0 text-break">{{ crop.scientific_name ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Category</dt>
					<dd class="mb-0 text-break">{{ crop.category_label ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Lifecycle</dt>
					<dd class="mb-0 text-break">{{ crop.lifecycle_label ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Varieties</dt>
					<dd class="mb-0 text-break">{{ crop.varieties ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Family</dt>
					<dd class="mb-0 text-break">{{ crop.family ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Photosynthetic pathway</dt>
					<dd class="mb-0 text-break">{{ crop.pathway_label ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Days to germination</dt>
					<dd class="mb-0 text-break">{{ crop.germination_days ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Days to maturity</dt>
					<dd class="mb-0 text-break">{{ crop.maturity_days ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Description</dt>
					<dd class="mb-0 text-break">{{ crop.description ?? '—' }}</dd>
				</div>
			</dl>
			<template #footer>
				<Link :href="route('crop.page.group')">Back to Crops</Link>
			</template>
		</Block>
	</App>
</template>

<script lang="ts">
import App from '@/vue/templates/App.vue'
import Block from '@/vue/components/Block.vue'
import Link from '@/vue/components/Link.vue'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Link } })
class Single extends Vue {
	@Prop({ type: Object, required: true })
	readonly crop!: Record<string, string | number | null> & { update: string }
}

export default toNative(Single)
</script>
