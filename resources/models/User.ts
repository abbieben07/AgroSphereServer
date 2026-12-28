import { isArray, isString } from 'lodash'
import Media from './Media'
import Model from './Model'

export default interface User extends Model {
	readonly fullname: string
	firstname: string
	lastname: string | null
	email: string | null
	phone: string | null
	farmer_type: 'individual' | 'organizational' | null
	role: Role

	avatar: Media

	email_verified_at?: string
	suspended_at?: string

	setup_password: boolean
}

export enum Role {
	ADMIN = 'admin',
	MANAGER = 'manager',
	FARMER = 'farmer',
}

export interface Roles {
	name: string
	value: string
}

export function hasRole(user: User | null, roles?: Role | Role[] | string | string[]) {
	if (!user || !roles) return false

	if (isArray(roles)) {
		return roles.includes(user?.role)
	} else if (isString(roles)) {
		return user?.role === roles
	}

	return false
}
