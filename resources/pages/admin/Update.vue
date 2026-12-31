<template>
	<App title="Update Admin">
		<Row>
			<Col class="col-12 col-xl-8 offset-xl-2">
				<Block>
					<template #header>
						<h2 class="block-title">Update Admin</h2>
					</template>
					<AdminForm :admin="admin" />
				</Block>
			</Col>
		</Row>
	</App>
</template>

<script lang="ts">
import App from '@/vue/templates/App.vue'
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import AdminForm from '@/vue/components/AdminForm.vue'
import Row from '@/vue/components/Row.vue'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Col, AdminForm, Row } })
class Update extends Vue {
	@Prop({ type: Object, required: true })
	readonly admin!: Record<string, unknown> & { single: string; id: number }
}

export default toNative(Update)
</script>
