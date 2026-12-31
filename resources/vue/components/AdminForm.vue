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
				<SelectField id="role" v-model="form_data.role" name="role" label="Role" rules="required">
					<option v-for="item in roles" :key="item.value" :value="item.value">{{ item.name }}</option>
				</SelectField>
			</Col>
			<Col v-if="!admin" class="col-12 col-md-6">
				<PasswordField id="password" v-model="form_data.password" name="password" label="Password" rules="required" autocomplete="new-password" />
			</Col>
			<Col v-if="!admin" class="col-12 col-md-6">
				<PasswordField id="password_confirmation" v-model="form_data.password_confirmation" name="password_confirmation" label="Confirm password" rules="required" autocomplete="new-password" />
			</Col>
		</Row>
		<div class="d-flex justify-content-end gap-2">
			<Link :href="admin?.single ?? route('admin.page.group')" class="btn btn-alt-secondary">Cancel</Link>
			<Button id="action" class="btn btn-primary" :loading :action="{ normal: admin ? 'Update Admin' : 'Create Admin', loading: 'Saving…' }" />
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
import SelectField from '@/vue/components/SelectField.vue'
import { router } from '@inertiajs/vue3'
import { isAxiosError } from 'axios'
import { Component, Prop, Ref, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Alert, Button, Col, Form, InputField, Link, PasswordField, Row, SelectField } })
class AdminForm extends Vue {
	@Prop({ type: Object, default: null })
	readonly admin!: (Record<string, unknown> & { single: string; id: number }) | null

	@Ref('form')
	readonly form!: InstanceType<typeof Form>

	@Ref('alert')
	readonly alert!: InstanceType<typeof Alert>

	loading = false
	form_data = {
		firstname: '',
		lastname: '',
		email: '',
		role: 'manager',
		password: '',
		password_confirmation: '',
	}

	get roles() {
		return this.$page.props.roles as Array<{ name: string; value: string }>
	}

	created() {
		if (!this.admin) return
		this.form_data.firstname = String(this.admin.firstname ?? '')
		this.form_data.lastname = String(this.admin.lastname ?? '')
		this.form_data.email = String(this.admin.email ?? '')
		this.form_data.role = String(this.admin.role ?? '')
	}

	async onSubmit(payload: Record<string, string>) {
		if (this.loading) return
		this.loading = true
		this.alert.hide()
		try {
			const response = this.admin ? await this.$http.put(this.route('admin.ajax.update', { admin: this.admin.id }), payload) : await this.$http.post(this.route('admin.ajax.create'), payload)
			router.visit(response.data.admin.single)
		} catch (error) {
			const data = isAxiosError(error) ? error.response?.data : null
			this.form.setErrors(data?.errors ?? {})
			this.alert.setErrors(data?.errors ? Object.values<string[]>(data.errors).flat() : [data?.message ?? 'Unable to save. Please try again.'])
		} finally {
			this.loading = false
		}
	}
}

export default toNative(AdminForm)
</script>
