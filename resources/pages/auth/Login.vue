<template>
	<Auth title="Admin login">
		<AccountForm :action="route('login.store')" submit-label="Log in">
			<Row>
				<Col cols="12">
					<InputField id="email" v-model="form_data.email" name="email" type="email" label="Email address" autocomplete="username" rules="required|email" autofocus />
				</Col>
				<Col cols="12">
					<PasswordField id="password" v-model="form_data.password" name="password" label="Password" autocomplete="current-password" rules="required" />
				</Col>
				<Col cols="12" class="d-flex justify-content-between flex-wrap gap-2">
					<CheckField id="remember" v-model="form_data.remember" name="remember" label="Remember me" />
					<Link :href="route('auth.page.password.recover')">Forgot password?</Link>
				</Col>
			</Row>
		</AccountForm>
	</Auth>
</template>

<script lang="ts">
import AccountForm from '@/vue/components/AccountForm.vue'
import CheckField from '@/vue/components/CheckField.vue'
import Col from '@/vue/components/Col.vue'
import InputField from '@/vue/components/InputField.vue'
import Link from '@/vue/components/Link.vue'
import PasswordField from '@/vue/components/PasswordField.vue'
import Row from '@/vue/components/Row.vue'
import Auth from '@/vue/templates/Auth.vue'
import { Component, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Auth, AccountForm, Col, Link, Row, InputField, PasswordField, CheckField } })
class Login extends Vue {
	form_data = { email: '', password: '', remember: false }
}
export default toNative(Login)
</script>
