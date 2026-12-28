import { localize, setLocale } from '@vee-validate/i18n'
import en from '@vee-validate/i18n/dist/locale/en.json'
import { alpha, alpha_dash, alpha_num, alpha_spaces, confirmed, email, integer, length, max, max_value, min, min_value, numeric, regex, required } from '@vee-validate/rules'
import { isValidPhoneNumber } from 'libphonenumber-js'
import { DateTime } from 'luxon'
import { configure, defineRule } from 'vee-validate'
import { parseToDateTime } from './utils'

export function setValidators() {
    const isEmpty = (value: unknown): boolean => value === null || value === undefined || value === ''

    defineRule('length', length)
    defineRule('numeric', numeric)
    defineRule('required', required)
    defineRule('email', email)
    defineRule('confirmed', confirmed)
    defineRule('max_value', max_value)
    defineRule('max', max)
    defineRule('min_value', min_value)
    defineRule('min', min)
    defineRule('alpha_spaces', alpha_spaces)
    defineRule('alpha_dash', alpha_dash)
    defineRule('alpha_num', alpha_num)
    defineRule('alpha', alpha)
    defineRule('integer', integer)
    defineRule('regex', regex)
    defineRule('phone', (value) => {
        if (value) {
            return isValidPhoneNumber(value)
        }
        return true
    })
    defineRule('date', (value, [format]) => {
        console.log('date rule', value, format)
        if (!value) {
            return true
        }
        if (!format) {
            return parseToDateTime(value).isValid
        }
        return DateTime.fromFormat(value, format).isValid
    })
    defineRule('requiredIf', (value, [target]) => {
        if (!target && value) {
            return 'This field is required'
        }
        return true
    })
    defineRule('requiredWith', (value: string, [target]) => {
        if (isEmpty(value) && isEmpty(target)) {
            return 'This field is required'
        }
        return true
    })

    //@ts-ignore
    defineRule('requiredWhen', (value: string, [target], ctx) => {
        if (isEmpty(value) && !isEmpty(ctx.form[target])) {
            return 'This field is required'
        }
        return true
    })

    defineRule('string', (value) => {
        if (typeof value !== 'string') {
            return 'This field must be a string'
        }
        return true
    })
    defineRule('optional', () => true)
    defineRule('ratio', (value, data) => {
        if (!value || value == 0 || value === '') {
            return true
        }
        const total = data.reduce((sum, item) => sum + (Number(item) || 0), 0)

        if (total != 100) {
            return 'The total ratio must equal 100%'
        }
        return true
    })
    defineRule('nullable', () => true)

    defineRule('password', (value) => {
        if (typeof value !== 'string') {
            return 'Password must be a string'
        }

        if (value.length < 8) {
            return 'Password must be at least 8 characters long'
        }

        if (!/[A-Z]/.test(value)) {
            return 'Password must contain at least one uppercase letter'
        }

        if (!/[a-z]/.test(value)) {
            return 'Password must contain at least one lowercase letter'
        }

        if (!/\d/.test(value)) {
            return 'Password must contain at least one number'
        }

        if (!/[!"#$%&'()*+,-./:;<=>?@[\\\]^_`{|}~]/.test(value)) {
            return 'Password must contain at least one special character'
        }

        return true
    })

    //loadLocaleFromURL('https://cdn.jsdelivr.net/npm/@vee-validate/i18n@4.15.1/dist/locale/en.json')

    configure({
        generateMessage: localize({ en }),
    })

    setLocale('en')
}
