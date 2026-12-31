<template>
	<Form ref="form" @submit="onSubmit">
		<Alert ref="alert" class="alert-danger" />
		<Row>
			<Col class="col-12 col-md-6">
				<InputField id="firstname" v-model="form_data.firstname" name="firstname" label="First name" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="lastname" v-model="form_data.lastname" name="lastname" label="Last name" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="email" v-model="form_data.email" name="email" label="Email" rules="required" type="email" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="phone" v-model="form_data.phone" name="phone" label="Phone" rules="required" type="tel" />
			</Col>
			<Col v-if="!user" class="col-12 col-md-6">
				<PasswordField id="password" v-model="form_data.password" name="password" label="Password" rules="required" autocomplete="new-password" />
			</Col>
			<Col v-if="!user" class="col-12 col-md-6">
				<PasswordField id="password_confirmation" v-model="form_data.password_confirmation" name="password_confirmation" label="Confirm password" rules="required" autocomplete="new-password" />
			</Col>
		</Row>
		<div class="d-flex justify-content-end gap-2">
			<Link :href="user?.single ?? route('user.page.group')" class="btn btn-alt-secondary">Cancel</Link>
			<Button id="action" class="btn btn-primary" :loading :action="{ normal: user ? 'Update User' : 'Create User', loading: 'Saving…' }" />
		</div>
	</Form>
</template>

<script lang="ts">
import Alert from '@/vue/components/Alert.vue'
import Button from '@/vue/components/Button.vue'
import Col from '@/vue/components/Col.vue'
import Form from '@/vue/components/Form.vue'
import InputField from '@/vue/components/InputField.vue'
import Link from '@/vue/components/Link.vue'
import PasswordField from '@/vue/components/PasswordField.vue'
import Row from '@/vue/components/Row.vue'
import { router } from '@inertiajs/vue3'
import { isAxiosError } from 'axios'
import { Component, Prop, Ref, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Alert, Button, Col, Form, InputField, Link, PasswordField, Row } })
class UserForm extends Vue {
	@Prop({ type: Object, default: null })
	readonly user!: (Record<string, unknown> & { single: string; id: number }) | null

	@Ref('form')
	readonly form!: InstanceType<typeof Form>

	@Ref('alert')
	readonly alert!: InstanceType<typeof Alert>

	loading = false
	form_data = {
		firstname: '',
		lastname: '',
		email: '',
		phone: '',
		password: '',
		password_confirmation: '',
	}

	created() {
		if (!this.user) return
		this.form_data.firstname = String(this.user.firstname ?? '')
		this.form_data.lastname = String(this.user.lastname ?? '')
		this.form_data.email = String(this.user.email ?? '')
		this.form_data.phone = String(this.user.phone ?? '')
	}

	async onSubmit(payload: Record<string, string>) {
		if (this.loading) return
		this.loading = true
		this.alert.hide()
		try {
			const response = this.user ? await this.$http.put(this.route('user.ajax.update', { user: this.user.id }), payload) : await this.$http.post(this.route('user.ajax.create'), payload)
			router.visit(response.data.user.single)
		} catch (error) {
			const data = isAxiosError(error) ? error.response?.data : null
			this.form.setErrors(data?.errors ?? {})
			this.alert.setErrors(data?.errors ? Object.values<string[]>(data.errors).flat() : [data?.message ?? 'Unable to save. Please try again.'])
		} finally {
			this.loading = false
		}
	}
}

export default toNative(UserForm)
</script>
