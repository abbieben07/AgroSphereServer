<script lang="ts">
import Auth from '@/vue/templates/Auth.vue'
import { Link } from '@inertiajs/vue3'
import AccountForm from '@/vue/components/AccountForm.vue'
import { Component, Vue, toNative } from 'vue-facing-decorator'
@Component({ components: { Auth, Link, AccountForm } })
class RecoverPassword extends Vue {}
export default toNative(RecoverPassword)
</script>
<template>
	<Auth title="Forgot password?">
		<p>Enter your account email to receive a password reset link.</p>
		<AccountForm :action="route('auth.ajax.password.recover')" submit-label="Send reset link">
			<label>Email address<input name="email" type="email" class="form-control" autocomplete="email" required autofocus /></label>
		</AccountForm>
		<Link class="d-inline-block mt-4" :href="route('login')">Back to login</Link>
	</Auth>
</template>
