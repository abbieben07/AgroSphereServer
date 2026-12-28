<script lang="ts">
import { Form } from '@inertiajs/vue3'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'
@Component({ components: { Form } })
class AccountForm extends Vue {
	@Prop({ type: String, required: true })
	readonly action!: string
	@Prop({ type: String, required: true })
	readonly submitLabel!: string
	@Prop({ type: String, default: 'post' })
	readonly method!: 'post' | 'patch'
}
export default toNative(AccountForm)
</script>
<template>
	<Form :action="action" :method="method" v-slot="{ errors, processing }" :reset-on-error="['password', 'password_confirmation', 'current_password']">
		<div v-if="Object.keys(errors).length" role="alert">
			<div v-for="(error, key) in errors" :key="key">{{ error }}</div>
		</div>
		<slot />
		<button type="submit" class="btn btn-primary w-100" :disabled="processing">{{ processing ? 'Please wait…' : submitLabel }}</button>
	</Form>
</template>
