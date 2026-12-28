<script lang="ts">
import Auth from '@/vue/templates/Auth.vue'
import { Link } from '@inertiajs/vue3'
import AccountForm from '@/vue/components/AccountForm.vue'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'
@Component({ components: { Auth, Link, AccountForm } })
class ResetPassword extends Vue {
	@Prop({ type: String, required: true })
	readonly email!: string
	@Prop({ type: String, required: true })
	readonly token!: string
}
export default toNative(ResetPassword)
</script>
<template>
	<Auth title="Reset password">
		<p>Choose a new password for {{ email }}.</p>
		<AccountForm :action="route('auth.ajax.password.reset')" submit-label="Reset password">
			<input type="hidden" name="token" :value="token" />
			<input type="hidden" name="email" :value="email" />
			<label>New password<input type="password" name="password" class="form-control" autocomplete="new-password" minlength="8" required autofocus /></label>
			<label>Confirm new password<input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" minlength="8" required /></label>
		</AccountForm>
		<Link class="d-inline-block mt-4" :href="route('auth.page.password.recover')">Request another link</Link>
	</Auth>
</template>
