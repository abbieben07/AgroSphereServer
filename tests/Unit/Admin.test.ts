import { hasRole, Role } from '@/models/Admin'
import Dashboard from '@/pages/admin/Dashboard.vue'
import Login from '@/pages/auth/Login.vue'
import { router } from '@inertiajs/vue3'
import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
	...(await importOriginal<typeof import('@inertiajs/vue3')>()),
	Head: { render: () => null },
	Link: { template: '<a><slot /></a>' },
}))

it('submits admin credentials through the shared form without farmer registration', async () => {
	const submit = vi.spyOn(router, 'post').mockImplementation(() => {})
	const page = mount(Login, { global: { mocks: { $page: { props: { flash: {} } } } } })
	expect(page.text()).not.toContain('Register')
	await page.get('#email').setValue('admin@example.test')
	await page.get('#password').setValue('Admin-password-123')
	await page.get('form').trigger('submit')
	await flushPromises()
	expect(submit).toHaveBeenCalledWith('/login.store', expect.objectContaining({ email: 'admin@example.test', password: 'Admin-password-123' }), expect.anything())
	page.unmount()
})

it('shows current counts and the signed-in administrator', () => {
	const page = mount(Dashboard, { props: { auth: { user: { fullname: 'Test Admin' } }, counters: { farmers: 17, organizations: 4, farms: 33 } } })
	expect(page.text()).toContain('Test Admin')
	expect(page.findAll('.block').map((block) => block.text())).toEqual(['Farmers17', 'Organisations4', 'Farms33'])
	page.unmount()
})

it('restricts admin-only menu entries to administrators', () => {
	const manager = { id: 1, firstname: 'Test', lastname: 'Manager', fullname: 'Test Manager', email: 'manager@example.test', role: Role.MANAGER }
	expect(hasRole(manager, Role.ADMIN)).toBe(false)
	expect(hasRole(manager, [Role.ADMIN, Role.MANAGER])).toBe(true)
	expect(hasRole({ ...manager, role: Role.ADMIN }, Role.ADMIN)).toBe(true)
	expect(hasRole(null, Role.ADMIN)).toBe(false)
})
