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
