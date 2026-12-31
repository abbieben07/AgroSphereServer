<template>
	<App title="User details">
		<Block>
			<template #header>
				<h2 class="block-title text-break">{{ user.fullname }}</h2>
			</template>
			<template #actions>
				<Link class="btn btn-sm btn-primary" :href="user.update">Update User</Link>
			</template>
			<dl class="row g-4 mb-0">
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Email</dt>
					<dd class="mb-0 text-break">{{ user.email ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Organisations</dt>
					<dd class="mb-0 text-break">{{ user.organizations ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Directly owned farms</dt>
					<dd class="mb-0 text-break">{{ user.farms ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Phone</dt>
					<dd class="mb-0 text-break">{{ user.phone ?? '—' }}</dd>
				</div>
			</dl>
			<template #footer>
				<Link :href="route('user.page.group')">Back to Users</Link>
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
	readonly user!: Record<string, string | number | null> & { update: string }
}

export default toNative(Single)
</script>
