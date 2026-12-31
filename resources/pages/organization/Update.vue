<template>
	<App title="Update Organisation">
		<Row>
			<Col class="col-12 col-xl-8 offset-xl-2">
				<Block>
					<template #header>
						<h2 class="block-title">Update Organisation</h2>
					</template>
					<OrganizationForm :organization="organization" />
				</Block>
			</Col>
		</Row>
	</App>
</template>

<script lang="ts">
import App from '@/vue/templates/App.vue'
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import OrganizationForm from '@/vue/components/OrganizationForm.vue'
import Row from '@/vue/components/Row.vue'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Col, OrganizationForm, Row } })
class Update extends Vue {
	@Prop({ type: Object, required: true })
	readonly organization!: Record<string, unknown> & { single: string; id: number }
}

export default toNative(Update)
</script>
