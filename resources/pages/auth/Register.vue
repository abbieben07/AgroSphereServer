<script lang="ts">
import type { AddressState } from '@/models/Address'
import Auth from '@/vue/templates/Auth.vue'
import RegistrationDetails from '@/vue/components/RegistrationDetails.vue'
import { isAxiosError } from 'axios'
import { Link, router } from '@inertiajs/vue3'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'

@Component({ components: { Auth, RegistrationDetails, Link } })
class Register extends Vue {
	@Prop({ type: Array, required: true })
	readonly states!: AddressState[]

	@Prop({ type: Array, required: true })
	readonly gidTypes!: { name: string; value: string }[]

	farmerType = 'individual'
	step = 0
	phone = ''
	email = ''
	channel: 'phone' | 'email' = 'phone'
	verifiedContact = ''
	pendingContact = ''
	code = ''
	busy = false
	errors: string[] = []
	remaining = 0
	timer?: ReturnType<typeof setInterval>

	get destination() {
		return this.channel === 'phone' ? this.phone : this.email
	}

	get contact() {
		return { channel: this.channel, [this.channel]: this.destination }
	}

	get steps() {
		return this.farmerType === 'organizational' ? ['Account', 'Verify', 'Profile', 'Organisation'] : ['Account', 'Verify', 'Profile']
	}

	get action() {
		if (this.step === 0) return this.destination && [this.pendingContact, this.verifiedContact].includes(this.destination) ? 'Continue' : 'Send verification code'
		if (this.step === 1) return this.channel === 'phone' ? 'Verify phone' : 'Verify email'
		return this.step === this.steps.length - 1 ? 'Create farmer account' : 'Continue'
	}

	beforeUnmount() {
		clearInterval(this.timer)
	}

	move(step: number) {
		this.errors = []
		this.step = step
		this.$nextTick(() => this.$el.querySelector('[data-current="true"] input:not([type=radio]), [data-current="true"] input:checked')?.focus())
	}

	async challenge(verify: boolean) {
		this.busy = true
		this.errors = []
		try {
			if (verify) {
				await this.$http.post(this.route('auth.ajax.register.verify'), { ...this.contact, code: this.code })
				this.verifiedContact = this.destination
				this.pendingContact = ''
				this.code = ''
				this.move(2)
			} else {
				await this.$http.post(this.route('auth.ajax.register.code'), this.contact)
				this.verifiedContact = ''
				this.code = ''
				this.pendingContact = this.destination
				this.remaining = 60
				clearInterval(this.timer)
				this.timer = setInterval(() => {
					if (--this.remaining <= 0) clearInterval(this.timer)
				}, 1000)
				this.move(1)
			}
		} catch (error) {
			const response = isAxiosError<{ errors?: Record<string, string[]> }>(error) ? error.response : undefined
			this.errors = response?.data?.errors ? Object.values<string[]>(response.data.errors).flat() : [response?.status === 429 ? 'Too many attempts. Please wait a minute.' : 'Could not complete verification. Please try again.']
		} finally {
			this.busy = false
		}
	}

	submit(event: Event) {
		if (this.busy) return
		const form = event.currentTarget as HTMLFormElement
		for (const field of form.querySelectorAll<HTMLInputElement | HTMLSelectElement>('[data-current="true"] input, [data-current="true"] select')) {
			if (!field.reportValidity()) return
		}
		if (this.step === 0) {
			if (form.querySelector<HTMLInputElement>('[name=password]')?.value !== form.querySelector<HTMLInputElement>('[name=password_confirmation]')?.value) {
				this.errors = ['The passwords do not match.']
				return
			}
			if (this.verifiedContact && this.destination === this.verifiedContact) return this.move(2)
			if (this.pendingContact && this.destination === this.pendingContact) return this.move(1)
			return this.challenge(false)
		}
		if (this.step === 1) return this.challenge(true)
		if (this.step < this.steps.length - 1) return this.move(this.step + 1)
		this.busy = true
		router.post(this.route('auth.ajax.register'), new FormData(form), {
			preserveState: true,
			onError: (errors) => {
				const key = Object.keys(errors)[0] ?? ''
				if (errors[this.channel]) this.verifiedContact = ''
				this.move(['firstname', 'lastname', 'phone', 'email', 'channel', 'password', 'password_confirmation'].includes(key) ? 0 : key.startsWith('organization') ? 3 : 2)
				this.errors = Object.values(errors).flat()
			},
			onFinish: () => {
				this.busy = false
			},
		})
	}
}
export default toNative(Register)
</script>

<template>
	<Auth title="Register as a farmer" wide>
		<ol class="steps" aria-label="Registration progress">
			<li v-for="(label, index) in steps" :key="label" :aria-current="step === index ? 'step' : undefined" :class="{ complete: index < step }">
				<span>{{ index < step ? '✓' : index + 1 }}</span>{{ label }}
			</li>
		</ol>
		<form novalidate @submit.prevent="submit">
			<div v-if="errors.length" role="alert">
				<div v-for="error in errors" :key="error">{{ error }}</div>
			</div>
			<fieldset v-show="step === 0" :data-current="step === 0">
				<legend>Set up your account</legend>
				<div class="pair">
					<label>First name<input name="firstname" class="form-control" autocomplete="given-name" maxlength="255" required /></label>
					<label>Last name<input name="lastname" class="form-control" autocomplete="family-name" maxlength="255" required /></label>
					<label>Phone number<input name="phone" v-model.trim="phone" :readonly="busy" type="tel" class="form-control" autocomplete="tel" placeholder="0803 123 4567" required /></label>
					<label>Email address<input name="email" v-model.trim="email" :readonly="busy" class="form-control" type="email" autocomplete="email" maxlength="255" required /></label>
					<label>Password<input name="password" type="password" class="form-control" autocomplete="new-password" minlength="8" placeholder="At least 8 characters" required /></label>
					<label>Confirm password<input name="password_confirmation" type="password" autocomplete="new-password" class="form-control" required /></label>
				</div>
				<fieldset class="mt-4" :disabled="busy">
					<legend>Where should we send your code?</legend>
					<div class="d-flex gap-4">
						<label><input type="radio" name="channel" v-model="channel" value="phone" /> Text message</label>
						<label><input type="radio" name="channel" v-model="channel" value="email" /> Email</label>
					</div>
					<p class="small mt-2 mb-0">You’ll verify your {{ channel === 'phone' ? 'email address' : 'phone number' }} when you log in.</p>
				</fieldset>
			</fieldset>

			<fieldset v-if="step === 1" data-current="true">
				<legend>Verify your {{ channel === 'phone' ? 'phone number' : 'email address' }}</legend>
				<p>
					Enter the six-digit code sent to <strong>{{ destination }}</strong>. It expires in 5 minutes.
				</p>
				<label>Verification code<input class="form-control" v-model="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required /></label>
				<button type="button" class="btn btn-link px-0" :disabled="busy || remaining > 0" @click="challenge(false)">{{ remaining ? 'Resend code in ' + remaining + 's' : 'Resend code' }}</button>
			</fieldset>
			<RegistrationDetails v-show="step >= 2" v-model:farmer-type="farmerType" :step="step" :states="states" :gid-types="gidTypes" />
			<div class="d-flex gap-3">
				<button v-if="step" type="button" class="btn btn-outline-secondary" :disabled="busy" @click="move(step === 2 ? 0 : step - 1)">Back</button>
				<button type="submit" class="btn btn-primary flex-grow-1" :disabled="busy">{{ busy ? 'Please wait…' : action }}</button>
			</div>
		</form>
		<p class="mt-3 mb-0 text-center">Already registered? <Link :href="route('login')">Log in</Link></p>
	</Auth>
</template>
<style scoped>
fieldset {
	min-width: 0;
	margin: 0;
	padding: 0;
	border: none;
}
legend {
	float: none;
	font-size: 1rem;
	font-weight: 700;
	color: #16593f;
	margin-bottom: 0.65rem;
}
.pair {
	display: grid;
	grid-template-columns: repeat(2, minmax(0, 1fr));
	gap: 0.9rem 1.1rem;
}
.pair label {
	min-width: 0;
	font-size: 0.92rem;
}

input[type='radio'] {
	accent-color: #176245;
}
.steps {
	display: flex;
	padding: 0;
	margin: 0 0 2rem;
	list-style: none;
	gap: 0.45rem;
}
.steps li {
	flex: 1;
	display: flex;
	align-items: center;
	gap: 0.45rem;
	font-size: 0.86rem;
	font-weight: 600;
	color: #57685f;
	border-bottom: 3px solid #dbe5dc;
	padding-bottom: 0.7rem;
}
.steps span {
	display: grid;
	place-items: center;
	width: 1.55rem;
	height: 1.55rem;
	border-radius: 50%;
	background: #e3eae4;
}
.steps [aria-current],
.steps .complete {
	color: #16593f;
	border-color: #176245;
}
.steps [aria-current] span,
.complete span {
	background: #176245;
	color: white;
}
@media (max-width: 960px) {
	.steps li {
		flex-direction: column;
		font-size: 0.76rem;
	}
}
@media (max-width: 570px) {
	.pair {
		grid-template-columns: minmax(0, 1fr);
		gap: 0.75rem;
	}
}
</style>
