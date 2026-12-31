<template>
	<App title="Admins">
		<Row>
			<Col>
				<Block>
					<template #header>
						<h2 class="block-title">Admins</h2>
					</template>
					<Datatable :options />
				</Block>
			</Col>
		</Row>
	</App>
</template>

<script lang="ts">
import App from '@/vue/templates/App.vue'
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import Datatable, { Column } from '@/vue/components/Datatable.vue'
import Row from '@/vue/components/Row.vue'
import { router } from '@inertiajs/vue3'
import type { Config } from 'datatables.net-bs5'
import { Component, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Col, Datatable, Row } })
class Group extends Vue {
	get options(): Config {
		return {
			ajax: { url: this.route('admin.ajax.table'), method: 'GET' },
			buttons: [{ extend: 'create', text: 'Create Admin', action: () => router.visit(this.route('admin.page.create')) }, 'refresh'],
			columns: [Column.text('id', 'Id'), Column.text('fullname', 'Name', 'lastname'), Column.text('email', 'Email'), Column.text('role_label', 'Role', 'role'), Column.text('status', 'Status', ''), Column.actions()],
			select: false,
			order: [[1, 'asc']],
		}
	}
}

export default toNative(Group)
</script>
