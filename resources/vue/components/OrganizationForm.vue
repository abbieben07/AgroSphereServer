<template>
	<Form ref="form" @submit="onSubmit">
		<Alert ref="alert" class="alert-danger" />
		<Row>
			<Col class="col-12 col-md-6">
				<InputField id="title" v-model="form_data.title" name="title" label="Title" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="cac" v-model="form_data.cac" name="cac" label="CAC number" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="email" v-model="form_data.email" name="email" label="Email" rules="required" type="email" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="phone" v-model="form_data.phone" name="phone" label="Phone" rules="required" type="tel" />
			</Col>
			<Col class="col-12">
				<InputField id="website" v-model="form_data.website" name="website" label="Website" type="url" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="street" v-model="form_data.street" name="street" label="Street" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="city" v-model="form_data.city" name="city" label="City" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="area_id" v-model="form_data.area_id" name="area_id" label="Local government area" rules="required">
					<optgroup v-for="state in states" :key="state.id" :label="state.label">
						<option v-for="area in state.areas" :key="area.id" :value="area.id">{{ area.label }}</option>
					</optgroup>
				</SelectField>
			</Col>
		</Row>
		<div class="d-flex justify-content-end gap-2">
			<Link :href="organization?.single ?? route('organization.page.group')" class="btn btn-alt-secondary">Cancel</Link>
			<Button id="action" class="btn btn-primary" :loading :action="{ normal: organization ? 'Update Organisation' : 'Create Organisation', loading: 'Saving…' }" />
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
import Row from '@/vue/components/Row.vue'
import SelectField from '@/vue/components/SelectField.vue'
import { router } from '@inertiajs/vue3'
import { isAxiosError } from 'axios'
import { Component, Prop, Ref, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Alert, Button, Col, Form, InputField, Link, Row, SelectField } })
class OrganizationForm extends Vue {
	@Prop({ type: Object, default: null })
	readonly organization!: (Record<string, unknown> & { single: string; id: number }) | null

	@Ref('form')
	readonly form!: InstanceType<typeof Form>

	@Ref('alert')
	readonly alert!: InstanceType<typeof Alert>

	loading = false
	form_data = {
		title: '',
		cac: '',
		email: '',
		phone: '',
		website: '',
		street: '',
		city: '',
		area_id: '',
	}

	get states() {
		return this.$page.props.states as Array<{ id: string; label: string; areas: Array<{ id: string; label: string }> }>
	}

	created() {
		if (!this.organization) return
		this.form_data.title = String(this.organization.title ?? '')
		this.form_data.cac = String(this.organization.cac ?? '')
		this.form_data.email = String(this.organization.email ?? '')
		this.form_data.phone = String(this.organization.phone ?? '')
		this.form_data.website = String(this.organization.website ?? '')
		this.form_data.street = String(this.organization.street ?? '')
		this.form_data.city = String(this.organization.city ?? '')
		this.form_data.area_id = String(this.organization.area_id ?? '')
	}

	async onSubmit() {
		if (this.loading) return
		this.loading = true
		this.alert.hide()
		try {
			const response = this.organization ? await this.$http.put(this.route('organization.ajax.update', { organization: this.organization.id }), this.form_data) : await this.$http.post(this.route('organization.ajax.create'), this.form_data)
			router.visit(response.data.organization.single)
		} catch (error) {
			const data = isAxiosError(error) ? error.response?.data : null
			this.form.setErrors(data?.errors ?? {})
			this.alert.setErrors(data?.errors ? Object.values<string[]>(data.errors).flat() : [data?.message ?? 'Unable to save. Please try again.'])
		} finally {
			this.loading = false
		}
	}
}

export default toNative(OrganizationForm)
</script>
