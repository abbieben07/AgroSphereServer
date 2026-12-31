<template>
	<Auth title="Forgot password?">
		<p>Enter your admin email address to receive a reset link.</p>
		<AccountForm :action="route('auth.ajax.password.recover')" submit-label="Send reset link">
			<Row>
				<Col>
					<InputField id="email" v-model="form_data.email" name="email" type="email" label="Email address" rules="required|email" autocomplete="email" autofocus />
				</Col>
			</Row>
		</AccountForm>
		<Link class="d-inline-block mt-4" :href="route('login')">Back to login</Link>
	</Auth>
</template>

<script lang="ts">
import AccountForm from '@/vue/components/AccountForm.vue'
import Col from '@/vue/components/Col.vue'
import InputField from '@/vue/components/InputField.vue'
import Link from '@/vue/components/Link.vue'
import Row from '@/vue/components/Row.vue'
import Auth from '@/vue/templates/Auth.vue'
import { Component, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Auth, AccountForm, Col, Link, Row, InputField } })
class RecoverPassword extends Vue {
	form_data = { email: '' }
}
export default toNative(RecoverPassword)
</script>
