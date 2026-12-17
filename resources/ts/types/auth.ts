export interface User {
  id: number
  first_name: string
  last_name: string
  email: string
  locale: string
  avatar?: string
  is_administrator: boolean
  last_signed_in_at: string | null
  created_at: string
  updated_at: string
  [key: string]: unknown
}

export interface Auth {
  user: User
}

/**
 * A User offered by local "Sign in as…" and "Switch to…". Only shared in the
 * `local` and `testing` environments.
 */
export interface LocalSignInUser {
  id: number
  name: string
  email: string
  active: boolean
  is_administrator: boolean
}
