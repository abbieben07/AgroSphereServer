<template>
	<Form ref="form" @submit="onSubmit">
		<Alert ref="alert" class="alert-danger" />
		<Row>
			<Col class="col-12">
				<InputField id="title" v-model="form_data.title" name="title" label="Title" rules="required" />
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="farm_id" v-model="form_data.farm_id" name="farm_id" label="Farm" rules="required">
					<option v-for="farm in farms" :key="farm.id" :value="farm.id">{{ farm.title }} (#{{ farm.id }})</option>
				</SelectField>
			</Col>
			<Col class="col-12 col-md-6">
				<SelectField id="soil" v-model="form_data.soil" name="soil" label="Soil" rules="required">
					<option v-for="item in soils" :key="item.value" :value="item.value">{{ item.name }}</option>
				</SelectField>
			</Col>
			<Col class="col-12">
				<TextareaField id="boundary" v-model="form_data.boundary" name="boundary" label="Plot boundary (optional GeoJSON polygon)" style="height: 9rem" />
				<small class="text-muted">Paste a Polygon or Feature with a closed ring of longitude and latitude pairs.</small>
			</Col>
		</Row>
		<div class="d-flex justify-content-end gap-2">
			<Link :href="plot?.single ?? route('plot.page.group')" class="btn btn-alt-secondary">Cancel</Link>
			<Button id="action" class="btn btn-primary" :loading :action="{ normal: plot ? 'Update Plot' : 'Create Plot', loading: 'Saving…' }" />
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
class PlotForm extends Vue {
	@Prop({ type: Object, default: null })
	readonly plot!: (Record<string, unknown> & { single: string; id: number }) | null

	@Ref('form')
	readonly form!: InstanceType<typeof Form>

	@Ref('alert')
	readonly alert!: InstanceType<typeof Alert>

	loading = false
	form_data = {
		title: '',
		farm_id: '',
		soil: '',
		boundary: '',
	}

	get soils() {
		return this.$page.props.soils as Array<{ name: string; value: string }>
	}

	get farms() {
		return this.$page.props.farms as Array<{ id: number; title: string }>
	}

	created() {
		if (!this.plot) return
		this.form_data.title = String(this.plot.title ?? '')
		this.form_data.farm_id = String(this.plot.farm_id ?? '')
		this.form_data.soil = String(this.plot.soil ?? '')
		this.form_data.boundary = this.plot.boundary ? JSON.stringify(this.plot.boundary) : ''
	}

	async onSubmit() {
		if (this.loading) return
		this.loading = true
		this.alert.hide()
		try {
			const response = this.plot ? await this.$http.put(this.route('plot.ajax.update', { plot: this.plot.id }), this.form_data) : await this.$http.post(this.route('plot.ajax.create'), this.form_data)
			router.visit(response.data.plot.single)
		} catch (error) {
			const data = isAxiosError(error) ? error.response?.data : null
			this.form.setErrors(data?.errors ?? {})
			this.alert.setErrors(data?.errors ? Object.values<string[]>(data.errors).flat() : [data?.message ?? 'Unable to save. Please try again.'])
		} finally {
			this.loading = false
		}
	}
}

export default toNative(PlotForm)
</script>
