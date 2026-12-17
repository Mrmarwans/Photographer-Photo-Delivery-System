import { Link } from 'react-router-dom'
import { useCustomers } from './api'

function projectCount(count: number) {
  return `${count} ${count === 1 ? 'project' : 'projects'}`
}

export function CustomersPage() {
  const { data, isPending, isError, refetch } = useCustomers()

  return (
    <section>
      <div className="row">
        <h1>Customers</h1>
        <Link className="btn inline-flex items-center" to="/studio/customers/new">
          Add customer
        </Link>
      </div>

      {isPending && (
        <p className="muted" style={{ marginTop: 20 }}>
          Loading customers…
        </p>
      )}

      {isError && (
        <div className="err" role="alert" style={{ marginTop: 20 }}>
          Could not load customers.{' '}
          <button className="link" onClick={() => refetch()}>
            Try again
          </button>
        </div>
      )}

      {data && (
        <div className="list">
          {data.customers.length === 0 ? (
            <div className="li">
              <span className="muted">No customers yet.</span>
            </div>
          ) : (
            data.customers.map((customer) => (
              <div className="li" key={customer.id}>
                <span>
                  {customer.user.name} · {customer.user.email}
                </span>
                <span className="muted">
                  {projectCount(customer.projects_count)}
                </span>
              </div>
            ))
          )}
        </div>
      )}

      {data && data.pagination.total > data.customers.length && (
        <p className="muted" style={{ marginTop: 12 }}>
          Showing the {data.customers.length} most recent of{' '}
          {data.pagination.total} customers.
        </p>
      )}
    </section>
  )
}
