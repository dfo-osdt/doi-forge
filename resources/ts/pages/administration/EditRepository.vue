<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Form, Head } from '@inertiajs/vue3'
import { KeyRound, Save } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import RepositoryNameController from '@/actions/App/Http/Controllers/Administration/RepositoryNameController'
import RepositoryPasswordController from '@/actions/App/Http/Controllers/Administration/RepositoryPasswordController'
import Heading from '@/components/Heading.vue'
import InputError from '@/components/InputError.vue'
import TimeStampBy from '@/components/TimeStampBy.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import AdministrationLayout from '@/layouts/administration/Layout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { edit, index, show } from '@/routes/administration/repositories'

/*
 * Edits a Repository: its names in one form, and its DataCite password in another, so a
 * name correction never needs the password. The Repository ID and Prefix can't change.
 */
const props = defineProps<{
  repository: App.Data.Administration.AdministeredRepositoryData
}>()

const { t } = useI18n()

const title = computed(() => t('administration.repositories.edit-head', { repository: props.repository.datacite_repository_id }))

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('administration.repositories.head'),
    href: index(),
  },
  {
    title: props.repository.datacite_repository_id,
    href: show(props.repository.datacite_repository_id),
  },
  {
    title: t('administration.repositories.edit'),
    href: edit(props.repository.datacite_repository_id),
  },
])
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="title" />

    <h1 class="sr-only">
      {{ title }}
    </h1>

    <AdministrationLayout>
      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.repositories.names-title')"
          :description="t('administration.repositories.names-description')"
        />

        <Form
          v-slot="{ processing, errors }"
          v-bind="RepositoryNameController.update.form(repository.datacite_repository_id)"
          class="flex flex-col gap-6"
          data-test="edit-names"
        >
          <div class="grid gap-2">
            <Label for="name_en">{{ t('administration.repositories.name-en') }}</Label>
            <Input
              id="name_en"
              name="name_en"
              :default-value="repository.name_en"
              aria-required="true"
              aria-describedby="name_en-error"
            />
            <InputError id="name_en-error" :message="errors.name_en" />
          </div>

          <div class="grid gap-2">
            <Label for="name_fr">{{ t('administration.repositories.name-fr') }}</Label>
            <Input
              id="name_fr"
              name="name_fr"
              lang="fr"
              :default-value="repository.name_fr"
              aria-required="true"
              aria-describedby="name_fr-error"
            />
            <InputError id="name_fr-error" :message="errors.name_fr" />
          </div>

          <div>
            <Button type="submit" :disabled="processing" data-test="save-names">
              <Save class="size-4" aria-hidden="true" />
              {{ t('administration.repositories.save-names') }}
            </Button>
          </div>
        </Form>
      </div>

      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.repositories.password-title')"
          :description="t('administration.repositories.password-description')"
        />

        <p class="text-sm" data-test="password-set">
          <span class="font-medium">{{ t('administration.repositories.password-set') }}</span>
          {{ ' ' }}
          <TimeStampBy class="text-muted-foreground" :value="repository.password_set_at" :name="repository.password_set_by_name" />
        </p>

        <Form
          v-slot="{ processing, errors }"
          v-bind="RepositoryPasswordController.update.form(repository.datacite_repository_id)"
          :reset-on-error="['password']"
          class="flex flex-col gap-6"
          data-test="replace-password"
        >
          <div class="grid gap-2">
            <Label for="password">{{ t('administration.repositories.new-password') }}</Label>
            <Input
              id="password"
              name="password"
              type="password"
              autocomplete="off"
              aria-required="true"
              aria-describedby="password-error"
            />
            <InputError id="password-error" :message="errors.password" />
          </div>

          <div>
            <Button type="submit" :disabled="processing" data-test="save-password">
              <KeyRound class="size-4" aria-hidden="true" />
              {{ t('administration.repositories.replace-password') }}
            </Button>
          </div>
        </Form>
      </div>
    </AdministrationLayout>
  </AppLayout>
</template>
