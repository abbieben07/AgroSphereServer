<template>
	<App title="Organisation details">
		<Block>
			<template #header>
				<h2 class="block-title text-break">{{ organization.title }}</h2>
			</template>
			<template #actions>
				<Link class="btn btn-sm btn-primary" :href="organization.update">Update Organisation</Link>
			</template>
			<dl class="row g-4 mb-0">
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">CAC number</dt>
					<dd class="mb-0 text-break">{{ organization.cac ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Email</dt>
					<dd class="mb-0 text-break">{{ organization.email ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Members</dt>
					<dd class="mb-0 text-break">{{ organization.users ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Farms</dt>
					<dd class="mb-0 text-break">{{ organization.farms ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Phone</dt>
					<dd class="mb-0 text-break">{{ organization.phone ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Website</dt>
					<dd class="mb-0 text-break">{{ organization.website ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Street</dt>
					<dd class="mb-0 text-break">{{ organization.street ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">City</dt>
					<dd class="mb-0 text-break">{{ organization.city ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Local government area</dt>
					<dd class="mb-0 text-break">{{ organization.area ?? '—' }}</dd>
				</div>
			</dl>
			<template #footer>
				<Link :href="route('organization.page.group')">Back to Organisations</Link>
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
	readonly organization!: Record<string, string | number | null> & { update: string }
}

export default toNative(Single)
</script>
