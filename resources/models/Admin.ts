import type Media from './Media'

export default interface Admin {
	id: number
	readonly fullname: string
	firstname: string
	lastname: string
	email: string
	role: Role
	avatar?: Media
}

export enum Role {
	ADMIN = 'admin',
	MANAGER = 'manager',
}

export function hasRole(admin: Admin | null | undefined, roles?: string | string[]): boolean {
	if (!admin || !roles) return false

	return Array.isArray(roles) ? roles.includes(admin.role) : admin.role === roles
}
