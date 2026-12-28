<template>
    <App title="Data Import & Export">
        <div class="content">
            <Row>
                <!--- <div class="col-6">
                    <Block>
                        <template #header>
                            <h3 class="block-title">Data Export</h3>
                        </template>
<Col>
<Form ref="form" @submit="onSubmit">
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="users" name="users" label="Users" :inline="true" />
        </Col>
    </Row>
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="vaults" name="vaults" label="Stacs Vaults" :inline="true" />
        </Col>
    </Row>
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="easies" name="easies" label="Easy Stacs" :inline="true" />
        </Col>
    </Row>
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="qualifications" name="qualifications" label="Pre Qualifications" :inline="true" />
        </Col>
    </Row>
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="rnpls" name="rnpls" label="RNPL's" :inline="true" />
        </Col>
    </Row>
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="zeros" name="zeros" label="Stacs Zeros" :inline="true" />
        </Col>
    </Row>

    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="transactions" name="transactions" label="Transactions" :inline="true" />
        </Col>
    </Row>
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="accounts" name="accounts" label="Bank Accounts" :inline="true" />
        </Col>
    </Row>
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="kins" name="kins" label="Next of Kin's" :inline="true" />
        </Col>
    </Row>
    <Row class="g-3">
        <Col cols="12">
        <CheckField v-model="employments" name="employments" label="Employments" :inline="true" />
        </Col>
    </Row>
    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
        <Button id="action" type="submit" :label="labels" :loading="loading" :done="done" class="btn btn-primary me-1 mb-3" />
    </div>
</Form>

</Col>
</Block>
</div>-->
                <Col cols="12">
                <Block>
                    <template #header>
                        <h3 class="block-title">Data Import</h3>
                    </template>
                    <Row>
                        <Col>
                        <Dropzone class="mx-3" param="data" :url="route('data.ajax.import')" />
                        </Col>
                    </Row>
                </Block>
                </Col>
            </Row>
        </div>
    </App>
</template>
<script lang="ts">
import Block from '@/vue/components/Block.vue'
import Button from '@/vue/components/Button.vue'
import CheckField from '@/vue/components/CheckField.vue'
import Col from '@/vue/components/Col.vue'
import Dropzone from '@/vue/components/Dropzone.vue'
import Form from '@/vue/components/Form.vue'
import Row from '@/vue/components/Row.vue'
import App from '@/vue/templates/App.vue'
import { ButtonLabel } from '@/vue/utils/Button'
import { AxiosError } from 'axios'
import { Component, Ref, toNative, Vue } from 'vue-facing-decorator'

@Component({
    components: {
        App,
        Block,
        Button,
        CheckField,
        Col,
        Dropzone,
        Form,
        Row,
    },
})
class Data extends Vue {
    message = ''

    users = true

    vaults = true
    easies = true
    qualifications = true
    rnpls = true
    zeros = true
    transactions = true
    kins = false
    employments = false
    accounts = false
    cards = false

    loading = false
    done = false

    @Ref('form')
    readonly form!: InstanceType<typeof Form>

    get labels(): ButtonLabel {
        return {
            normal: 'Send to Email',
            loading: 'Sending....',
            done: 'Sent!',
        }
    }

    onSubmit(payload) {
        this.loading = true
        this.$http
            .post(this.route('data.ajax.export'), payload)
            .then(({ data }) => (this.done = true))
            .catch((e: AxiosError) => this.$error(e, this))
            .finally(() => (this.loading = false))
    }
}

export default toNative(Data)
</script>
