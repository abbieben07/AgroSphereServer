<template>
	<App title="Admin details">
		<Block>
			<template #header>
				<h2 class="block-title text-break">{{ admin.fullname }}</h2>
			</template>
			<template #actions>
				<Link class="btn btn-sm btn-primary" :href="admin.update">Update Admin</Link>
			</template>
			<dl class="row g-4 mb-0">
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Email</dt>
					<dd class="mb-0 text-break">{{ admin.email ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Role</dt>
					<dd class="mb-0 text-break">{{ admin.role_label ?? '—' }}</dd>
				</div>
				<div class="col-12 col-md-6">
					<dt class="text-muted fs-sm">Status</dt>
					<dd class="mb-0 text-break">{{ admin.status ?? '—' }}</dd>
				</div>
			</dl>
			<template #footer>
				<Link :href="route('admin.page.group')">Back to Admins</Link>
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
	readonly admin!: Record<string, string | number | null> & { update: string }
}

export default toNative(Single)
</script>
