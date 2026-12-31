import type { DefineComponent } from 'vue'

// Unrouted starter screens still depend on CarbonRegistry widgets.
const pages = import.meta.glob<{ default: DefineComponent }>(['../pages/**/*.vue', '!../pages/{Dashboard,Data,Notifications,Search}.vue', '!../pages/auth/{Register,VerifyContact}.vue', '!../pages/profile/**/*.vue'])

export async function resolvePage(name: string) {
    const load = pages['../pages/' + name + '.vue']
    if (!load) throw new Error('Unknown Inertia page ' + name)

    return (await load()).default
}
