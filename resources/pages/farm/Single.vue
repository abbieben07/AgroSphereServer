<template>
	<App title="Farm details">
		<Block>
			<template #header>
				<h2 class="block-title text-break">{{ farm.title }}</h2>
			</template>
			<template #actions>
				<Link class="btn btn-sm btn-primary" :href="farm.update">Update Farm</Link>
			</template>
			<dl class="row g-4 mb-0">
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Local government area</dt>
					<dd class="mb-0 text-break">{{ farm.area ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Plots</dt>
					<dd class="mb-0 text-break">{{ farm.plots ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Owner</dt>
					<dd class="mb-0 text-break">{{ farm.owner ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Street</dt>
					<dd class="mb-0 text-break">{{ farm.street ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">City</dt>
					<dd class="mb-0 text-break">{{ farm.city ?? '—' }}</dd>
				</div>
			</dl>
			<template #footer>
				<Link :href="route('farm.page.group')">Back to Farms</Link>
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
	readonly farm!: Record<string, string | number | null> & { update: string }
}

export default toNative(Single)
</script>
