import { useState, type FormEvent } from 'react';
import { Navigate } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import { errorText } from '../lib/errors';

export function Login() {
  const { actor, signIn } = useAuth();
  const [register, setRegister] = useState(false);
  const [busy, setBusy] = useState(false);
  const [problem, setProblem] = useState<string>();

  if (actor) return <Navigate to="/" replace />;

  async function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const data = new FormData(event.currentTarget);
    setBusy(true);
    setProblem(undefined);
    try {
      await signIn(String(data.get('login')), String(data.get('password')), register);
    } catch (error) {
      setProblem(errorText(error));
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <h1>{register ? 'Регистрация зрителя' : 'Вход'}</h1>
      <form onSubmit={submit}>
        {/* Ограничения длины — из Credentials в contracts/auth.yaml. */}
        <p><label>Логин <input name="login" autoComplete="username" maxLength={100} required /></label></p>
        <p><label>Пароль <input name="password" type="password" autoComplete={register ? 'new-password' : 'current-password'} minLength={8} maxLength={255} required /></label></p>
        {problem && <p className="notice notice-error" role="alert">{problem}</p>}
        <button className="btn btn-primary" disabled={busy}>{register ? 'Зарегистрироваться' : 'Войти'}</button>{' '}
        <button className="btn" type="button" disabled={busy} onClick={() => { setProblem(undefined); setRegister(!register); }}>
          {register ? 'Уже есть аккаунт' : 'Создать аккаунт'}
        </button>
      </form>
    </>
  );
}
