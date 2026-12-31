import { hasRole, Role } from '@/models/Admin'
import { resolvePage } from '@/ts/resolvePage'
import DataTable from 'datatables.net-bs5'
import Dashboard from '@/pages/admin/Dashboard.vue'
import Admins from '@/pages/admin/Group.vue'
import Users from '@/pages/user/Group.vue'
import Organisations from '@/pages/organization/Group.vue'
import SidebarLeft from '@/vue/layouts/App/SidebarLeft.vue'
import Farms from '@/pages/farm/Group.vue'
import Plots from '@/pages/plot/Group.vue'
import Crops from '@/pages/crop/Group.vue'
import Login from '@/pages/auth/Login.vue'
import { router } from '@inertiajs/vue3'
import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'

vi.mock('@inertiajs/vue3', async (importOriginal) => ({
	...(await importOriginal<typeof import('@inertiajs/vue3')>()),
	usePage: () => ({ props: { flash: {} } }),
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

it('shows current counts and the signed-in administrator', async () => {
	const page = mount(Dashboard, {
		attachTo: document.body,
		props: { counters: { farmers: 17, organizations: 4, farms: 33 } },
		global: { mocks: { $page: { props: { auth: { user: { fullname: 'Test Admin' } }, breadcrumbs: [] } } } },
	})
	await vi.dynamicImportSettled()
	expect(page.get('#page-title').text()).toBe('Admin dashboard')
	expect(page.findAll('#sidebar .nav-main-link').map((link) => link.attributes('href'))).toEqual(['/dashboard.page', '/farm.page.group', '/plot.page.group', '/crop.page.group', '/user.page.group', '/organization.page.group'])
	expect(page.get('#page-header a').attributes()).toMatchObject({ href: '/logout', method: 'post', as: 'button' })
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

it.each([Role.ADMIN, Role.MANAGER])('shows the Admins link only to administrators for %s', (role) => {
	const auth = { user: { role } }
	const sidebar = mount(SidebarLeft, { global: { mocks: { $auth: auth, $page: { props: { auth } } } } })
	expect(sidebar.find('[href="/admin.page.group"]').exists()).toBe(role === Role.ADMIN)
	expect(sidebar.find('[href="/user.page.group"]').exists()).toBe(true)
	expect(sidebar.find('[href="/organization.page.group"]').exists()).toBe(true)
	sidebar.unmount()
})

const global = {
	stubs: { App: { template: '<main><slot /></main>' } },
	mocks: {
		$page: {
			props: {
				roles: [{ name: 'Manager', value: 'manager' }],
				states: [{ id: 's', label: 'State', areas: [{ id: 'a', label: 'Area' }] }],
				organizations: [{ id: 3, title: 'Test Org' }],
				users: [{ id: 2, name: 'Test User' }],
				farms: [{ id: 4, title: 'Test Farm' }],
				soils: [{ name: 'Loam', value: 'loam' }],
				categories: [],
				lifecycles: [],
				pathways: [],
			},
		},
	},
}
const modules = [
	['admin', Admins, { fullname: 'Alex Lee', firstname: 'Alex', lastname: 'Lee', email: 'alex@example.test', role: 'manager', role_label: 'Manager', status: 'Active' }],
	['user', Users, { fullname: 'Sam Lee', firstname: 'Sam', lastname: 'Lee', email: 'sam@example.test', phone: '+2348012345678', organizations: 1, farms: 0 }],
	['organization', Organisations, { title: 'Green Farm', cac: 'RC-1234567', email: 'farm@example.test', phone: '+2348012345678', street: 'Test road', city: 'Abuja', area_id: 'a', users: 4, farms: 2 }],
	[
		'farm',
		Farms,
		{
			title: 'Hill Farm',
			slug: 'hill-farm',
			owner_type: 'organization',
			owner_id: 3,
			area_id: 'a',
			area: 'Bwari',
			plots: 0,
			location: {
				type: 'Polygon',
				coordinates: [
					[
						[1, 1],
						[1, 2],
						[2, 2],
						[1, 1],
					],
				],
			},
		},
	],
	['plot', Plots, { title: 'North', farm: 'Hill Farm', farm_id: 4, soil: 'loam', soil_label: 'Loam', cultivations: 2 }],
	['crop', Crops, { name: 'Maize', code: 'MZ', scientific_name: 'Zea mays', category_label: 'Cereal', lifecycle_label: null, varieties: 3 }],
] as const

it.each(modules)('opens the %s datatable with create, view and update actions', async (name, component, values) => {
	const record = { id: 1, ...values, single: '/record', update: '/edit' }
	const open = vi.spyOn(XMLHttpRequest.prototype, 'open').mockImplementation(() => {})
	vi.spyOn(XMLHttpRequest.prototype, 'setRequestHeader').mockImplementation(() => {})
	vi.spyOn(XMLHttpRequest.prototype, 'send').mockImplementation(function (this: XMLHttpRequest) {
		Object.defineProperties(this, {
			readyState: { value: 4 },
			status: { value: 200 },
			responseText: { value: JSON.stringify({ draw: 1, data: [record], recordsFiltered: 1, recordsTotal: 1 }) },
		})
		queueMicrotask(() => this.dispatchEvent(new Event('readystatechange')))
	})
	const page = mount(component, { global, attachTo: document.body })
	await flushPromises()
	expect(open.mock.calls[0].slice(0, 2)).toEqual(['GET', expect.stringContaining('/' + name + '.ajax.table?')])
	expect(DataTable.isDataTable(page.get('table').element)).toBe(true)
	expect(page.get('tbody a').attributes('href')).toBe('/record')
	expect(page.get('tbody a:last-child').attributes('href')).toBe('/edit')
	await page.get('.dt-buttons button').trigger('click')
	expect(router.visit).toHaveBeenCalledWith('/' + name + '.page.create')
	page.unmount()
})

it.each(modules)('renders %s details and posts the update to its own record', async (name, _, values) => {
	const record = { id: 1, ...values, single: '/record', update: '/edit' }
	const props = { [name]: record }
	const single = mount(await resolvePage(name + '/Single'), { global, props })
	expect(single.get('a').attributes('href')).toBe('/edit')
	single.unmount()
	const create = mount(await resolvePage(name + '/Create'), { global })
	expect(create.get('form').text()).toContain('Create')
	create.unmount()
	const put = vi.fn().mockResolvedValue({ data: { [name]: { single: '/saved' } } })
	const update = mount(await resolvePage(name + '/Update'), { props, global: { ...global, mocks: { ...global.mocks, $http: { put } } } })
	await flushPromises()
	expect(update.find('[name=password]').exists()).toBe(false)
	await update.get('form').trigger('submit')
	await flushPromises()
	expect(put).toHaveBeenCalledWith('/' + name + '.ajax.update', expect.any(Object))
	if (name === 'farm') expect(put.mock.calls[0][1].owner_id).toBe('3')
	expect(router.visit).toHaveBeenCalledWith('/saved')
	update.unmount()
})

it.each(modules)('submits the %s create form and opens the saved record', async (name, _, values) => {
	const post = vi.fn().mockResolvedValue({ data: { [name]: { single: '/created' } } })
	const page = mount(await resolvePage(name + '/Create'), { global: { ...global, mocks: { ...global.mocks, $http: { post } } } })
	const inputs: Record<string, unknown> = { ...values, password: 'Password-123!', password_confirmation: 'Password-123!' }
	for (const [field, value] of Object.entries(inputs)) {
		const input = page.find('#' + field)
		if (input.exists() && value != null) await input.setValue(typeof value === 'object' ? JSON.stringify(value) : String(value))
	}
	await page.get('form').trigger('submit')
	await flushPromises()
	expect(post).toHaveBeenCalledWith('/' + name + '.ajax.create', expect.any(Object))
	if (name === 'admin' || name === 'user') expect(post.mock.calls[0][1]).toMatchObject({ email: inputs.email, password: inputs.password, password_confirmation: inputs.password_confirmation })
	if (name === 'farm') expect(post.mock.calls[0][1]).toMatchObject({ owner_id: '3', owner_type: 'organization', area_id: 'a' })
	expect(router.visit).toHaveBeenCalledWith('/created')
	page.unmount()
})

it('shows validation errors and keeps the crop form open', async () => {
	const post = vi.fn().mockRejectedValue({ isAxiosError: true, response: { data: { errors: { code: ['This crop code is already in use.'] } } } })
	const page = mount(await resolvePage('crop/Create'), { global: { ...global, mocks: { ...global.mocks, $http: { post } } } })
	await page.get('#name').setValue('Maize')
	const scrollIntoView = vi.fn()
	Object.assign(page.get('#code').element.closest('.form-floating')!, { scrollIntoView })
	await page.get('#code').setValue('MZ')
	await page.get('form').trigger('submit')
	await flushPromises()
	expect(scrollIntoView).toHaveBeenCalled()
	expect(page.get('[role=alert]').text()).toContain('This crop code is already in use.')
	expect(router.visit).not.toHaveBeenCalled()
	page.unmount()
})
