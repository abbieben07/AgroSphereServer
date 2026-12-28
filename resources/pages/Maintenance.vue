<template>

    <Head :title="title" />

    <div id="page-container">

        <!-- Main Container -->
        <main id="main-container">
            <!-- Page Content -->
            <div class="bg-image">
                <div class="bg-primary-dark-op">
                    <div class="hero bg-black-50">
                        <div class="hero-inner">
                            <div class="content content-full">
                                <div class="row justify-content-center">
                                    <div class="col-md-6 py-3 text-center">
                                        <div class="push">
                                            <Link href="https://lghgr.com" :external="true">
                                            <img src="@/images/logo/white.png" class="object-fit-cover h-auto" style="width: 200px;" />
                                            </Link>
                                            <p class="text-white-75 mt-3">Stay tuned! We are working on it and it is coming soon!</p>
                                        </div>

                                        <Row class="text-white">
                                            <Col class="col-6 col-md-3">

                                            <h1 class="display-4 mb-0 fw-bold text-primary">{{ countdown.days }}</h1>
                                            <span class="text-uppercase fs-7">Days</span>

                                            </Col>
                                            <Col class="col-6 col-md-3">

                                            <h1 class="display-4 mb-0 fw-bold text-primary">{{ countdown.hours }}</h1>
                                            <span class="text-uppercase fs-7">Hours</span>

                                            </Col>
                                            <Col class="col-6 col-md-3">

                                            <h1 class="display-4 mb-0 fw-bold text-primary">{{ countdown.minutes }}</h1>
                                            <span class="text-uppercase fs-7">Minutes</span>

                                            </Col>
                                            <Col class="col-6 col-md-3">

                                            <h1 class="display-4 mb-0 fw-bold text-primary">{{ countdown.seconds }}</h1>
                                            <span class="text-uppercase fs-7">Seconds</span>

                                            </Col>
                                        </Row>

                                        <!-- <form class="push" action="op_coming_soon.html" method="POST" onsubmit="return false;">
                                            <div class="row justify-content-center mb-4">
                                                <div class="col-md-10 col-xl-6">
                                                    <div class="input-group input-group-lg bg-primary-dark-op p-3 rounded-3 mb-2">
                                                        <input type="email" class="form-control border-0" placeholder="Enter your email..">
                                                        <button type="submit" class="btn btn-primary">Subscribe</button>
                                                    </div>
                                                    <div class="fs-sm text-white-50">
                                                        Don't worry, we hate spam.
                                                    </div>
                                                </div>
                                            </div>
                                        </form> -->

                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- END Page Content -->
        </main>
        <!-- END Main Container -->
    </div>
    <!-- END Page Container -->n
</template>
<script lang="ts">
import Theme from '@/theme/js/main/app'
import Col from '@/vue/components/Col.vue'
import Link from '@/vue/components/Link.vue'
import Row from '@/vue/components/Row.vue'
import { Head } from '@inertiajs/vue3'
import { DateTime, Duration } from 'luxon'
import { Component, toNative, Vue } from 'vue-facing-decorator'


@Component({
    components: {
        Link,
        Row,
        Col
    }
})
class Maintenance extends Vue {

    title = 'Coming Soon'

    get launch() {
        return import.meta.env.VITE_APP_LAUNCH
    }

    now = DateTime.now()
    interval!: any

    get countdown() {
        const target = DateTime.fromISO(this.launch)

        // Difference

        const diff = target.diff(this.now, ['days', 'hours', 'minutes', 'seconds'])

        // Normalize values
        const duration = Duration.fromObject(diff.toObject()).shiftTo('days', 'hours', 'minutes', 'seconds')

        // Prevent negatives
        if (target <= this.now) {

            return {
                days: 0,
                hours: 0,
                minutes: 0,
                seconds: 0,
                expired: true,
            }
        }

        return {
            days: Math.floor(duration.days),
            hours: Math.floor(duration.hours),
            minutes: Math.floor(duration.minutes),
            seconds: Math.floor(duration.seconds),
            expired: false,
        }
    }


    created() {
        this.interval = setInterval(() => this.now = DateTime.now(), 1000)
    }

    unmounted() {
        if (this.interval) {
            clearInterval(this.interval)
        }
    }


    mounted() {
        this.oneui = new Theme({ darkMode: 'off' })
    }

}

export default toNative(Maintenance)
</script>
<style lang="scss">
.bg-image {
    background-image: url('@/images/backdrop.jpg');
}
</style>
