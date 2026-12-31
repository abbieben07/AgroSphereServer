<template>
	<App title="Create User">
		<Row>
			<Col class="col-12 col-xl-8 offset-xl-2">
				<Block>
					<template #header>
						<h2 class="block-title">Create User</h2>
					</template>
					<UserForm />
				</Block>
			</Col>
		</Row>
	</App>
</template>

<script lang="ts">
import App from '@/vue/templates/App.vue'
import Block from '@/vue/components/Block.vue'
import Col from '@/vue/components/Col.vue'
import UserForm from '@/vue/components/UserForm.vue'
import Row from '@/vue/components/Row.vue'
import { Component, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { App, Block, Col, UserForm, Row } })
class Create extends Vue {}

export default toNative(Create)
</script>
