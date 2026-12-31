<template>
	<Auth title="Reset password">
		<p>Choose a new password for {{ email }}.</p>
		<AccountForm :action="route('auth.ajax.password.reset')" :extra="{ email, token }" submit-label="Reset password">
			<Row>
				<Col cols="12">
					<PasswordField id="password" v-model="form_data.password" name="password" label="New password" autocomplete="new-password" rules="required|min:8" meter autofocus />
				</Col>
				<Col cols="12">
					<PasswordField id="password_confirmation" v-model="form_data.password_confirmation" name="password_confirmation" label="Confirm new password" autocomplete="new-password" rules="required|confirmed:@password" />
				</Col>
			</Row>
		</AccountForm>
		<Link class="d-inline-block mt-4" :href="route('auth.page.password.recover')">Request another link</Link>
	</Auth>
</template>

<script lang="ts">
import AccountForm from '@/vue/components/AccountForm.vue'
import Col from '@/vue/components/Col.vue'
import Link from '@/vue/components/Link.vue'
import PasswordField from '@/vue/components/PasswordField.vue'
import Row from '@/vue/components/Row.vue'
import Auth from '@/vue/templates/Auth.vue'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Auth, AccountForm, Col, Link, Row, PasswordField } })
class ResetPassword extends Vue {
	@Prop({ type: String, required: true })
	readonly email!: string

	@Prop({ type: String, required: true })
	readonly token!: string

	form_data = { password: '', password_confirmation: '' }
}
export default toNative(ResetPassword)
</script>
