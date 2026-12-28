<script lang="ts">
import AddressFields from '@/vue/components/AddressFields.vue'
import type Address from '@/models/Address'
import type { AddressState, ProfileOrganization } from '@/models/Address'
import type User from '@/models/User'
import Auth from '@/vue/templates/Auth.vue'
import { Link } from '@inertiajs/vue3'
import AccountForm from '@/vue/components/AccountForm.vue'
import { Component, Prop, Vue, toNative } from 'vue-facing-decorator'
@Component({ components: { AddressFields, Auth, Link, AccountForm } })
class Update extends Vue {
	@Prop({ type: Array, required: true })
	readonly states!: AddressState[]

	@Prop({ type: Object, required: true })
	readonly auth!: { user: User }

	@Prop({ type: Object, default: null })
	readonly address!: Address | null

	@Prop({ type: Object, default: null })
	readonly organization!: ProfileOrganization | null

	editHome = false
	editOrganization = false
}
export default toNative(Update)
</script>
<template>
	<Auth title="Edit profile">
		<AccountForm method="patch" :action="route('profile.ajax.update')" submit-label="Save changes">
			<label>First name<input name="firstname" autocomplete="given-name" :value="auth.user.firstname" class="form-control" required maxlength="255" /></label>
			<label>Last name<input name="lastname" autocomplete="family-name" :value="auth.user.lastname" class="form-control" required maxlength="255" /></label>
			<label v-if="auth.user.email">Email address<input class="form-control" :value="auth.user.email" readonly /></label>
			<div>
				<label>Phone number<input type="tel" class="form-control" name="phone" autocomplete="tel" placeholder="+234…" :value="auth.user.phone" :readonly="!auth.user.email" /></label>
				<small v-if="auth.user.email">Include the country code. Changing this number clears its verification.</small>
			</div>
			<label class="d-flex align-items-center gap-2">
				<input type="checkbox" v-model="editHome" /> {{ address ? 'Edit' : 'Add' }} home address
			</label>
			<AddressFields v-if="editHome" :states="states" :address="address" />
			<template v-if="organization">
				<label class="d-flex align-items-center gap-2">
					<input type="checkbox" v-model="editOrganization" /> Edit shared address for {{ organization.title }}
				</label>
				<template v-if="editOrganization">
					<input type="hidden" name="organization[id]" :value="organization.id" />
					<AddressFields :states="states" :address="organization.address" prefix="organization[address]" business />
				</template>
			</template>
		</AccountForm>
		<Link class="d-inline-block mt-4" :href="route('profile.page.single')">Cancel</Link>
	</Auth>
</template>
