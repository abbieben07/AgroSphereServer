<template>
    <App title="Dashboard">

        <Row>
            <Col class="col-12 col-lg-6">
            <div class="d-flex p-2">
                <img :src="$auth.user?.avatar.url" alt="Avatar" class="me-3 object-fit-contain" style="width: 50px; height: 50px; border-radius:50%">
                <div>
                    <h1 class="h3 fw-bold mb-0">Welcome, {{ $auth.user?.firstname }}!</h1>
                    <p class="text-muted mb-0">Here's what's happening with the LGHGR.</p>
                </div>
            </div>
            </Col>
            <Col class="col-12 col-lg-6 d-flex align-items-center justify-content-lg-end">
            <!-- <div class="btn-group" role="group" aria-label="Basic radio toggle button group">
                <input type="radio" v-model="range" value="all" class="btn-check" name="filter" id="btnradio1" autocomplete="off" checked>
                <label class="btn btn-outline-primary" for="btnradio1">All Time</label>

                <input type="radio" v-model="range" value="this_quarter" class="btn-check" name="filter" id="btnradio2" autocomplete="off">
                <label class="btn btn-outline-primary" for="btnradio2">This Quarter</label>

                <input type="radio" v-model="range" value="last_quarter" class="btn-check" name="filter" id="btnradio3" autocomplete="off">
                <label class="btn btn-outline-primary" for="btnradio3">Last Quarter</label>

                <input type="radio" v-model="range" value="this_year" class="btn-check" name="filter" id="btnradio4" autocomplete="off">
                <label class="btn btn-outline-primary" for="btnradio4">This Year</label>
            </div> -->
            </Col>
        </Row>
        <Companies :range />
        <Emissions :range />
        <Credits :range />
        <Sectors :range />
        <Performance :range />
    </App>
</template>
<script lang="ts">
import Block from '@/vue/components/Block.vue'
import Can from '@/vue/components/Can.vue'
import Col from '@/vue/components/Col.vue'
import Row from '@/vue/components/Row.vue'
import App from '@/vue/templates/App.vue'
import Companies from '@/widgets/dashboard/Companies.vue'
import Credits from '@/widgets/dashboard/Credits.vue'
import Emissions from '@/widgets/dashboard/Emissions.vue'
import Performance from '@/widgets/dashboard/Performance.vue'
import Sectors from '@/widgets/dashboard/Sectors.vue'
import { Component, Vue, toNative } from 'vue-facing-decorator'

@Component({
    components: {
        App,
        Block,
        Can,
        Col,
        Row,
        Companies,
        Emissions,
        Credits,
        Sectors,
        Performance
    },
})
class Dashboard extends Vue {
    range = "all"
}

export default toNative(Dashboard)
</script>
