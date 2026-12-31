<script lang="ts">
import Auth from '@/vue/templates/Auth.vue'
import AccountForm from '@/vue/components/AccountForm.vue'
import { Link, router } from '@inertiajs/vue3'
import { Component, Prop, Vue, Watch, toNative } from 'vue-facing-decorator'

@Component({ components: { Auth, AccountForm, Link } })
class VerifyContact extends Vue {
	@Prop({ type: String, required: true })
	readonly channel!: 'phone' | 'email'

	@Prop({ type: String, required: true })
	readonly destination!: string

	@Prop({ type: Number, default: null })
	readonly retryAfter!: number | null

	sending = false
	error = ''
	remaining = 0
	timer?: ReturnType<typeof setInterval>

	beforeUnmount() {
		clearInterval(this.timer)
	}

	get sent() {
		return this.retryAfter !== null
	}

	mounted() {
		this.countdown()
	}

	@Watch('retryAfter')
	countdown() {
		clearInterval(this.timer)
		this.remaining = this.retryAfter ?? 0
		if (this.remaining > 0) {
			this.timer = setInterval(() => {
				if (--this.remaining <= 0) clearInterval(this.timer)
			}, 1000)
		}
	}

	send() {
		this.sending = true
		this.error = ''
		router.post(
			this.route('auth.ajax.contact.code'),
			{},
			{
				onError: (errors) => {
					this.error = Object.values(errors).flat()[0] || 'Could not send a code. Please try again.'
				},
				onSuccess: () => {
					this.countdown()
				},
				onFinish: () => {
					this.sending = false
				},
			},
		)
	}
}
export default toNative(VerifyContact)
</script>
<template>
	<Auth :title="channel === 'email' ? 'Verify your email address' : 'Verify your phone number'">
		<p class="text-break">
			To finish signing in, verify <strong>{{ destination }}</strong> with a six-digit code.
		</p>
		<div v-if="error" role="alert" class="mb-3">{{ error }}</div>
		<p v-if="sent" role="status">Enter the code within 5 minutes of receiving it.</p>
		<AccountForm v-if="sent" :key="destination" :action="route('auth.ajax.contact.verify')" submit-label="Verify and continue">
			<label>Verification code<input name="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus /></label>
		</AccountForm>
		<button type="button" class="btn w-100" :class="sent ? 'btn-link mt-2' : 'btn-primary'" :disabled="sending || remaining > 0" @click="send">{{ sending ? 'Sending…' : remaining ? 'Resend code in ' + remaining + 's' : sent ? 'Resend code' : 'Send verification code' }}</button>
		<div class="text-center mt-3"><Link :href="route('logout')" as="button" method="post" class="btn btn-link">Log out</Link></div>
	</Auth>
</template>
