<template>
	<App title="Crops">
		<Row>
			<Col>
				<Block>
					<template #header>
						<h2 class="block-title">Crops</h2>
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
			ajax: { url: this.route('crop.ajax.table'), method: 'GET' },
			buttons: [{ extend: 'create', text: 'Create Crop', action: () => router.visit(this.route('crop.page.create')) }, 'refresh'],
			columns: [Column.text('id', 'Id'), Column.text('name', 'Name'), Column.text('code', 'Code'), Column.text('scientific_name', 'Scientific name', ''), Column.text('category_label', 'Category', 'category'), Column.text('lifecycle_label', 'Lifecycle', 'lifecycle'), Column.text('varieties', 'Varieties', ''), Column.actions()],
			select: false,
			order: [[1, 'asc']],
		}
	}
}

export default toNative(Group)
</script>
