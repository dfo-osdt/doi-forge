<script setup lang="ts">
import { Form, useHttp } from '@inertiajs/vue3'
import { Search, UserPlus } from '@lucide/vue'
import { ref } from 'vue'
import { useI18n } from 'vue-i18n'
import DirectoryPersonController from '@/actions/App/Http/Controllers/Administration/DirectoryPersonController'
import Heading from '@/components/Heading.vue'
import InputError from '@/components/InputError.vue'
import TextLink from '@/components/TextLink.vue'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'
import { show } from '@/routes/administration/users'

type DirectoryPerson = App.Data.Administration.DirectoryPersonData

/*
 * Finds people in the institution's directory, including colleagues who have never
 * signed in, and adds them as Users (design.md §11.2). The server refuses a search
 * shorter than 3 characters (SI-10) and reads the person again from the directory
 * before adding them.
 */
const { t } = useI18n()

const http = useHttp<{ search: string }, App.Data.Administration.DirectorySearchResultData>({ search: '' })
const people = ref<DirectoryPerson[] | null>(null)
const isUnavailable = ref(false)

async function search(): Promise<void> {
  isUnavailable.value = false

  try {
    await http.get(DirectoryPersonController.index.url(), {
      onSuccess: (response) => {
        people.value = response.people
      },
      onError: () => {
        people.value = null
      },
    })
  }
  catch {
    people.value = null
    isUnavailable.value = true
  }
}
</script>

<template>
  <section class="flex flex-col gap-4" data-test="directory">
    <Heading
      variant="small"
      :title="t('administration.directory.title')"
      :description="t('administration.directory.description')"
    />

    <form role="search" class="flex flex-col gap-2" @submit.prevent="search">
      <div class="flex items-end gap-2">
        <div class="grid flex-1 gap-2">
          <Label for="directory-search">{{ t('administration.directory.search-label') }}</Label>
          <Input
            id="directory-search"
            v-model="http.search"
            name="directory-search"
            type="search"
            :placeholder="t('administration.directory.search-placeholder')"
            :aria-invalid="http.errors.search ? true : undefined"
            aria-describedby="directory-search-error"
          />
        </div>
        <Button
          type="submit"
          variant="secondary"
          :disabled="http.processing"
          data-test="search-directory"
        >
          <Search class="size-4" aria-hidden="true" />
          {{ t('administration.directory.search') }}
        </Button>
      </div>
      <InputError id="directory-search-error" :message="http.errors.search" />
    </form>

    <div aria-live="polite">
      <p v-if="isUnavailable" class="text-sm text-destructive" data-test="directory-unavailable">
        {{ t('administration.directory.unavailable') }}
      </p>
      <p v-else-if="people && people.length === 0" class="text-sm text-muted-foreground">
        {{ t('administration.directory.empty') }}
      </p>
      <ul v-else-if="people" class="divide-y rounded-md border" data-test="directory-results">
        <li
          v-for="person in people"
          :key="person.provider_id"
          class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3"
        >
          <div class="grid gap-0.5 text-sm">
            <span class="font-medium">{{ person.name }}</span>
            <span v-if="person.job_title" class="text-muted-foreground" data-test="job-title">{{ person.job_title }}</span>
            <span class="break-all text-muted-foreground">{{ person.email }}</span>
          </div>

          <TextLink v-if="person.user_id !== null" :href="show(person.user_id)" class="text-sm">
            {{ t('administration.directory.already-user') }}
          </TextLink>
          <Form
            v-else
            v-slot="{ processing, errors }"
            v-bind="DirectoryPersonController.store.form()"
            :options="{ preserveScroll: true, preserveState: true }"
            class="grid justify-items-end gap-1"
          >
            <input type="hidden" name="provider_id" :value="person.provider_id">
            <Button
              type="submit"
              size="sm"
              :disabled="processing"
              :aria-label="t('administration.directory.add-person', { name: person.name })"
              data-test="add-person"
            >
              <UserPlus class="size-4" aria-hidden="true" />
              {{ t('administration.directory.add') }}
            </Button>
            <InputError :message="errors.provider_id" />
          </Form>
        </li>
      </ul>
    </div>
  </section>
</template>
