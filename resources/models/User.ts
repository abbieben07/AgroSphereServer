import Media from './Media'
import Model from './Model'

export default interface User extends Model {
	readonly fullname: string
	firstname: string
	lastname: string | null
	email: string | null
	phone: string | null
	farmer_type: 'individual' | 'organizational' | null

	avatar: Media

	email_verified_at?: string
	suspended_at?: string

	setup_password: boolean
}
