<script lang="ts">
import AddressFields from '@/vue/components/AddressFields.vue'
import type Address from '@/models/Address'
import type { AddressState, ProfileOrganization } from '@/models/Address'
import { formatAddress } from '@/models/Address'
import type User from '@/models/User'
import AccountForm from '@/vue/components/AccountForm.vue'
import Auth from '@/vue/templates/Auth.vue'
import { Link } from '@inertiajs/vue3'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'
@Component({ components: { AddressFields, Auth, Link, AccountForm } })
class Profile extends Vue {
	@Prop({ type: Array, required: true })
	readonly states!: AddressState[]

	@Prop({ type: Boolean, required: true })
	readonly canConvert!: boolean

	@Prop({ type: Object, required: true })
	readonly auth!: { user: User }

	@Prop({ type: Array, required: true })
	readonly organizations!: ProfileOrganization[]

	@Prop({ type: Object, default: null })
	readonly address!: Address | null

	formatAddress = formatAddress
}
export default toNative(Profile)
</script>
<template>
	<Auth title="My profile">
		<dl class="text-break">
			<dt>Name</dt>
			<dd class="mb-3">{{ auth.user.fullname }}</dd>
			<dt>Email</dt>
			<dd class="mb-3">{{ auth.user.email || 'Not set' }}</dd>
			<dt>Phone number</dt>
			<dd class="mb-3">{{ auth.user.phone || 'Not set' }}</dd>
			<template v-if="address">
				<dt>Home address</dt>
				<dd class="mb-3">{{ formatAddress(address) }}</dd>
			</template>
			<template v-if="auth.user.farmer_type">
				<dt>Farmer type</dt>
				<dd class="mb-3">{{ auth.user.farmer_type === 'individual' ? 'Individual' : 'Organisational' }}</dd>
			</template>
		</dl>
		<section v-if="organizations.length" class="text-break" aria-labelledby="organizations">
			<h2 id="organizations" class="h5">Organisations</h2>
			<div v-for="organization in organizations" :key="organization.id" class="border-top py-3">
				<h3 class="h6 mb-1">{{ organization.title }}</h3>
				<p class="mb-1">CAC registration number {{ organization.cac }}</p>
				<p v-if="organization.address" class="mb-0">{{ formatAddress(organization.address) }}</p>
			</div>
		</section>
		<Link class="btn btn-primary w-100 text-decoration-none my-3" :href="route('profile.page.update')">Edit profile</Link>
		<details v-if="canConvert" class="mb-3 border rounded p-3">
			<summary class="fw-semibold">Convert to an organisation</summary>
			<p class="mt-3">You’ll keep your login and personal address. Your organisation will own your personal farms, and its members will have access to them. Farms shared with you will keep their current owners.</p>
			<AccountForm :action="route('profile.ajax.convert')" submit-label="Convert permanently">
				<label>Organisation name<input name="title" class="form-control" required maxlength="255" autocomplete="organization" /></label>
				<label>CAC registration number<input name="cac" class="form-control" required maxlength="10" placeholder="RC-1234567" /></label>
				<label>Organisation email<input name="email" type="email" class="form-control" required maxlength="255" /></label>
				<label>Organisation phone<input name="phone" type="tel" class="form-control" required /></label>
				<label>Website (optional)<input name="website" type="url" class="form-control" maxlength="255" /></label>
				<AddressFields :states="states" business />
				<label>Current password<input type="password" name="current_password" autocomplete="current-password" class="form-control" required /></label>
				<div class="form-check">
					<input id="confirm-conversion" type="checkbox" name="confirmation" class="form-check-input" required />
					<label class="form-check-label" for="confirm-conversion">I understand that I can’t convert back to an individual farmer.</label>
				</div>
			</AccountForm>
		</details>
		<Link as="button" method="post" :href="route('logout')" class="btn btn-outline-secondary w-100">Log out</Link>
	</Auth>
</template>
