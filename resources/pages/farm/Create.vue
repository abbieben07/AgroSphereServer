<template>
	<App title="Create Farm">
		<Row>
			<Col class="col-12 col-xl-8 offset-xl-2">
				<Block>
					<template #header>
						<h2 class="block-title">Create Farm</h2>
					</template>
					<FarmForm />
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
import { Component, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Col, FarmForm, Row } })
class Create extends Vue {}

export default toNative(Create)
</script>
