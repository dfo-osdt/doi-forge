<script setup lang="ts">
import type { BreadcrumbItem } from '@/types'
import { Form, Head } from '@inertiajs/vue3'
import { Plus, Search } from '@lucide/vue'
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import RepositoryController from '@/actions/App/Http/Controllers/Administration/RepositoryController'
import Heading from '@/components/Heading.vue'
import InputError from '@/components/InputError.vue'
import TextLink from '@/components/TextLink.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import AdministrationLayout from '@/layouts/administration/Layout.vue'
import AppLayout from '@/layouts/AppLayout.vue'
import { create, index, show } from '@/routes/administration/repositories'

/*
 * Adds a Repository from DataCite. The Administrator looks up its DataCite Repository
 * ID, then picks its Prefix, checks its names and enters its password. The server reads
 * the Repository again from DataCite and checks the password with DataCite before saving.
 */
const props = defineProps<{
  /** The Repository ID looked up, in capitals, or null before a lookup. */
  repositoryId: string | null
  dataCiteRepository: App.Data.Administration.DataCiteRepositoryData | null
  /** Why DOI Forge refuses the Repository looked up. */
  refusal: string | null
  existingRepository: App.Data.Administration.RepositorySummaryData | null
}>()

const { t } = useI18n()

const breadcrumbItems = computed<BreadcrumbItem[]>(() => [
  {
    title: t('administration.repositories.head'),
    href: index(),
  },
  {
    title: t('administration.repositories.add'),
    href: create(),
  },
])

const hasOnePrefix = computed(() => props.dataCiteRepository?.prefixes.length === 1)
</script>

<template>
  <AppLayout :breadcrumbs="breadcrumbItems">
    <Head :title="t('administration.repositories.add')" />

    <h1 class="sr-only">
      {{ t('administration.repositories.add') }}
    </h1>

    <AdministrationLayout>
      <div class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.repositories.add')"
          :description="t('administration.repositories.add-description')"
        />

        <Form
          v-bind="RepositoryController.create.form()"
          role="search"
          class="flex flex-col gap-2"
        >
          <div class="flex items-end gap-2">
            <div class="grid flex-1 gap-2">
              <Label for="lookup-repository-id">{{ t('administration.repositories.repository-id') }}</Label>
              <Input
                id="lookup-repository-id"
                name="repository_id"
                :default-value="repositoryId ?? ''"
                placeholder="FORGE.REPO"
                autocomplete="off"
                spellcheck="false"
                :aria-invalid="refusal ? true : undefined"
                aria-describedby="lookup-result"
              />
            </div>
            <Button type="submit" variant="secondary" data-test="look-up-repository">
              <Search class="size-4" aria-hidden="true" />
              {{ t('administration.repositories.look-up') }}
            </Button>
          </div>
        </Form>

        <div id="lookup-result" aria-live="polite">
          <p v-if="refusal" class="text-sm text-destructive" data-test="refusal">
            {{ refusal }}
          </p>
          <p v-else-if="existingRepository" class="text-sm" data-test="already-added">
            {{ t('administration.repositories.already-added', { repository: existingRepository.datacite_repository_id }) }}
            <TextLink :href="show(existingRepository.datacite_repository_id)">
              {{ t('administration.repositories.view', { repository: existingRepository.datacite_repository_id }) }}
            </TextLink>
          </p>
        </div>
      </div>

      <div v-if="dataCiteRepository" class="flex flex-col gap-6">
        <Heading
          variant="small"
          :title="t('administration.repositories.details-title', { repository: dataCiteRepository.repository_id })"
          :description="t('administration.repositories.details-description')"
        />

        <Form
          v-slot="{ processing, errors }"
          v-bind="RepositoryController.store.form()"
          :reset-on-error="['password']"
          class="flex flex-col gap-6"
          data-test="complete-repository"
        >
          <input type="hidden" name="repository_id" :value="dataCiteRepository.repository_id">
          <InputError :message="errors.repository_id" />

          <fieldset class="grid gap-2" aria-describedby="prefix-error">
            <legend class="mb-2 text-sm leading-none font-medium">
              {{ t('administration.repositories.prefix') }}
            </legend>
            <p class="text-sm text-muted-foreground">
              {{ hasOnePrefix ? t('administration.repositories.prefix-only') : t('administration.repositories.prefix-pick') }}
            </p>
            <div
              v-for="prefix in dataCiteRepository.prefixes"
              :key="prefix"
              class="flex items-center gap-2"
            >
              <input
                :id="`prefix-${prefix}`"
                type="radio"
                name="prefix"
                :value="prefix"
                :checked="hasOnePrefix"
                class="size-4 accent-primary"
              >
              <Label :for="`prefix-${prefix}`" class="font-mono font-normal">{{ prefix }}</Label>
            </div>
            <InputError id="prefix-error" :message="errors.prefix" />
          </fieldset>

          <div class="grid gap-2">
            <Label for="name_en">{{ t('administration.repositories.name-en') }}</Label>
            <Input
              id="name_en"
              name="name_en"
              :default-value="dataCiteRepository.name"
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
              :default-value="dataCiteRepository.alternate_name ?? ''"
              aria-required="true"
              aria-describedby="name_fr-hint name_fr-error"
            />
            <p id="name_fr-hint" class="text-sm text-muted-foreground">
              {{ t('administration.repositories.name-fr-hint') }}
            </p>
            <InputError id="name_fr-error" :message="errors.name_fr" />
          </div>

          <div class="grid gap-2">
            <Label for="password">{{ t('administration.repositories.password') }}</Label>
            <Input
              id="password"
              name="password"
              type="password"
              autocomplete="off"
              aria-required="true"
              aria-describedby="password-hint password-error"
            />
            <p id="password-hint" class="text-sm text-muted-foreground">
              {{ t('administration.repositories.password-hint') }}
            </p>
            <InputError id="password-error" :message="errors.password" />
          </div>

          <div>
            <Button type="submit" :disabled="processing" data-test="save-repository">
              <Plus class="size-4" aria-hidden="true" />
              {{ t('administration.repositories.save') }}
            </Button>
          </div>
        </Form>
      </div>
    </AdministrationLayout>
  </AppLayout>
</template>
