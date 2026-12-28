<script lang="ts">
import Auth from '@/vue/templates/Auth.vue'
import { Link } from '@inertiajs/vue3'
import AccountForm from '@/vue/components/AccountForm.vue'
import { Component, Vue, toNative } from 'vue-facing-decorator'
@Component({ components: { Auth, Link, AccountForm } })
class Login extends Vue {}
export default toNative(Login)
</script>
<template>
	<Auth title="Log in">
		<AccountForm :action="route('login.store')" submit-label="Log in">
			<label>Email or verified phone number<input class="form-control" name="email" autocomplete="username" required autofocus placeholder="Email or +234…" /></label>
			<label>Password<input class="form-control" name="password" type="password" autocomplete="current-password" required /></label>
			<div class="d-flex justify-content-between flex-wrap gap-2">
				<label><input type="checkbox" name="remember" value="1" class="form-check-input me-1" /> Remember me</label>
				<Link :href="route('auth.page.password.recover')">Forgot password?</Link>
			</div>
		</AccountForm>
		<p class="mt-4">New to AgroSphere? <Link :href="route('register')">Register as a farmer</Link></p>
	</Auth>
</template>
