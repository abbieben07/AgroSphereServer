<template>
	<App title="Plot details">
		<Block>
			<template #header>
				<h2 class="block-title text-break">{{ plot.title }}</h2>
			</template>
			<template #actions>
				<Link class="btn btn-sm btn-primary" :href="plot.update">Update Plot</Link>
			</template>
			<dl class="row g-4 mb-0">
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Farm</dt>
					<dd class="mb-0 text-break">{{ plot.farm ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Soil</dt>
					<dd class="mb-0 text-break">{{ plot.soil_label ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Cultivations</dt>
					<dd class="mb-0 text-break">{{ plot.cultivations ?? '—' }}</dd>
				</div>
			</dl>
			<template #footer>
				<Link :href="route('plot.page.group')">Back to Plots</Link>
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
	readonly plot!: Record<string, string | number | null> & { update: string }
}

export default toNative(Single)
</script>
