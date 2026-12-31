import VerifyContact from '@/pages/auth/VerifyContact.vue'
import AccountForm from '@/vue/components/AccountForm.vue'
import Register from '@/pages/auth/Register.vue'
import { router } from '@inertiajs/vue3'
import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
	...(await importOriginal<typeof import('@inertiajs/vue3')>()),
	Head: { render: () => null },
	Form: { template: '<form><slot :errors="{}" :processing="false" /></form>' },
	Link: { template: '<a><slot /></a>' },
}))

it.each([false, true])('verifies the selected contact before posting the farmer profile (organisation %s)', async (business) => {
	const post = vi.fn().mockResolvedValue({})
	const submit = vi.spyOn(router, 'post').mockImplementation(() => {})
	const wrapper = mount(Register, {
		props: { states: [{ id: 'state', label: 'State', areas: [{ id: 'area', label: 'Area' }] }], gidTypes: [{ value: 'nin', name: 'NIN' }] },
		global: { mocks: { $http: { post }, $page: { props: {} } } },
	})
	const field = (name: string) => wrapper.get(`[name="${name}"]`)
	const next = async () => {
		await wrapper.get('form').trigger('submit')
		await flushPromises()
	}
	const address = async (prefix: string) => {
		for (const [key, value] of Object.entries({ street: 'Home', city: 'Abuja', state_id: 'state', area_id: 'area' })) await field(`${prefix}[${key}]`).setValue(value)
	}
	await field('firstname').setValue('Ada')
	await field('lastname').setValue('Test')
	await field('phone').setValue('08031234567')
	await field('email').setValue('ada@example.test')
	if (!business) await wrapper.get('[name=channel][value=email]').setValue()
	const contact = business ? { channel: 'phone', phone: '08031234567' } : { channel: 'email', email: 'ada@example.test' }
	await field('password').setValue('My-password1')
	await field('password_confirmation').setValue('Mismatch')
	await next()
	expect(post).not.toHaveBeenCalled()
	await field('password_confirmation').setValue('My-password1')
	await next()
	expect(post).toHaveBeenCalledWith('/auth.ajax.register.code', contact)
	await wrapper.get('button.btn-outline-secondary').trigger('click')
	await next()
	expect(post).toHaveBeenCalledTimes(1)
	await wrapper.get('[autocomplete=one-time-code]').setValue('123456')
	post.mockRejectedValueOnce({ isAxiosError: true, response: { data: { errors: { code: ['Incorrect code'] } } } })
	await next()
	expect(wrapper.get('form [role=alert]').text()).toBe('Incorrect code')
	expect(submit).not.toHaveBeenCalled()
	await next()
	expect(post).toHaveBeenLastCalledWith('/auth.ajax.register.verify', { ...contact, code: '123456' })
	if (business) await wrapper.get('[value=organizational]').setValue()

	await field('gid_type').setValue('nin')
	await field('gid').setValue('00123456789')
	await address('address')
	await wrapper.get('button.btn-outline-secondary').trigger('click')
	expect(wrapper.get('[aria-current]').text()).toContain('Account')
	if (business) {
		await field('phone').setValue('08031234568')
		await next()
		expect(post).toHaveBeenLastCalledWith('/auth.ajax.register.code', { channel: 'phone', phone: '08031234568' })
		await wrapper.get('[autocomplete=one-time-code]').setValue('654321')
	}
	await next()
	expect(wrapper.get('[aria-current]').text()).toContain('Profile')
	await next()
	if (business) {
		expect(submit).not.toHaveBeenCalled()
		await field('organization[title]').setValue('Growers')
		await field('organization[cac]').setValue('RC123')
		await address('organization[address]')
		await next()
	}
	expect(submit).toHaveBeenCalledTimes(1)
	const data = submit.mock.calls[0][1] as FormData
	expect(data.get('address[street]')).toBe('Home')
	expect(data.get('phone')).toBe(business ? '08031234568' : '08031234567')
	expect(data.get('channel')).toBe(contact.channel)
	expect(data.get('firstname')).toBe('Ada')
	expect(data.get('farmer_type')).toBe(business ? 'organizational' : 'individual')
	expect(data.has('organization[cac]')).toBe(business)
	expect(data.has('code')).toBe(false)
	wrapper.unmount()
})

it.each(['email', 'phone'] as const)('resumes a pending %s verification after login', async (channel) => {
	vi.useFakeTimers()
	const submit = vi.spyOn(router, 'post').mockImplementation(() => {})
	const destination = channel === 'phone' ? '+2348031234567' : 'ada@example.test'
	const wrapper = mount(VerifyContact, { props: { channel, destination, retryAfter: null }, global: { mocks: { $page: { props: {} } } } })
	try {
		expect(wrapper.text()).toContain(destination)
		await wrapper.get('button.btn-primary').trigger('click')
		expect(submit).toHaveBeenCalledWith('/auth.ajax.contact.code', {}, expect.any(Object))
		submit.mock.calls[0][2]?.onFinish?.({} as never)
		await wrapper.setProps({ retryAfter: 60 })
		expect(wrapper.getComponent(AccountForm).props('action')).toBe('/auth.ajax.contact.verify')
		expect(wrapper.get('[name=code]').attributes('autocomplete')).toBe('one-time-code')
		expect(wrapper.get('button.w-100.btn-link').attributes('disabled')).toBeDefined()
		await vi.advanceTimersByTimeAsync(60000)
		expect(wrapper.get('button.w-100.btn-link').attributes('disabled')).toBeUndefined()
	} finally {
		wrapper.unmount()
		vi.useRealTimers()
	}
})
