<template>
	<App title="Create Plot">
		<Row>
			<Col class="col-12 col-xl-8 offset-xl-2">
				<Block>
					<template #header>
						<h2 class="block-title">Create Plot</h2>
					</template>
					<PlotForm />
				</Block>
			</Col>
		</Row>
	</App>
</template>

<script lang="ts">
import App from '@/vue/templates/App.vue'
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import PlotForm from '@/vue/components/PlotForm.vue'
import Row from '@/vue/components/Row.vue'
import { Component, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Col, PlotForm, Row } })
class Create extends Vue {}

export default toNative(Create)
</script>
