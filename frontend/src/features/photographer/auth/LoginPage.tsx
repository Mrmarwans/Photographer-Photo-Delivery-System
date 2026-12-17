import { zodResolver } from '@hookform/resolvers/zod'
import { useForm } from 'react-hook-form'
import { Navigate, useNavigate } from 'react-router-dom'
import { z } from 'zod'
import { apiErrorMessage, apiStatus, authToken } from '@/lib/api'
import { useLogin } from './api'

const schema = z.object({
  email: z.string().trim().email(),
  password: z.string().min(1),
})

type LoginForm = z.infer<typeof schema>

export function LoginPage() {
  const navigate = useNavigate()
  const login = useLogin()
  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<LoginForm>({ resolver: zodResolver(schema) })

  if (authToken.get()) return <Navigate to="/studio" replace />

  const onSubmit = handleSubmit((values) =>
    login.mutate(values, {
      onSuccess: () => navigate('/studio', { replace: true }),
    }),
  )

  let errorMessage = ''
  if (errors.email || errors.password) {
    errorMessage = 'Enter your email and password.'
  } else if (login.isError) {
    errorMessage =
      apiStatus(login.error) === 401
        ? 'Email or password is incorrect.'
        : apiErrorMessage(login.error)
  }

  return (
    <section className="center">
      <h1>Sign in</h1>
      <form onSubmit={onSubmit} noValidate>
        <label className="field-label" htmlFor="em">
          Email
        </label>
        <input
          className="field"
          id="em"
          type="email"
          autoComplete="email"
          {...register('email')}
        />
        <label className="field-label" htmlFor="pw">
          Password
        </label>
        <input
          className="field"
          id="pw"
          type="password"
          autoComplete="current-password"
          {...register('password')}
        />
        <div className="err" role="alert">
          {errorMessage}
        </div>
        {/* The error line (6px + 18px) keeps the prototype's 24px gap above the button. */}
        <div>
          <button
            className="btn"
            style={{ width: '100%' }}
            type="submit"
            disabled={login.isPending}
          >
            {login.isPending ? 'Signing in…' : 'Sign in'}
          </button>
        </div>
      </form>
    </section>
  )
}
