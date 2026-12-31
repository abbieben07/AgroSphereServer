<template>
	<Form ref="form" @submit="onSubmit">
		<Alert ref="alert" class="alert-danger" />
		<Row>
			<Col class="col-12">
				<InputField id="title" v-model="form_data.title" name="title" label="Title" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="owner_type" @update:model-value="form_data.owner_id = ''" v-model="form_data.owner_type" name="owner_type" label="Owner type" rules="required">
					<option value="user">User</option>
					<option value="organization">Organisation</option>
				</SelectField>
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="owner_id" v-model="form_data.owner_id" name="owner_id" label="Owner" rules="required" :key="form_data.owner_type">
					<option v-for="owner in owners" :key="owner.id" :value="owner.id">{{ owner.name }} (#{{ owner.id }})</option>
				</SelectField>
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="area_id" v-model="form_data.area_id" name="area_id" label="Local government area" rules="required">
					<optgroup v-for="state in states" :key="state.id" :label="state.label">
						<option v-for="area in state.areas" :key="area.id" :value="area.id">{{ area.label }}</option>
					</optgroup>
				</SelectField>
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="street" v-model="form_data.street" name="street" label="Street" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="city" v-model="form_data.city" name="city" label="City" />
			</Col>
			<Col class="col-12">
				<TextareaField id="location" v-model="form_data.location" name="location" label="Farm boundary (GeoJSON polygon)" rules="required" style="height: 9rem" />
				<small class="text-muted">Paste a Polygon or Feature with a closed ring of longitude and latitude pairs.</small>
			</Col>
		</Row>
		<div class="d-flex justify-content-end gap-2">
			<Link :href="farm?.single ?? route('farm.page.group')" class="btn btn-alt-secondary">Cancel</Link>
			<Button id="action" class="btn btn-primary" :loading :action="{ normal: farm ? 'Update Farm' : 'Create Farm', loading: 'Saving…' }" />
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
import TextareaField from '@/vue/components/TextareaField.vue'
import { router } from '@inertiajs/vue3'
import { isAxiosError } from 'axios'
import { Component, Prop, Ref, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Alert, Button, Col, Form, InputField, Link, Row, SelectField, TextareaField } })
class FarmForm extends Vue {
	@Prop({ type: Object, default: null })
	readonly farm!: (Record<string, unknown> & { single: string; slug: string }) | null

	@Ref('form')
	readonly form!: InstanceType<typeof Form>

	@Ref('alert')
	readonly alert!: InstanceType<typeof Alert>

	loading = false
	form_data = {
		title: '',
		owner_type: 'user',
		owner_id: '',
		area_id: '',
		street: '',
		city: '',
		location: '',
	}

	get states() {
		return this.$page.props.states as Array<{ id: string; label: string; areas: Array<{ id: string; label: string }> }>
	}

	get owners() {
		if (this.form_data.owner_type === 'user') return this.$page.props.users as Array<{ id: number; name: string }>
		const organizations = this.$page.props.organizations as Array<{ id: number; title: string }>
		return organizations.map((item) => ({ id: item.id, name: item.title }))
	}

	created() {
		if (!this.farm) return
		this.form_data.title = String(this.farm.title ?? '')
		this.form_data.owner_type = String(this.farm.owner_type ?? '')
		this.form_data.owner_id = String(this.farm.owner_id ?? '')
		this.form_data.area_id = String(this.farm.area_id ?? '')
		this.form_data.street = String(this.farm.street ?? '')
		this.form_data.city = String(this.farm.city ?? '')
		this.form_data.location = this.farm.location ? JSON.stringify(this.farm.location) : ''
	}

	async onSubmit() {
		if (this.loading) return
		this.loading = true
		this.alert.hide()
		try {
			const response = this.farm ? await this.$http.put(this.route('farm.ajax.update', { farm: this.farm.slug }), this.form_data) : await this.$http.post(this.route('farm.ajax.create'), this.form_data)
			router.visit(response.data.farm.single)
		} catch (error) {
			const data = isAxiosError(error) ? error.response?.data : null
			this.form.setErrors(data?.errors ?? {})
			this.alert.setErrors(data?.errors ? Object.values<string[]>(data.errors).flat() : [data?.message ?? 'Unable to save. Please try again.'])
		} finally {
			this.loading = false
		}
	}
}

export default toNative(FarmForm)
</script>
