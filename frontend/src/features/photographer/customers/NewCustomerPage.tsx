import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { Link, useNavigate } from 'react-router-dom'
import { toast } from 'sonner'
import { z } from 'zod'
import { apiErrorMessage } from '@/lib/api'
import { useCreateCustomer } from './api'

const schema = z.object({
  name: z.string().trim().min(1).max(150),
  email: z.string().trim().email().max(255),
})

type CustomerForm = z.infer<typeof schema>

export function NewCustomerPage() {
  const navigate = useNavigate()
  const createCustomer = useCreateCustomer()
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<CustomerForm>({ resolver: zodResolver(schema) })

  const onSubmit = handleSubmit((values) =>
    createCustomer.mutate(values, {
      onSuccess: () => {
        toast('Customer saved.')
        navigate('/studio/customers')
      },
    }),
  )

  let errorMessage = ''
  if (errors.name || errors.email) {
    errorMessage = 'Enter a name and a complete email address.'
  } else if (createCustomer.isError) {
    errorMessage = apiErrorMessage(createCustomer.error)
  }

  return (
    <section>
      <h1>New customer</h1>
      <form style={{ maxWidth: 420 }} onSubmit={onSubmit} noValidate>
        <label className="field-label" htmlFor="cn">
          Name
        </label>
        <input
          className="field"
          id="cn"
          placeholder="Full name"
          autoComplete="off"
          {...register('name')}
        />
        <label className="field-label" htmlFor="ce">
          Email
        </label>
        <input
          className="field"
          id="ce"
          type="email"
          placeholder="name@example.com"
          autoComplete="off"
          {...register('email')}
        />
        <div className="muted" style={{ marginTop: 6 }}>
          Used to verify gallery access.
        </div>
        <div className="err" role="alert">
          {errorMessage}
        </div>
        <div className="acts">
          <Link className="btn sec inline-flex items-center" to="/studio/customers">
            Cancel
          </Link>
          <button
            className="btn"
            type="submit"
            disabled={createCustomer.isPending}
          >
            {createCustomer.isPending ? 'Saving…' : 'Save'}
          </button>
        </div>
      </form>
    </section>
  )
}
