import { useEffect } from 'react'
import { Navigate, Outlet } from 'react-router-dom'
import { apiStatus, authToken } from '@/lib/api'
import { useCurrentPhotographer } from './api'

/** Shows the photographer pages only to a signed-in photographer. */
export function RequireAuth() {
  const hasToken = authToken.get() !== null
  const me = useCurrentPhotographer()
  const status = apiStatus(me.error)
  const signedOut =
    status === 401 ||
    status === 403 ||
    (me.data !== undefined && me.data.role !== 'photographer')

  useEffect(() => {
    if (signedOut) authToken.clear()
  }, [signedOut])

  if (!hasToken || signedOut) return <Navigate to="/studio/login" replace />
  if (me.isPending) return <p className="muted">Loading…</p>
  if (me.isError) {
    return (
      <div className="err" role="alert">
        Could not reach the server.{' '}
        <button className="link" onClick={() => me.refetch()}>
          Try again
        </button>
      </div>
    )
  }

  return <Outlet />
}
