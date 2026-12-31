<template>
	<Form ref="form" @submit="onSubmit">
		<Alert ref="alert" class="alert-danger" />
		<Row>
			<Col class="col-12 col-md-6">
				<InputField id="name" v-model="form_data.name" name="name" label="Name" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="code" v-model="form_data.code" name="code" label="Code" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="family" v-model="form_data.family" name="family" label="Family" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="genus" v-model="form_data.genus" name="genus" label="Genus" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="species" v-model="form_data.species" name="species" label="Species" />
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="category" v-model="form_data.category" name="category" label="Category">
					<option v-for="item in categories" :key="item.value" :value="item.value">{{ item.name }}</option>
				</SelectField>
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="lifecycle" v-model="form_data.lifecycle" name="lifecycle" label="Lifecycle">
					<option v-for="item in lifecycles" :key="item.value" :value="item.value">{{ item.name }}</option>
				</SelectField>
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="photosynthetic_pathway" v-model="form_data.photosynthetic_pathway" name="photosynthetic_pathway" label="Photosynthetic pathway">
					<option v-for="item in pathways" :key="item.value" :value="item.value">{{ item.name }}</option>
				</SelectField>
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="germination_days" v-model="form_data.germination_days" name="germination_days" label="Days to germination" type="number" />
			</Col>
			<Col class="col-12 col-md-6">
				<InputField id="maturity_days" v-model="form_data.maturity_days" name="maturity_days" label="Days to maturity" type="number" />
			</Col>
			<Col class="col-12">
				<TextareaField id="description" v-model="form_data.description" name="description" label="Description" style="height: 9rem" />
			</Col>
		</Row>
		<div class="d-flex justify-content-end gap-2">
			<Link :href="crop?.single ?? route('crop.page.group')" class="btn btn-alt-secondary">Cancel</Link>
			<Button id="action" class="btn btn-primary" :loading :action="{ normal: crop ? 'Update Crop' : 'Create Crop', loading: 'Saving…' }" />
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
class CropForm extends Vue {
	@Prop({ type: Object, default: null })
	readonly crop!: (Record<string, unknown> & { single: string; id: number }) | null

	@Ref('form')
	readonly form!: InstanceType<typeof Form>

	@Ref('alert')
	readonly alert!: InstanceType<typeof Alert>

	loading = false
	form_data = {
		name: '',
		code: '',
		family: '',
		genus: '',
		species: '',
		category: '',
		lifecycle: '',
		photosynthetic_pathway: '',
		germination_days: '',
		maturity_days: '',
		description: '',
	}

	get categories() {
		return this.$page.props.categories as Array<{ name: string; value: string }>
	}

	get lifecycles() {
		return this.$page.props.lifecycles as Array<{ name: string; value: string }>
	}

	get pathways() {
		return this.$page.props.pathways as Array<{ name: string; value: string }>
	}

	created() {
		if (!this.crop) return
		this.form_data.name = String(this.crop.name ?? '')
		this.form_data.code = String(this.crop.code ?? '')
		this.form_data.family = String(this.crop.family ?? '')
		this.form_data.genus = String(this.crop.genus ?? '')
		this.form_data.species = String(this.crop.species ?? '')
		this.form_data.category = String(this.crop.category ?? '')
		this.form_data.lifecycle = String(this.crop.lifecycle ?? '')
		this.form_data.photosynthetic_pathway = String(this.crop.photosynthetic_pathway ?? '')
		this.form_data.germination_days = String(this.crop.germination_days ?? '')
		this.form_data.maturity_days = String(this.crop.maturity_days ?? '')
		this.form_data.description = String(this.crop.description ?? '')
	}

	async onSubmit() {
		if (this.loading) return
		this.loading = true
		this.alert.hide()
		try {
			const response = this.crop ? await this.$http.put(this.route('crop.ajax.update', { crop: this.crop.id }), this.form_data) : await this.$http.post(this.route('crop.ajax.create'), this.form_data)
			router.visit(response.data.crop.single)
		} catch (error) {
			const data = isAxiosError(error) ? error.response?.data : null
			this.form.setErrors(data?.errors ?? {})
			this.alert.setErrors(data?.errors ? Object.values<string[]>(data.errors).flat() : [data?.message ?? 'Unable to save. Please try again.'])
		} finally {
			this.loading = false
		}
	}
}

export default toNative(CropForm)
</script>
