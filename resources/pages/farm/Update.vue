<template>
	<App title="Update Farm">
		<Row>
			<Col class="col-12 col-xl-8 offset-xl-2">
				<Block>
					<template #header>
						<h2 class="block-title">Update Farm</h2>
					</template>
					<FarmForm :farm="farm" />
				</Block>
			</Col>
		</Row>
	</App>
</template>

<script lang="ts">
import App from '@/vue/templates/App.vue'
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import FarmForm from '@/vue/components/FarmForm.vue'
import Row from '@/vue/components/Row.vue'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Col, FarmForm, Row } })
class Update extends Vue {
	@Prop({ type: Object, required: true })
	readonly farm!: Record<string, unknown> & { single: string; slug: string }
}

export default toNative(Update)
</script>
